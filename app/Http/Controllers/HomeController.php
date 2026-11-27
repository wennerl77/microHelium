<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\Problem;
use App\Models\Run;
use App\Services\Clics\FreezeWindow;
use App\Support\ContestClockPayload;
use App\Support\ContestResolver;
use Helium\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    /**
     * Show the application dashboard with statistics.
     *
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Issue #106: these two used to count `exercises` and `teams`, the
        // 2017 Helium tables, while the submission counts right below came
        // from `runs`. A contest created through the wizard writes to
        // `problems` and `users`, so the dashboard showed "0 problems, 0
        // teams, N submissions" -- four numbers side by side, two of them
        // contradicting the other two.
        $requestedId = $request->integer('contest_id') ?: null;
        ['contests' => $contests, 'contest' => $contest] = ContestResolver::resolve(auth()->user(), $requestedId);
        $contestClock = $contest ? ContestClockPayload::forContest($contest) : null;

        $totalProblems = $contest ? Problem::where('contest_id', $contest->id)->count() : 0;
        $totalTeams = $contest
            ? User::where('contest_id', $contest->id)->where('user_type', User::TYPE_TEAM)->count()
            : 0;

        // Use runs table (BOCA schema) for submissions
        $totalSubmissions = 0;
        $acceptedSubmissions = 0;
        $recentSubmissions = collect([]);

        if ($contest && Schema::hasTable('runs')) {
            // Scoped to the same contest as the two counts above, so all
            // four numbers describe one thing.
            $totalSubmissions = DB::table('runs')->where('contest_id', $contest->id)->count();
            $freeze = $contest->unfrozen_at === null ? app(FreezeWindow::class) : null;

            // Accepted submissions have answer_id = 1 (typically "Yes/Accepted")
            $acceptedQuery = DB::table('runs')
                ->leftJoin('answers', 'runs.answer_id', '=', 'answers.id')
                ->where('runs.contest_id', $contest->id)
                ->where('answers.is_accepted', true)
                // Issue #138: this counter is public (routes/web.php:39 has
                // no auth) and it is per contest, so an unreleased AC would
                // tick it up in front of the whole hall -- "somebody just
                // solved something" is most of the verdict. Staff are not
                // exempted here because the number is one figure shared by
                // every viewer of one page; the judge screen is where staff
                // see withheld work.
                ->when($contest->verification_required, fn ($q) => $q->whereNotNull('runs.verified_at'));

            if ($freeze) {
                $acceptedSubmissions = $acceptedQuery
                    ->select('runs.contest_id', 'runs.site_id', 'runs.contest_time')
                    ->get()
                    ->reject(function ($row) use ($contest, $freeze) {
                        $runStub = (new Run)->forceFill([
                            'contest_id' => $row->contest_id,
                            'site_id' => $row->site_id,
                            'contest_time' => $row->contest_time,
                        ]);

                        return $freeze->covers($contest, $runStub);
                    })
                    ->count();
            } else {
                $acceptedSubmissions = $acceptedQuery->count();
            }

            $recentSubmissions = DB::table('runs')
                ->leftJoin('users', 'runs.user_id', '=', 'users.user_id')
                ->leftJoin('problems', 'runs.problem_id', '=', 'problems.id')
                ->leftJoin('answers', 'runs.answer_id', '=', 'answers.id')
                ->leftJoin('languages', 'runs.language_id', '=', 'languages.id')
                ->where('runs.contest_id', $contest->id)
                ->select('runs.*', 'users.fullname as team_name', 'problems.name as problem_name',
                         'answers.short_name as result', 'languages.name as language')
                ->orderBy('runs.created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($submission) use ($contest, $freeze) {
                    // Issue #138. This list is OTHER teams' runs, on a page
                    // anonymous visitors can open, so it is the widest
                    // verdict disclosure on the site: a withheld verdict
                    // shown here reaches the team it belongs to by way of
                    // the projector. Masked for every viewer who is not
                    // running the event (Run::viewerSeesWithheldVerdicts()).
                    $withheldByVerification = $contest->verification_required
                        && $submission->verified_at === null;
                    $withheldByFreeze = false;

                    if ($freeze) {
                        $runStub = (new Run)->forceFill([
                            'contest_id' => $submission->contest_id,
                            'site_id' => $submission->site_id,
                            'contest_time' => $submission->contest_time,
                        ]);
                        $withheldByFreeze = $freeze->covers($contest, $runStub);
                    }

                    $withheld = ($withheldByVerification || $withheldByFreeze)
                        && ! Run::viewerSeesWithheldVerdicts(auth()->user());

                    if ($withheld) {
                        $submission->result = null;
                        $submission->status = 'judging';
                        $submission->answer_id = null;
                        $submission->judged_time = null;
                        $submission->auto_judge_result = null;
                        // The select above is `runs.*`, so the judged
                        // program's own output rides along -- and for a
                        // wrong answer that output IS the verdict, readable
                        // by anyone who opens the page. Found in review:
                        // Controller::maskWithheldVerdict() and
                        // SubmissionController::maskWithheldRow() already
                        // cleared these two and this one did not, which is
                        // the drift a shared rule is supposed to prevent.
                        $submission->auto_judge_stdout = null;
                        $submission->auto_judge_stderr = null;
                    }

                    // home.blade.php renders `$submission->time . 's'` in the
                    // "Tempo" column, and nothing ever selected a `time` --
                    // the dashboard threw "Undefined property: stdClass::
                    // $time" the moment a contest had its first submission.
                    // The judged duration is what that column means.
                    $submission->time = $submission->auto_judge_start && $submission->auto_judge_end
                        ? max(0, strtotime($submission->auto_judge_end) - strtotime($submission->auto_judge_start))
                        : null;

                    return $submission;
                });
        }

        return view('home', compact('totalProblems', 'totalTeams', 'totalSubmissions', 'acceptedSubmissions', 'recentSubmissions', 'contest', 'contests', 'contestClock'));
    }
}