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

    /** Shown on the start page of a trip, and at most if many are new */
    private const USUAL = 5;

    private const MAX = 20;

    public function add(Trip $trip, ?Member $by, string $type, ?string $subject = null): void
    {
        $trip->activities()->create([
            'member_id' => $by?->id,
            'type' => $type,
            'subject' => $subject === null ? null : Str::limit($subject, 190),
        ]);
    }

    /**
     * The last few, and further back as long as this person has not seen them.
     *
     * @return Collection<int, Activity>
     */
    public function latest(Trip $trip, Member $for): Collection
    {
        return $trip->activities()
            ->whereNotIn('type', self::QUIET)
            ->with('member')
            ->latest('id')
            ->limit(self::MAX)
            ->get()
            ->toBase()
            ->filter(fn (Activity $activity, int $index) => $index < self::USUAL || $this->isNewTo($for, $activity))
            ->values();
    }

    /**
     * Remembers that this person has seen the activities.
     *
     * @param  Collection<int, Activity>  $activities
     * @return list<int> the ids that were new to them
     */
    public function markSeen(Collection $activities, Member $by): array
    {
        $new = $activities->filter(fn (Activity $activity) => $this->isNewTo($by, $activity))->pluck('id')->values()->all();
        $newest = $activities->max('id');

        if ($newest !== null && $newest > (int) $by->news_seen_id) {
            Member::whereKey($by->id)->toBase()->update(['news_seen_id' => $newest]);
        }

        return $new;
    }

    /** What someone did themselves is no news to them */
    private function isNewTo(Member $member, Activity $activity): bool
    {
        return $member->news_seen_id !== null && $activity->id > $member->news_seen_id && $activity->member_id !== $member->id;
    }
}
