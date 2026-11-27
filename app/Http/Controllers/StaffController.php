<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\Site;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Staff task screen (BOCA's staff/task.php) -- printing/balloon-delivery
 * style tasks that a staff member claims and marks done.
 */
class StaffController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:staff,admin']);
    }

    public function tasks(Request $request): View
    {
        $user = auth()->user();
        $canSwitchContest = ! $user->contest_id;
        $canSwitchSite = ! $user->site_id || $user->isAdmin();

        $contests = $canSwitchContest
            ? Contest::query()->competition()->orderByDesc('is_active')->orderByDesc('id')->get(['id', 'name', 'is_active'])
            : Contest::query()->whereKey($user->contest_id)->get(['id', 'name', 'is_active']);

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
            : $user->site_id;

        $status = (string) $request->query('status', '');
        if (! in_array($status, ['pending', 'processing', 'done'], true)) {
            $status = '';
        }

        $search = trim((string) $request->query('q', ''));

        $tasks = Task::query()
            ->where('status', '!=', 'deleted')
            ->when($selectedContestId, fn ($query) => $query->where('contest_id', $selectedContestId))
            ->when($selectedSiteId, fn ($query) => $query->where('site_id', $selectedSiteId))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('description', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u
                            ->where('fullname', 'like', $like)
                            ->orWhere('username', 'like', $like)
                            ->orWhere('description', 'like', $like))
                        ->orWhereHas('site', fn ($s) => $s->where('name', 'like', $like))
                        ->orWhereHas('contest', fn ($c) => $c->where('name', 'like', $like));
                });
            })
            ->with([
                'contest:id,name',
                'site:id,name',
                'user:user_id,fullname,username,description',
                'staff:user_id,fullname,username',
            ])
            ->orderBy('status')
            ->orderByDesc('created_at')
            ->get();

        return view('staff.tasks', [
            'contest' => $contest,
            'contests' => $contests,
            'sites' => $sites,
            'canSwitchContest' => $canSwitchContest,
            'canSwitchSite' => $canSwitchSite,
            'tasks' => $tasks,
            'filters' => [
                'contest_id' => $selectedContestId ? (string) $selectedContestId : '',
                'site_id' => $selectedSiteId ? (string) $selectedSiteId : '',
                'status' => $status,
                'q' => $search,
            ],
        ]);
    }

    public function complete(Request $request, Task $task): RedirectResponse
    {
        $this->authorizeTaskAccess($task);

        $task->update([
            'status' => 'done',
            // Contest uses SoftDeletes -- a Task can outlive its contest
            // being soft-deleted, so ->contest can resolve to null here.
            'completed_time' => $task->contest?->getContestTime() ?? 0,
            'staff_id' => auth()->id(),
            'staff_site_id' => auth()->user()->site_id,
        ]);

        return redirect()
            ->route('staff.tasks', $this->filterParams($request))
            ->with('success', "Tarefa #{$task->task_number} marcada como concluida.");
    }

    /**
     * @return array<string, string>
     */
    private function filterParams(Request $request): array
    {
        return array_filter(
            $request->only(['contest_id', 'site_id', 'status', 'q']),
            fn ($value) => is_string($value) && $value !== ''
        );
    }

    /**
     * Issue #94 -- hand the print request's file to the staff member who is
     * going to print it.
     *
     * The file is a competitor's source code during a live contest, so it
     * goes through exactly the same contest-and-site scoping the completion
     * action uses: the staff of that team's site, and nobody else.
     */
    public function downloadFile(Task $task): StreamedResponse
    {
        $this->authorizeTaskAccess($task);

        if ($task->is_system || ! $task->file_path || ! Storage::disk('local')->exists($task->file_path)) {
            abort(404, 'Esta tarefa nao tem arquivo para baixar.');
        }

        return Storage::disk('local')->download(
            $task->file_path,
            $task->filename ?: 'impressao.txt',
            // Never inline: the staff machine must not render a competitor's
            // file in the browser.
            ['Content-Disposition' => 'attachment', 'Cache-Control' => 'no-store, private']
        );
    }

    private function authorizeTaskAccess(Task $task): void
    {
        $user = auth()->user();

        $this->authorizeScopedAccess(
            $user->contest_id,
            $task->contest_id,
            'Voce nao pode concluir tarefas de outro contest.'
        );

        // Issue #87: the listing scopes by site, so the action has to as
        // well -- otherwise another site's task is still completable by
        // guessing its id.
        if ($user->site_id && ! $user->isAdmin() && $task->site_id !== $user->site_id) {
            abort(403, 'Voce nao pode concluir tarefas de outra sede.');
        }
    }
}
