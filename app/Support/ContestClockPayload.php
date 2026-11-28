<?php

namespace App\Support;

use App\Models\Contest;
use App\Services\ContestClock;
use Helium\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Monta o payload do relógio de competição e resolve a lista ordenada de
 * competições visíveis para o usuário atual.
 */
class ContestClockPayload
{
    private const RECENTLY_ENDED_WINDOW_MINUTES = 30;

    /**
     * Serializa um contest no formato esperado por /api/contest/current e /api/contest/clocks.
     *
     * @return array<string, mixed>
     */
    public static function forContest(Contest $contest, ?Carbon $now = null, ?ContestClock $clock = null): array
    {
        $now ??= now();
        $clock ??= app(ContestClock::class);
        $endTime = $clock->endTimeFor($contest, null);

        return [
            'id' => $contest->id,
            'name' => $contest->name,
            'start_time' => $contest->start_time?->toIso8601String(),
            'duration' => $contest->duration,
            'end_time' => $endTime?->toIso8601String(),
            'server_time' => $now->toIso8601String(),
            'freeze_time' => $contest->getRawOriginal('freeze_time') ?? (int) config('scoreboard.default_freeze_minutes', 60),
            'is_running' => $clock->isRunningFor($contest, null),
            'is_frozen' => $clock->isFrozenForAnyone($contest),
            'is_ended' => $endTime !== null && $now->gt($endTime),
            'is_unfrozen' => $contest->isUnfrozen(),
            'unfrozen_at' => $contest->unfrozen_at?->toIso8601String(),
            'is_finalized' => $contest->isFinalized(),
            'finalized_at' => $contest->finalized_at?->toIso8601String(),
        ];
    }

    /**
     * Retorna os contests de competição ativos visíveis para o usuário,
     * excluindo finalizados e encerrados há mais de 30 minutos, na ordem:
     * 1) em andamento (menor end_time primeiro),
     * 2) próximos (menor start_time primeiro),
     * 3) encerrados recentes (mais recente primeiro).
     *
     * @return Collection<int, Contest>
     */
    public static function orderedActiveFor(?User $user, ?Carbon $now = null, ?ContestClock $clock = null): Collection
    {
        $now ??= now();
        $clock ??= app(ContestClock::class);

        $query = Contest::query()
            ->competition()
            ->where('is_active', true)
            ->whereNull('finalized_at');

        // Isolamento por perfil (#254): conta de time vê exclusivamente o
        // próprio contest_id e nunca passa por visibleTo().
        if ($user?->isParticipant()) {
            if (! $user->contest_id) {
                return collect();
            }
            $query->where('id', $user->contest_id);
        } elseif ($user === null) {
            $query->where('is_public', true);
        } else {
            $query->visibleTo($user);
        }

        $contests = $query->get();
        if ($contests->isEmpty()) {
            return $contests;
        }

        $clock->preload($contests);
        $cutoff = $now->copy()->subMinutes(self::RECENTLY_ENDED_WINDOW_MINUTES);

        return $contests
            ->filter(function (Contest $contest) use ($cutoff, $clock): bool {
                $end = $clock->endTimeFor($contest, null);

                return $end === null || $end->gte($cutoff);
            })
            ->sort(function (Contest $a, Contest $b) use ($now, $clock): int {
                return self::sortTuple($a, $now, $clock) <=> self::sortTuple($b, $now, $clock);
            })
            ->values();
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function sortTuple(Contest $contest, Carbon $now, ContestClock $clock): array
    {
        $start = $contest->start_time;
        $end = $clock->endTimeFor($contest, null);

        // 1) Em andamento: menor end_time primeiro
        if ($start !== null && $end !== null && $now->gte($start) && $now->lte($end)) {
            return [0, $end->getTimestamp(), $contest->id];
        }

        // 2) Próximos: menor start_time primeiro
        if ($start !== null && $now->lt($start)) {
            return [1, $start->getTimestamp(), $contest->id];
        }

        // 3) Encerrados recentes (ou sem horário): mais recente primeiro
        if ($end !== null) {
            return [2, -$end->getTimestamp(), $contest->id];
        }

        return [3, PHP_INT_MAX, $contest->id];
    }
}
