<?php

namespace App\Modules;

use App\Models\Expense;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\Trip;
use App\Services\CostCalculator;
use Illuminate\Contracts\View\View;

class CostsModule implements TripModule
{
    public function __construct(private readonly CostCalculator $calculator) {}

    public function label(): string
    {
        return __('costs.nav');
    }

    public function icon(): string
    {
        return 'wallet';
    }

    public function route(): string
    {
        return 'costs.index';
    }

    public function startCard(Trip $trip, Member $me): ?View
    {
        $overview = $this->calculator->forTrip($trip);

        return $overview->total === 0 ? null : view('costs.start-card', ['balance' => $overview->balanceOf($me->id)]);
    }

    public function keepsMember(Member $member): bool
    {
        return Expense::where('paid_by_member_id', $member->id)->exists()
            || Settlement::where('from_member_id', $member->id)->orWhere('to_member_id', $member->id)->exists();
    }

    public function memberRemoved(Member $member): void {}
}
