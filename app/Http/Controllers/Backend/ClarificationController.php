<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Clarification;
use App\Models\Contest;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClarificationController extends Controller
{
    public function index(Request $request): View
    {
        $contests = Contest::query()
            ->competition()
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get(['id', 'name', 'is_active']);

        $selectedContestId = $request->integer('contest_id') ?: null;
        if ($selectedContestId && ! $contests->contains('id', $selectedContestId)) {
            $selectedContestId = null;
        }

        $sites = Site::query()
            ->when($selectedContestId, fn ($query) => $query->where('contest_id', $selectedContestId))
            ->orderBy('name')
            ->get(['id', 'name', 'contest_id']);

        $selectedSiteId = $request->integer('site_id') ?: null;

        $status = (string) $request->query('status', '');
        if (! in_array($status, ['pending', 'answered'], true)) {
            $status = '';
        }

        $search = trim((string) $request->query('q', ''));

        $answeredStatuses = ['answered', 'broadcast_site', 'broadcast_all'];

        $clarifications = Clarification::query()
            ->when($selectedContestId, fn ($query) => $query->where('contest_id', $selectedContestId))
            ->when($selectedSiteId, fn ($query) => $query->where('site_id', $selectedSiteId))
            ->when($status === 'pending', fn ($query) => $query->whereNotIn('status', $answeredStatuses))
            ->when($status === 'answered', fn ($query) => $query->whereIn('status', $answeredStatuses))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('question', 'like', $like)
                        ->orWhere('answer', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u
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
                'contest:id,name',
                'site:id,name',
                'user:user_id,fullname,username,description',
                'problem:id,short_name,name',
            ])
            ->orderByRaw("CASE WHEN status IN ('answered', 'broadcast_site', 'broadcast_all') THEN 1 ELSE 0 END")
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Clarification $item) use ($answeredStatuses) {
                $item->setAttribute('answered', in_array($item->status, $answeredStatuses, true));
                $item->setAttribute('team_name', $item->user?->fullname ?? $item->user?->username);
                $item->setAttribute('problem_label', $item->problem
                    ? trim($item->problem->short_name.' - '.$item->problem->name)
                    : ($item->problem_id ? 'Problema #'.$item->problem_id : null));

                return $item;
            });

        return view('backend.clarifications', [
            'clarifications' => $clarifications,
            'contests' => $contests,
            'sites' => $sites,
            'contest' => $selectedContestId ? $contests->firstWhere('id', $selectedContestId) : null,
            'filters' => [
                'contest_id' => $selectedContestId ? (string) $selectedContestId : '',
                'site_id' => $selectedSiteId ? (string) $selectedSiteId : '',
                'status' => $status,
                'q' => $search,
            ],
        ]);
    }

    public function answer(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'answer' => ['required', 'string'],
        ]);

        $clarification = Clarification::with('contest')->findOrFail($id);

        $clarification->update([
            'answer' => $validated['answer'],
            'status' => 'answered',
            'judge_id' => $request->user()?->user_id,
            'answered_time' => $clarification->contest?->getContestTime() ?? 0,
        ]);

        return redirect()
            ->route('backend.clarifications', $this->filterParams($request))
            ->with('success', 'Resposta enviada!');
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
}
