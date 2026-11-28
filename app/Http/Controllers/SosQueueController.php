<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\ContestLog;
use App\Models\Site;
use App\Models\SosCall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Issue #139 -- the staff half of the S.O.S.
 *
 * A screen of its own rather than more rows on StaffController::tasks().
 * The task queue is balloons and printouts, worked through in order; this is
 * the list you glance at to see whether anyone in the room is stuck, and its
 * two actions ("estou indo" / "resolvido") are not the task queue's single
 * "Marcar concluida".
 *
 * Audience: the people physically present at the site. That is the staff
 * (user_type=staff) and the site coordinator (user_type=site), who is the
 * local organisation and already answers that site's clarifications and
 * works its task queue -- plus admins, as everywhere. Deliberately NOT
 * judges: a judge rules on problems, and BOCA routes the S.O.S. to the site,
 * not to the jury. That distinction is the whole point of the issue.
 */
class SosQueueController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:staff,site,admin']);
    }

    public function index(Request $request): View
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
        if (! in_array($status, ['unresolved', SosCall::STATUS_OPEN, SosCall::STATUS_ACKNOWLEDGED, SosCall::STATUS_RESOLVED], true)) {
            $status = '';
        }

        $search = trim((string) $request->query('q', ''));

        $calls = SosCall::query()
            ->when($selectedContestId, fn ($query) => $query->where('contest_id', $selectedContestId))
            ->when($selectedSiteId, fn ($query) => $query->where('site_id', $selectedSiteId))
            ->when($status === 'unresolved', fn ($query) => $query->unresolved())
            ->when(in_array($status, [SosCall::STATUS_OPEN, SosCall::STATUS_ACKNOWLEDGED, SosCall::STATUS_RESOLVED], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('note', 'like', $like)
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
                'acknowledgedBy:user_id,fullname,username',
                'resolvedBy:user_id,fullname,username',
            ])
            // Open first, then acknowledged, then resolved: the states
            // sort alphabetically in the wrong order, so it is spelled
            // out rather than left to `orderBy('status')`.
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'acknowledged' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->get();

        return view('staff.sos', [
            'contest' => $contest,
            'contests' => $contests,
            'sites' => $sites,
            'canSwitchContest' => $canSwitchContest,
            'canSwitchSite' => $canSwitchSite,
            'calls' => $calls,
            'openCount' => $calls->where('status', SosCall::STATUS_OPEN)->count(),
            'filters' => [
                'contest_id' => $selectedContestId ? (string) $selectedContestId : '',
                'site_id' => $selectedSiteId ? (string) $selectedSiteId : '',
                'status' => $status,
                'q' => $search,
            ],
        ]);
    }

    public function acknowledge(Request $request, SosCall $sosCall): RedirectResponse
    {
        $this->authorizeCallAccess($sosCall);

        if (! $sosCall->acknowledge(auth()->user())) {
            return redirect()->route('staff.sos', $this->filterParams($request))
                ->with('error', 'Esse chamado ja foi atendido ou resolvido.');
        }

        $this->log($sosCall, 'acknowledged');

        return redirect()->route('staff.sos', $this->filterParams($request))
            ->with('success', 'Chamado marcado como em atendimento.');
    }

    public function resolve(Request $request, SosCall $sosCall): RedirectResponse
    {
        $this->authorizeCallAccess($sosCall);

        if (! $sosCall->resolve(auth()->user())) {
            return redirect()->route('staff.sos', $this->filterParams($request))
                ->with('error', 'Esse chamado ja foi resolvido.');
        }

        $this->log($sosCall, 'resolved');

        return redirect()->route('staff.sos', $this->filterParams($request))
            ->with('success', 'Chamado resolvido.');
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

    private function log(SosCall $call, string $what): void
    {
        $staff = auth()->user();

        ContestLog::log(
            $call->contest_id,
            'info',
            "S.O.S. #{$call->id} {$what} by {$staff->username}",
            siteId: $call->site_id,
            userId: $staff->user_id,
            context: ['sos_call_id' => $call->id, 'status' => $call->status],
        );
    }

    /**
     * The listing scopes by contest and site, so the two actions have to as
     * well. Without this, a staff member at site B could acknowledge (and,
     * worse, resolve) site A's emergency by incrementing an id -- which is
     * not a permissions abstraction but a team at site A whose call is now
     * marked handled by somebody who is not in the building.
     */
    private function authorizeCallAccess(SosCall $call): void
    {
        $user = auth()->user();

        $this->authorizeScopedAccess(
            $user->contest_id,
            $call->contest_id,
            'Voce nao pode atender chamados de outro contest.'
        );

        if ($user->site_id && ! $user->isAdmin() && $call->site_id !== $user->site_id) {
            abort(403, 'Voce nao pode atender chamados de outra sede.');
        }
    }
}
