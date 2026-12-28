<?php

namespace App\Modules;

use App\Models\Meal;
use App\Models\Member;
use App\Models\Trip;
use App\Services\MealService;
use App\Support\LocalDate;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class MealsModule implements TripModule
{
    public function __construct(private readonly MealService $meals) {}

    public function label(): string
    {
        return __('meals.nav');
    }

    public function icon(): string
    {
        return 'utensils';
    }

    public function route(): string
    {
        return 'meals.index';
    }

    public function startCard(Trip $trip, Member $me): ?View
    {
        $plan = $this->meals->plan($trip);
        // Today during the trip, before it the first day
        $date = $plan->keys()->first(fn (string $day) => $day >= LocalDate::today());

        if ($date === null) {
            return null;
        }

        return view('meals.start-card', [
            'date' => $date,
            'meals' => $plan[$date],
            'open' => $plan->filter(fn (array $slots, string $day) => $day >= LocalDate::today())
                ->flatMap(fn (array $slots) => array_values($slots))
                ->filter(fn (?Meal $meal) => $meal === null || $meal->cooks->isEmpty())
                ->count(),
        ]);
    }

    public function keepsMember(Member $member): bool
    {
        return false;
    }

    public function memberRemoved(Member $member): void
    {
        DB::table('meal_member')->where('member_id', $member->id)->delete();
    }
}
