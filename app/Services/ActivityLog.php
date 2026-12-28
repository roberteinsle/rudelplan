<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Member;
use App\Models\Trip;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Records who changed what in a trip. Types and their texts: lang/de/activity.php.
 * Diet details, tokens and codes must never be passed as subject.
 */
class ActivityLog
{
    /** Recorded, but too noisy for the start page */
    private const QUIET = ['item_done', 'item_open', 'item_assigned', 'item_unassigned', 'item_updated', 'item_deleted', 'member_updated', 'invite_renewed', 'invite_enabled', 'invite_disabled', 'access_released'];

    public function add(Trip $trip, ?Member $by, string $type, ?string $subject = null): void
    {
        $trip->activities()->create([
            'member_id' => $by?->id,
            'type' => $type,
            'subject' => $subject === null ? null : Str::limit($subject, 190),
        ]);
    }

    /**
     * @return Collection<int, Activity>
     */
    public function latest(Trip $trip, int $limit = 5): Collection
    {
        return $trip->activities()
            ->whereNotIn('type', self::QUIET)
            ->with('member')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->toBase();
    }
}
