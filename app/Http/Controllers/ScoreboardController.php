<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\Leaderboard;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Site;
use App\Services\ContestClock;
use App\Support\ContestClockPayload;
use App\Support\ContestResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScoreboardController extends Controller
{
    /**
     * Display the scoreboard.
     *
     * Rebuilt on top of the real BOCA-schema Leaderboard/Score models
     * instead of the legacy `teams` table, which had no relation to actual
     * judged runs.
     *
     * @return View
     */
    public function index(Request $request)
    {
        ['contests' => $contests, 'contest' => $contest] = $this->resolveContestSelection($request);
        $problems = $contest
            ? $contest->problems()->where('is_fake', false)->reorder()->inContestOrder()->get()
            : collect();
        $frozen = $this->isFrozenFor($contest);
        $entries = $this->buildScoreboard($contest, $frozen);

        $viewer = auth()->user();
        $currentUserId = $viewer !== null ? (int) $viewer->user_id : null;
        $currentUserInScoreboard = $currentUserId !== null
            && collect($entries)->contains(fn (array $e): bool => (int) $e['user_id'] === $currentUserId);

        $summary = $this->buildSummary($contest, $problems, $entries, $frozen);
        $problemStats = $this->buildProblemStats($problems, $entries);
        $balloonColors = $this->buildBalloonColors($problems);
        $contestClock = $contest ? ContestClockPayload::forContest($contest) : null;

        return view('scoreboard', [
            'contest' => $contest,
            'contests' => $contests,
            'contestClock' => $contestClock,
            'problems' => $problems,
            'entries' => $entries,
            // Issue #211: a pagina precisa DIZER que esta congelada. Um
            // placar que esconde sem avisar e um placar errado.
            'frozen' => $frozen,
            'summary' => $summary,
            'problemStats' => $problemStats,
            'balloonColors' => $balloonColors,
            'currentUserId' => $currentUserId,
            'currentUserInScoreboard' => $currentUserInScoreboard,
        ]);
    }

    /**
     * Export the scoreboard as a CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        ['contest' => $contest] = $this->resolveContestSelection($request);
        $entries = $this->buildScoreboard($contest);

        $filename = 'placar_'.date('Y-m-d_H-i-s').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($entries) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, ['Posicao', 'Time', 'Problemas Resolvidos', 'Tempo Total']);
            foreach ($entries as $entry) {
                $name = $entry['user']->fullname ?? ('Usuario #'.$entry['user_id']);

                fputcsv($file, [
                    $entry['rank'],
                    $this->csvSafe($name),
                    $entry['problems_solved'],
                    $entry['total_time'],
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * `fullname` is a user-controlled registration field. A value like
     * `=HYPERLINK("http://evil")` opened in Excel/Sheets is interpreted as a
     * formula (CSV/formula injection) rather than plain text -- prefix a
     * leading =, +, -, @, tab, or CR with a single quote so spreadsheet apps
     * treat the cell as text.
     */
    private function csvSafe(string $value): string
    {
        if (preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Issue #211 -- esta pagina nao congelava de forma alguma.
     *
     * Ela nem chegava a perguntar: chamava getScoreboard() sem o parametro.
     * E /scoreboard e a pagina do projetor, sem autenticacao nenhuma (ver
     * applySiteVisibility() abaixo) -- na ultima hora de prova era o placar
     * ao vivo, aberto, para a sala inteira.
     *
     * A isencao e a mesma regra ja nomeada em Run::viewerSeesWithheldVerdicts():
     * quem pode ver veredito retido de equipe pode ver o placar
     * descongelado. Inventar uma segunda lista aqui seria criar duas
     * definicoes de "quem e da organizacao" para manter em sincronia.
     *
     * Um visitante anonimo nao e isento, e um membro de equipe que saia da
     * sessao continua vendo o placar congelado -- ao contrario da limitacao
     * de `own_site` documentada abaixo, aqui deslogar nao afrouxa nada.
     */
    private function isFrozenFor(?Contest $contest): bool
    {
        if (! $contest) {
            return false;
        }

        $viewer = auth()->user();

        if (Run::viewerSeesWithheldVerdicts($viewer)) {
            return false;
        }

        // Issue #276 -- a janela da SEDE de quem olha.
        //
        // Uma sede com duracao propria entra no congelamento em outro
        // instante, e o placar dela tem de acompanhar. Espectador sem sede
        // -- anonimo, ou conta sem sede -- recebe `null`, e
        // `isFrozenForAnyone()` responde por ele: congelado enquanto QUALQUER
        // sede ainda esconder, porque nao ha como saber de qual sede a
        // classificacao que ele veria viria.
        $siteId = $viewer?->site_id !== null ? (int) $viewer->site_id : null;
        $clock = app(ContestClock::class);

        return $siteId !== null
            ? $clock->isFrozenFor($contest, $siteId)
            : $clock->isFrozenForAnyone($contest);
    }

    private function buildScoreboard(?Contest $contest, ?bool $frozen = null): array
    {
        if (! $contest) {
            return [];
        }

        $frozen ??= $this->isFrozenFor($contest);
        $entries = Leaderboard::getScoreboard($contest->id, $frozen);

        foreach ($entries as &$entry) {
            $entry['user_id'] = $entry['user']->user_id ?? null;
            $entry['problems'] = collect($entry['problems'])->keyBy('problem_id');
        }
        unset($entry);

        $entries = $this->applySiteVisibility($entries);

        $siteIds = collect($entries)->map(fn (array $e) => $e['user']?->site_id)->filter()->unique()->values();
        $siteNames = $siteIds->isNotEmpty()
            ? Site::query()->whereIn('id', $siteIds)->pluck('name', 'id')
            : collect();

        foreach ($entries as &$entry) {
            $siteId = $entry['user']?->site_id;
            $entry['site_name'] = $siteId !== null ? $siteNames->get($siteId) : null;
        }
        unset($entry);

        return $entries;
    }

    /**
     * Build scoreboard header summary counters and strict contest status.
     *
     * @param  Collection<int, Problem>  $problems
     * @param  list<array<string, mixed>>  $entries
     * @return array{total_teams: int, active_teams: int, total_problems: int, total_balloons: int, contest_status: string}
     */
    private function buildSummary(?Contest $contest, Collection $problems, array $entries, bool $frozen): array
    {
        $totalTeams = count($entries);
        $activeTeams = count(array_filter(
            $entries,
            fn (array $e): bool => (int) ($e['problems_solved'] ?? 0) > 0
        ));
        $totalBalloons = array_sum(array_map(
            fn (array $e): int => (int) ($e['problems_solved'] ?? 0),
            $entries
        ));

        return [
            'total_teams' => $totalTeams,
            'active_teams' => $activeTeams,
            'total_problems' => $problems->count(),
            'total_balloons' => $totalBalloons,
            'contest_status' => $this->resolveContestStatus($contest, $frozen),
        ];
    }

    private function resolveContestStatus(?Contest $contest, bool $frozen): string
    {
        if (! $contest) {
            return 'none';
        }

        // Strict precedence: frozen always wins over ended (Issues #189/#225).
        if ($frozen) {
            return 'frozen';
        }

        if ($contest->isFinalized()) {
            return 'ended';
        }

        if (! $contest->hasStarted()) {
            return 'upcoming';
        }

        $viewer = auth()->user();
        $siteId = $viewer?->site_id !== null ? (int) $viewer->site_id : null;
        $endTime = $siteId !== null
            ? app(ContestClock::class)->endTimeFor($contest, $siteId)
            : $contest->end_time;

        if (! $contest->is_active || ($endTime !== null && now()->gt($endTime))) {
            return 'ended';
        }

        return 'live';
    }

    /**
     * Compute per-problem stats exclusively from `$entries` to preserve freeze
     * boundaries without touching `Score`, `Run`, or `Task`.
     *
     * @param  Collection<int, Problem>  $problems
     * @param  list<array<string, mixed>>  $entries
     * @return array<int, array{solved_count: int, attempted_count: int, pending_count: int, total_attempts: int, solve_rate: float, first_solver_user_id: ?int}>
     */
    private function buildProblemStats(Collection $problems, array $entries): array
    {
        $stats = [];

        foreach ($problems as $problem) {
            $problemId = (int) $problem->id;
            $solvedCount = 0;
            $attemptedCount = 0;
            $pendingCount = 0;
            $totalAttempts = 0;
            $firstSolverUserId = null;

            foreach ($entries as $entry) {
                $cell = $entry['problems']->get($problemId);
                if ($cell === null) {
                    continue;
                }

                $isSolved = (bool) ($cell['is_solved'] ?? false);
                $attempts = (int) ($cell['attempts'] ?? 0);
                $pending = (int) ($cell['pending'] ?? 0);
                $isFirstSolver = (bool) ($cell['is_first_solver'] ?? false);

                if ($isSolved) {
                    $solvedCount++;
                }

                if ($isSolved || $attempts > 0 || $pending > 0) {
                    $attemptedCount++;
                }

                if (! $isSolved && $pending > 0) {
                    $pendingCount += $pending;
                }

                $totalAttempts += $attempts + $pending;

                if ($isFirstSolver && $isSolved && $firstSolverUserId === null && $entry['user_id'] !== null) {
                    $firstSolverUserId = (int) $entry['user_id'];
                }
            }

            $stats[$problemId] = [
                'solved_count' => $solvedCount,
                'attempted_count' => $attemptedCount,
                'pending_count' => $pendingCount,
                'total_attempts' => $totalAttempts,
                'solve_rate' => $attemptedCount > 0 ? round(($solvedCount / $attemptedCount) * 100, 1) : 0.0,
                'first_solver_user_id' => $firstSolverUserId,
            ];
        }

        return $stats;
    }

    /**
     * Resolve deterministic Turing 2026 balloon colors and WCAG contrast strokes
     * for each visible contest problem.
     *
     * @param  Collection<int, Problem>  $problems
     * @return array<int, array{hex: string, stroke: string, name: string}>
     */
    private function buildBalloonColors(Collection $problems): array
    {
        return self::balloonColorsFor($problems);
    }

    /**
     * Resolve deterministic Turing 2026 balloon colors and WCAG contrast strokes
     * for each visible contest problem.
     *
     * @param  Collection<int, Problem>  $problems
     * @return array<int, array{hex: string, stroke: string, name: string}>
     */
    public static function balloonColorsFor(Collection $problems): array
    {
        $palette = [
            ['#079BD0', __('Azul Turing')],
            ['#FFD900', __('Amarelo Ouro')],
            ['#169377', __('Verde Esmeralda')],
            ['#DC2626', __('Vermelho Rubi')],
            ['#7C3AED', __('Roxo Violeta')],
            ['#F97316', __('Laranja Âmbar')],
            ['#EC4899', __('Rosa Magenta')],
            ['#091B4A', __('Azul Marinho')],
            ['#84CC16', __('Verde Lima')],
            ['#5CDBFF', __('Ciano Arena')],
            ['#B45309', __('Bronze')],
            ['#E2E8F0', __('Prata')],
        ];

        $colors = [];

        foreach ($problems->values() as $index => $problem) {
            $rawHex = (string) ($problem->color_hex ?? '');
            $hasValidHex = preg_match('/^#[0-9A-Fa-f]{6}\z/', $rawHex) === 1;
            $paletteEntry = $palette[$index % 12];

            $hex = $hasValidHex ? strtoupper($rawHex) : $paletteEntry[0];
            $customName = trim((string) ($problem->color_name ?? ''));

            if ($customName !== '') {
                $name = $customName;
            } elseif (! $hasValidHex) {
                $name = $paletteEntry[1];
            } else {
                $name = strtoupper($hex);
            }

            $colors[(int) $problem->id] = [
                'hex' => $hex,
                'stroke' => self::contrastStroke($hex),
                'name' => $name,
            ];
        }

        return $colors;
    }

    private static function relativeLuminance(string $hex): float
    {
        $channels = [
            hexdec(substr($hex, 1, 2)) / 255,
            hexdec(substr($hex, 3, 2)) / 255,
            hexdec(substr($hex, 5, 2)) / 255,
        ];

        $linear = array_map(static function (float $c): float {
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    private static function contrastStroke(string $hex): string
    {
        $luminance = self::relativeLuminance($hex);

        if ($luminance > 0.45) {
            return '#091B4A';
        }

        if ($luminance < 0.08) {
            return '#9BACC1';
        }

        return '#07152A';
    }

    /**
     * A team logged in at a site configured with score_visibility =
     * 'own_site' only sees their own site's rows -- admins/judges/staff/
     * spectators always get the unrestricted view, matching BOCA's
     * admin/score bypass on sitescorelevel.
     *
     * Known limitation, kept intentionally: /scoreboard and /scoreboard/
     * export have no auth middleware (a deliberate, pre-existing feature --
     * a public spectator/projector link that works without logging in, see
     * ScoreboardControllerTest::test_scoreboard_index_page_loads_and_
     * displays_teams). A guest therefore always gets the unrestricted view,
     * so a team member can trivially bypass their own site's 'own_site'
     * restriction by logging out. This is a courtesy filter for logged-in
     * team accounts, not a hard access control. If a real event needs
     * own_site to be airtight against a determined visitor, that requires
     * also requiring auth on the scoreboard routes -- a separate, breaking
     * change to a route that's public today.
     */
    private function applySiteVisibility(array $entries): array
    {
        $viewer = auth()->user();

        if (! $viewer || $viewer->isAdmin() || $viewer->isJudge() || $viewer->isStaff() || $viewer->isSpectator()) {
            return $entries;
        }

        $site = $viewer->site;
        if (! $site || $site->score_visibility !== 'own_site') {
            return $entries;
        }

        return array_values(array_filter(
            $entries,
            fn ($entry) => ($entry['user']->site_id ?? null) === $viewer->site_id
        ));
    }

    /**
     * @return array{contests: Collection<int, Contest>, contest: ?Contest}
     */
    private function resolveContestSelection(Request $request): array
    {
        $requestedId = $request->integer('contest_id') ?: ($request->integer('contest') ?: null);

        return ContestResolver::resolve(auth()->user(), $requestedId);
    }
}
