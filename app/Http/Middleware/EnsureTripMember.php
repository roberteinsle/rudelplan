<?php

namespace App\Http\Middleware;

use App\Models\Trip;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only active members into a trip. Everyone else gets the same answer as for a trip that does not exist.
 */
class EnsureTripMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $trip = $request->route('trip');
        abort_unless($trip instanceof Trip, 404);

        $me = $trip->activeMembers->firstWhere('user_id', $request->user()?->id);
        abort_if($me === null || $request->user() === null, 404);

        $request->attributes->set('me', $me);
        View::share(['trip' => $trip, 'me' => $me]);

        return $next($request);
    }
}
