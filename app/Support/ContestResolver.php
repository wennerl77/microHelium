<?php

namespace App\Support;

use App\Models\Contest;
use Helium\User;
use Illuminate\Support\Collection;

/**
 * Resolves the list of competition contests visible to the current viewer and
 * selects the requested one (falling back to the first active visible contest).
 */
class ContestResolver
{
    /**
     * @return Collection<int, Contest>
     */
    public static function availableFor(?User $user, bool $activeOnly = false): Collection
    {
        if ($user?->contest_id) {
            return Contest::query()
                ->competition()
                ->when($activeOnly, fn ($q) => $q->where('is_active', true))
                ->whereKey($user->contest_id)
                ->get();
        }

        return Contest::query()
            ->competition()
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->visibleTo($user)
            ->orderByDesc('is_active')
            ->orderByDesc('start_time')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array{contests: Collection<int, Contest>, contest: ?Contest}
     */
    public static function resolve(?User $user, ?int $requestedContestId = null, bool $activeOnly = false): array
    {
        $contests = self::availableFor($user, $activeOnly);

        $contest = null;
        if ($requestedContestId !== null && $requestedContestId > 0) {
            $contest = $contests->firstWhere('id', $requestedContestId);
        }

        $contest ??= $contests->firstWhere('is_active', true) ?? $contests->first();

        return [
            'contests' => $contests,
            'contest' => $contest,
        ];
    }
}
