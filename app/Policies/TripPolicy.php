<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\Trip;

class TripPolicy
{
    public function manage(Member $me, Trip $trip): bool
    {
        return $me->is_organizer && $me->trip_id === $trip->id;
    }
}
