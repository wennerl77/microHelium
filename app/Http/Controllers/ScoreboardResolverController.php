<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Score;
use App\Models\Site;
use App\Services\ContestClock;
use App\Services\FrozenScoreboard;
use App\Services\ScoreboardRanking;
use App\Services\ScoreboardTeams;
use App\Support\ContestResolver;
use Helium\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ScoreboardResolverController extends Controller
{
    /**
     * Exibe a tela de Modo Revelação (estilo SBC/BOCA) para staff.
     *
     * Carrega os runs do contest em uma única consulta, calcula o estado
     * inicial congelado (idêntico ao FrozenScoreboard) e anexa a fila
     * ordenada de `pending_runs` por célula (user_id, problem_id).
     */
    public function index(Request $request): View
    {
        $requestedId = $request->integer('contest_id') ?: ($request->integer('contest') ?: null);
        ['contests' => $contests, 'contest' => $contest] = ContestResolver::resolve(auth()->user(), $requestedId);

        $problems = $contest
            ? $contest->problems()->where('is_fake', false)->reorder()->inContestOrder()->get()
            : collect();

        $balloonColors = ScoreboardController::balloonColorsFor($problems);
        $resolverData = $contest ? $this->buildResolverPayload($contest, $problems, $balloonColors) : null;

        return view('scoreboard-resolver', [
            'contest' => $contest,
            'contests' => $contests,
            'problems' => $problems,
            'balloonColors' => $balloonColors,
            'resolverData' => $resolverData,
        ]);
    }

    /**
     * Monta o snapshot inicial congelado e a fila de pending_runs por célula.
     *
     * @param  Collection<int, Problem>  $problems
     * @param  array<int, array{hex: string, stroke: string, name: string}>  $balloonColors
     * @return array<string, mixed>
     */
    public function buildResolverPayload(Contest $contest, Collection $problems, array $balloonColors): array
    {
        $cutoffCache = [];
        $cutoffOf = function (Run $run) use ($contest, &$cutoffCache): int {
            $siteId = (int) $run->site_id;

            return $cutoffCache[$siteId] ??= FrozenScoreboard::cutoffSeconds($contest, $siteId);
        };

        $gated = (bool) $contest->verification_required;
        $penalty = (int) $contest->penalty;

        $runs = Run::query()
            ->where('contest_id', $contest->id)
            ->with(['answer:id,short_name,is_accepted,counts_as_attempt', 'problem:id,short_name'])
            ->orderBy('contest_time')
            ->orderBy('id')
            ->get()
            ->groupBy('user_id');

        $clock = app(ContestClock::class);
        $secondsOf = fn (Run $run): int => (int) $clock->adjusted(
            $contest,
            $run->site_id !== null ? (int) $run->site_id : null,
            (int) $run->contest_time
        );

        $rows = [];
        foreach (ScoreboardTeams::forContest($contest) as $userId => $user) {
            $rows[] = $this->buildTeamRow(
                $user,
                $runs->get($userId, collect()),
                $cutoffOf,
                $gated,
                $penalty,
                $secondsOf
            );
        }

        $rows = ScoreboardRanking::apply($this->markFirstSolvers($rows));

        $siteIds = collect($rows)->map(fn (array $r) => $r['user']?->site_id)->filter()->unique()->values();
        $siteNames = $siteIds->isNotEmpty()
            ? Site::query()->whereIn('id', $siteIds)->pluck('name', 'id')
            : collect();

        $teamsPayload = array_map(function (array $row) use ($siteNames): array {
            /** @var User $user */
            $user = $row['user'];
            $siteId = $user->site_id;
            $cells = [];

            foreach ($row['problems'] as $cell) {
                $cells[(string) $cell['problem_id']] = [
                    'problem_id' => (int) $cell['problem_id'],
                    'attempts' => (int) $cell['attempts'],
                    'is_solved' => (bool) $cell['is_solved'],
                    'is_first_solver' => (bool) $cell['is_first_solver'],
                    'solved_time' => (int) $cell['solved_time'],
                    'penalty_time' => (int) $cell['penalty_time'],
                    'pending' => (int) $cell['pending'],
                    'first_solve_key' => $cell['first_solve_key'],
                    'pending_runs' => $cell['pending_runs'],
                ];
            }

            return [
                'user_id' => (int) $row['user_id'],
                'name' => (string) ($user->fullname ?? $user->username ?? __('Usuario #:id', ['id' => $row['user_id']])),
                'site_name' => $siteId !== null ? (string) ($siteNames->get($siteId) ?? '') : '',
                'rank' => (int) $row['rank'],
                'problems_solved' => (int) $row['problems_solved'],
                'total_time' => (int) $row['total_time'],
                'penalty_time' => (int) ($row['penalty_time'] ?? 0),
                'last_solved_time' => (int) $row['last_solved_time'],
                'cells' => $cells,
            ];
        }, $rows);

        return [
            'contest' => [
                'id' => (int) $contest->id,
                'name' => (string) $contest->name,
                'penalty' => $penalty,
                'is_frozen' => $contest->isFrozen(),
                'is_running' => $contest->isRunning(),
                'is_finalized' => $contest->isFinalized(),
                'unfreeze_url' => route('backend.contest.unfreeze', $contest),
            ],
            'problems' => $problems->values()->map(fn (Problem $p): array => [
                'id' => (int) $p->id,
                'short_name' => (string) $p->short_name,
                'name' => (string) $p->name,
                'color' => $balloonColors[(int) $p->id] ?? ['hex' => '#079BD0', 'stroke' => '#07152A', 'name' => ''],
            ])->all(),
            'teams' => $teamsPayload,
        ];
    }

    /**
     * @param  Collection<int, Run>  $teamRuns
     * @return array<string, mixed>
     */
    private function buildTeamRow(
        User $user,
        Collection $teamRuns,
        callable $cutoffOf,
        bool $gated,
        int $penalty,
        callable $secondsOf
    ): array {
        $problems = [];
        $solved = 0;
        $totalTime = 0;
        $penaltyTimeTotal = 0;
        $lastSolvedTime = 0;

        foreach ($teamRuns->groupBy('problem_id') as $problemId => $attempts) {
            $cell = $this->buildCell($attempts, $cutoffOf, $gated, $penalty, $secondsOf);

            if ($cell['attempts'] === 0 && $cell['pending'] === 0) {
                continue;
            }

            if ($cell['is_solved']) {
                $solved++;
                $penaltyTimeTotal += $cell['penalty_time'];
                $totalTime += $cell['solved_time'] + $cell['penalty_time'];
                $lastSolvedTime = max($lastSolvedTime, (int) $cell['solved_time']);
            }

            $problems[] = ['problem_id' => (int) $problemId] + $cell;
        }

        return [
            'rank' => 0,
            'user' => $user,
            'user_id' => (int) $user->user_id,
            'problems_solved' => $solved,
            'total_time' => $totalTime,
            'penalty_time' => $penaltyTimeTotal,
            'last_solved_time' => $lastSolvedTime,
            'problems' => collect($problems),
        ];
    }

    /**
     * @param  Collection<int, Run>  $attempts
     * @return array<string, mixed>
     */
    private function buildCell(
        Collection $attempts,
        callable $cutoffOf,
        bool $gated,
        int $penalty,
        callable $secondsOf
    ): array {
        $visible = $attempts->filter(fn (Run $run): bool => $secondsOf($run) < $cutoffOf($run));
        $countable = $visible->filter(fn (Run $run): bool => $run->countsTowardsScore($gated));
        $cell = Score::reduceCell($countable, $penalty, $secondsOf);

        $pending = $cell['is_solved']
            ? 0
            : $attempts->count() - $countable->count();

        $pendingRuns = [];
        if (! $cell['is_solved'] && $pending > 0) {
            $countableIds = array_flip($countable->pluck('id')->all());

            foreach ($attempts as $run) {
                if (isset($countableIds[$run->id])) {
                    continue;
                }

                $counts = $run->countsTowardsScore($gated);
                $isAccepted = $counts && (bool) ($run->answer?->is_accepted);
                $seconds = $secondsOf($run);

                $pendingRuns[] = [
                    'id' => (int) $run->id,
                    'is_accepted' => $isAccepted,
                    'counts_as_attempt' => $counts,
                    'solved_time' => (int) floor($seconds / 60),
                    'solved_seconds' => $seconds,
                    'verdict' => (string) ($run->answer?->short_name ?? 'PENDING'),
                ];

                // Regra ICPC: para a revelação da célula no primeiro AC.
                if ($isAccepted) {
                    break;
                }
            }
        }

        return [
            'short_name' => $attempts->first()?->problem?->short_name,
            'attempts' => $cell['attempts'],
            'is_solved' => $cell['is_solved'],
            'is_first_solver' => false,
            'solved_time' => $cell['solved_time'],
            'penalty_time' => $cell['penalty_time'],
            'pending' => $pending,
            'first_solve_key' => $cell['is_solved']
                ? Score::firstSolveKey($countable, $secondsOf)
                : null,
            'pending_runs' => $pendingRuns,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function markFirstSolvers(array $rows): array
    {
        $best = [];

        foreach ($rows as $row) {
            foreach ($row['problems'] as $cell) {
                if ($cell['first_solve_key'] === null) {
                    continue;
                }

                $problemId = $cell['problem_id'];

                if (! isset($best[$problemId]) || $cell['first_solve_key'] < $best[$problemId]) {
                    $best[$problemId] = $cell['first_solve_key'];
                }
            }
        }

        foreach ($rows as $index => $row) {
            $rows[$index]['problems'] = $row['problems']->map(function (array $cell) use ($best): array {
                $cell['is_first_solver'] = $cell['first_solve_key'] !== null
                    && ($best[$cell['problem_id']] ?? null) === $cell['first_solve_key'];

                return $cell;
            });
        }

        return $rows;
    }
}
