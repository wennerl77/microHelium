<?php

namespace App\Http\Middleware;

use App\Services\ContestClock;
use App\Support\ContestClockPayload;
use App\Support\ContestResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloqueia todas as rotas web de competidores (TYPE_TEAM) em competições
 * reais (is_practice = false) antes do início e após o término da prova,
 * exibindo apenas a tela do Pato com o estado correspondente.
 */
class EnsureContestRunningForTeams
{
    public function __construct(private ContestClock $clock) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isParticipant()) {
            return $next($request);
        }

        $contest = $user->contest ?? $user->site?->contest;
        if ($contest === null) {
            $contest = ContestResolver::resolve($user)['contest'];
        }

        if ($contest === null || $contest->is_practice) {
            return $next($request);
        }

        $siteId = $user->site_id !== null ? (int) $user->site_id : null;

        if ($this->clock->isRunningFor($contest, $siteId)) {
            return $next($request);
        }

        $state = ($contest->start_time === null || now()->lt($contest->start_time))
            ? 'upcoming'
            : 'ended';

        $message = $state === 'upcoming'
            ? __('A competição ainda não começou.')
            : __('Estamos computando os resultados e logo logo vocês saberão o resultado');

        if (! $request->isMethodSafe()) {
            abort(403, $message);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'state' => $state,
            ], 403);
        }

        return response()->view('contest-gate', [
            'contest' => $contest,
            'state' => $state,
            'contestClock' => ContestClockPayload::forContest($contest),
        ]);
    }
}
