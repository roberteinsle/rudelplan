<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Member;
use App\Models\Trip;

class TripPolicy
{
    public function manage(Member $me, Trip $trip): bool
    {
        return $me->is_organizer && $me->trip_id === $trip->id;
    }

    /** The admin area. Travellers use "manage" instead. */
    public function viewAny(mixed $user): bool
    {
        return $user instanceof Admin;
    }

    public function delete(mixed $user, Trip $trip): bool
    {
        return $user instanceof Admin;
    }
}
