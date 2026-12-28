<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Trip;
use Illuminate\Support\Facades\Gate;

abstract class Controller
{
    /** The member of the current trip, set by EnsureTripMember */
    protected function me(): Member
    {
        $me = request()->attributes->get('me');
        abort_unless($me instanceof Member, 404);

        return $me;
    }

    /** Rights inside a trip are checked for the member instead of the user */
    protected function authorizeMember(string $ability, mixed $subject): void
    {
        Gate::forUser($this->me())->authorize($ability, $subject);
    }

    protected function authorizeManage(Trip $trip): void
    {
        $this->authorizeMember('manage', $trip);
    }
}
