<?php

namespace App\Policies;

use App\Models\Member;

/**
 * Rights inside a trip depend on the member, not on the user. Whether someone belongs
 * to the trip at all is checked by the EnsureTripMember middleware.
 */
class MemberPolicy
{
    /** Name, diet and couple or family: the person, the organizer, and the own group for children and people without access */
    public function update(Member $me, Member $member): bool
    {
        if ($me->trip_id !== $member->trip_id) {
            return false;
        }

        if ($me->is_organizer || $me->id === $member->id) {
            return true;
        }

        return $member->removed_at === null
            && $me->party_id !== null && $me->party_id === $member->party_id
            && $member->user_id === null;
    }

    /** Diet details of former members are deleted and cannot be entered again */
    public function updateDiet(Member $me, Member $member): bool
    {
        return $member->removed_at === null && $this->update($me, $member);
    }

    public function remove(Member $me, Member $member): bool
    {
        return $member->removed_at === null
            && ! $member->is_organizer
            && $me->id !== $member->id
            && $this->update($me, $member);
    }

    /** Only for people who cannot sign in with an e-mail address */
    public function releaseAccess(Member $me, Member $member): bool
    {
        return $me->is_organizer
            && $me->trip_id === $member->trip_id
            && $me->id !== $member->id
            && $member->user !== null
            && $member->user->email === null;
    }
}
