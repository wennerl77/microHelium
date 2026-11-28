<?php

namespace App\Http\Controllers;

use App\Jobs\JudgeRunJob;
use App\Models\Answer;
use App\Models\Contest;
use App\Models\ContestLog;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Score;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manual judging screen for the "judge" and "admin" roles. BOCA's judge/run.php
 * (own runs) and judge/runchief.php (chief judge, all runs) are collapsed into
 * one screen here since there's no per-judge run assignment/locking in the
 * current schema -- any judge/admin can see and judge any pending run in
 * their contest.
 */
class JudgeController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:judge,admin']);
    }

    public function index(Request $request): View
    {
        $user = auth()->user();
        $canSwitchContest = ! $user->contest_id;
        $canSwitchSite = $user->isAdmin() || ! $user->site_id;

        $contests = $canSwitchContest
            ? Contest::query()->competition()->orderByDesc('is_active')->orderByDesc('id')->get(['id', 'name', 'is_active', 'verification_required'])
            : Contest::query()->whereKey($user->contest_id)->get(['id', 'name', 'is_active', 'verification_required']);

        $selectedContestId = $canSwitchContest
            ? ($request->integer('contest_id') ?: null)
            : $user->contest_id;

        if ($canSwitchContest && $selectedContestId && ! $contests->contains('id', $selectedContestId)) {
            $selectedContestId = null;
        }

        $contest = $selectedContestId ? $contests->firstWhere('id', $selectedContestId) : null;

        $sites = $canSwitchSite
            ? Site::query()
                ->when($selectedContestId, fn ($query) => $query->where('contest_id', $selectedContestId))
                ->orderBy('name')
                ->get(['id', 'name', 'contest_id'])
            : collect();

        $selectedSiteId = $canSwitchSite
            ? ($request->integer('site_id') ?: null)
            : null;

        $search = trim((string) $request->query('q', ''));

        $query = Run::query()
            ->when($selectedContestId, fn ($q) => $q->where('contest_id', $selectedContestId))
            ->when($selectedSiteId, fn ($q) => $q->where('site_id', $selectedSiteId))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($sub) use ($like, $search) {
                    if (ctype_digit(ltrim($search, '#'))) {
                        $sub->orWhere('run_number', (int) ltrim($search, '#'));
                    }
                    $sub->orWhereHas('user', fn ($u) => $u
                        ->where('fullname', 'like', $like)
                        ->orWhere('username', 'like', $like)
                        ->orWhere('description', 'like', $like))
                        ->orWhereHas('problem', fn ($p) => $p
                            ->where('short_name', 'like', $like)
                            ->orWhere('name', 'like', $like))
                        ->orWhereHas('site', fn ($s) => $s->where('name', 'like', $like))
                        ->orWhereHas('contest', fn ($c) => $c->where('name', 'like', $like));
                });
            })
            ->with([
                'contest:id,name,verification_required',
                'problem:id,short_name,name',
                'language:id,name',
                'user:user_id,fullname,username,description',
                'answer:id,name,short_name,is_accepted',
                'site:id,name,max_judge_wait_time',
                'verifier:user_id,fullname,username',
            ])
            ->orderByDesc('created_at');

        // A judge stationed at a site only judges their own site's runs
        // plus whatever other sites were explicitly routed to them
        // (Backend\SiteController's "judging routes"). No site set on
        // the judge, or an admin, keeps the original contest-wide view.
        if (! $user->isAdmin() && $user->site_id && $user->site) {
            $query->whereIn('site_id', $user->site->routedJudgingSiteIds());
        }

        $runs = $query->get();

        $pendingRuns = $runs->whereIn('status', ['pending', 'judging']);
        $judgedRuns = $runs->where('status', 'judged')->take(50);

        $hasVerificationRequired = $contest
            ? (bool) $contest->verification_required
            : $runs->contains(fn (Run $run) => (bool) $run->contest?->verification_required);

        $awaitingVerification = $runs
            ->where('status', 'judged')
            ->filter(fn (Run $run) => (bool) $run->contest?->verification_required && ! $run->isVerified())
            ->values();

        $answersByContest = Answer::query()
            ->when($selectedContestId, fn ($q) => $q->where('contest_id', $selectedContestId))
            ->orderBy('sort_order')
            ->get()
            ->groupBy('contest_id');

        $answers = $selectedContestId
            ? ($answersByContest->get($selectedContestId) ?? collect())
            : collect();

        $problems = $contest
            ? Problem::where('contest_id', $contest->id)
                ->where('is_fake', false)
                ->orderBy('sort_order')
                ->withCount(['runs as waiting_runs_count' => fn ($q) => $q->where('status', 'pending')])
                ->get()
            : collect();

        $filters = [
            'contest_id' => $selectedContestId ? (string) $selectedContestId : '',
            'site_id' => $selectedSiteId ? (string) $selectedSiteId : '',
            'q' => $search,
        ];

        return view('judge.runs', compact(
            'contest',
            'contests',
            'sites',
            'canSwitchContest',
            'canSwitchSite',
            'pendingRuns',
            'judgedRuns',
            'awaitingVerification',
            'hasVerificationRequired',
            'answers',
            'answersByContest',
            'problems',
            'filters'
        ));
    }

    public function judge(Request $request, Run $run): RedirectResponse
    {
        $this->authorizeRunAccess($run);

        if ($run->status === 'judged') {
            return back()->withErrors(['answer_id' => "Run #{$run->run_number} ja foi julgada. Use a API de rejudge para reabrir antes de julgar de novo."]);
        }

        $validated = $request->validate([
            'answer_id' => 'required|exists:answers,id',
        ]);

        // Issue #201 -- setting a verdict by hand is the most consequential
        // single action in the system: it moves the standings and there is
        // no second instance. Prove it is you, now.
        $this->assertReauthenticated($request);

        $answer = Answer::findOrFail($validated['answer_id']);
        $this->assertAnswerBelongsToRunsContest($answer, $run);

        $previous = $run->answer;

        $run->update([
            'status' => 'judged',
            'answer_id' => $answer->id,
            'judge_id' => auth()->id(),
            'judge_site_id' => auth()->user()->site_id,
            // Contest uses SoftDeletes -- a Run can outlive its contest
            // being soft-deleted, so ->contest can resolve to null here.
            'judged_time' => $run->contest?->getContestTime() ?? 0,
        ]);

        Score::updateScore($run);

        ContestLog::info($run->contest_id, "Run #{$run->run_number} manually judged", [
            'judge_id' => auth()->id(),
            'answer_id' => $answer->id,
        ]);

        $this->recordManualVerdict($run, $previous, $answer, $request->input('reason'));

        return redirect()->route('judge.runs')->with('success', "Run #{$run->run_number} julgada como {$answer->name}.");
    }

    /**
     * Issue #138 -- release a judged verdict to the team.
     *
     * Lives on this controller because this is where manual judging already
     * lives, and because verifying is the same person's next action after
     * judging by hand. The work itself is Controller::markRunVerified(),
     * shared with Api\RunController::verify() so the web door and the token
     * door cannot drift on what verifying means.
     *
     * Note there is no answer_id in this request, deliberately: a verifier
     * confirms a verdict or rejudges it, never edits it in place. See
     * Controller::markRunVerified() for why that is the right shape.
     */
    public function verify(Request $request, Run $run): RedirectResponse
    {
        $this->authorizeRunAccess($run);

        if ($run->status !== 'judged') {
            return back()->withErrors(['verify' => "Run #{$run->run_number} ainda nao tem veredito para verificar."]);
        }

        $validated = $request->validate([
            'verify_comment' => 'nullable|string|max:2000',
        ]);

        $this->markRunVerified($run, $validated['verify_comment'] ?? null);

        return redirect()->route('judge.runs')->with('success', "Veredito da run #{$run->run_number} liberado para a equipe.");
    }

    /**
     * Issue #138 -- take a released verdict back off the board.
     */
    public function unverify(Run $run): RedirectResponse
    {
        $this->authorizeRunAccess($run);

        $this->markRunUnverified($run);

        return redirect()->route('judge.runs')->with('success', "Verificacao da run #{$run->run_number} revogada; o veredito voltou a ficar oculto para a equipe.");
    }

    /**
     * Issue #193 -- hold this problem's judging.
     *
     * The case: mid-contest the jury finds the expected output of problem C
     * is wrong. Teams keep submitting C, every submission collects a WRONG
     * ANSWER caused by the jury's own defect, and each costs twenty penalty
     * minutes. Deactivating the problem would take the statement away from
     * the teams; this holds only the verdict.
     *
     * Submissions keep being accepted and stay `pending`, so the team sees
     * "being evaluated", which is true.
     */
    public function pauseJudging(Request $request, Problem $problem): RedirectResponse
    {
        if ($problem->isJudgingPaused()) {
            return back()->with('success', 'O julgamento deste problema ja estava pausado.');
        }

        $problem->update([
            'judging_paused_at' => now(),
            'judging_paused_by' => auth()->id(),
        ]);

        ContestLog::warning($problem->contest_id, "Julgamento do problema {$problem->short_name} pausado", [
            'problem_id' => $problem->id,
            'user_id' => auth()->id(),
        ]);

        return back()->with('success', "Julgamento de {$problem->short_name} pausado. Os envios continuam entrando e ficam aguardando.");
    }

    /**
     * Release the hold, and push the waiting runs back into judging.
     *
     * Re-dispatching matters: the runs that arrived while paused were never
     * queued anywhere -- JudgeRunJob returned early and the pull queue
     * skipped them -- so without this they would sit `pending` until
     * runs:reconcile-stuck (#45) noticed, which is a backstop and not a
     * plan.
     */
    public function resumeJudging(Request $request, Problem $problem): RedirectResponse
    {
        if (! $problem->isJudgingPaused()) {
            return back()->with('success', 'O julgamento deste problema nao estava pausado.');
        }

        $problem->update([
            'judging_paused_at' => null,
            'judging_paused_by' => null,
        ]);

        $waiting = Run::where('problem_id', $problem->id)
            ->where('status', 'pending')
            ->get();

        foreach ($waiting as $run) {
            if ($problem->isAutoJudgeEnabledFor($run->language)) {
                JudgeRunJob::dispatch($run);
            }
        }

        ContestLog::info($problem->contest_id, "Julgamento do problema {$problem->short_name} retomado", [
            'problem_id' => $problem->id,
            'user_id' => auth()->id(),
            'requeued' => $waiting->count(),
        ]);

        return back()->with('success', "Julgamento de {$problem->short_name} retomado. {$waiting->count()} envio(s) voltaram para a fila.");
    }
}
