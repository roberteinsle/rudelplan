<?php

namespace App\Modules;

use App\Models\Member;
use App\Models\Trip;
use Illuminate\Contracts\View\View;

/**
 * An area of a trip, for example the meal plan. Register it in AppServiceProvider.
 */
interface TripModule
{
    public function label(): string;

    /** Name of an icon in resources/views/components/symbol.blade.php */
    public function icon(): string;

    /** Route that receives the trip, for example "meals.index" */
    public function route(): string;

    /** Card for the start page of the trip, null if there is nothing to show */
    public function startCard(Trip $trip, Member $me): ?View;

    /** Whether a person who leaves must stay on record because this module still needs them */
    public function keepsMember(Member $member): bool;

    /** Called when such a person leaves, to clean up everything that is not needed any more */
    public function memberRemoved(Member $member): void;
}
