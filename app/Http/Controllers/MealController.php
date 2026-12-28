<?php

namespace App\Http\Controllers;

use App\Enums\MealSlot;
use App\Models\Trip;
use App\Services\MealService;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MealController extends Controller
{
    public function __construct(private readonly MealService $meals) {}

    public function index(Trip $trip): View
    {
        return view('meals.index', [
            'plan' => $this->meals->plan($trip),
            'today' => LocalDate::today(),
            'diets' => $this->meals->dietSummary($trip),
            'notes' => $trip->activeMembers->filter(fn ($member) => $member->diet_note !== null),
        ]);
    }

    public function edit(Trip $trip, string $date, MealSlot $slot): View
    {
        abort_unless($this->meals->isPlannable($trip, $date, $slot), 404);

        return view('meals.edit', [
            'date' => CarbonImmutable::parse($date),
            'slot' => $slot,
            'meal' => $this->meals->find($trip, $date, $slot),
            'diets' => $this->meals->dietSummary($trip),
            'notes' => $trip->activeMembers->filter(fn ($member) => $member->diet_note !== null),
        ]);
    }

    public function update(Request $request, Trip $trip, string $date, MealSlot $slot): RedirectResponse
    {
        abort_unless($this->meals->isPlannable($trip, $date, $slot), 404);
        $data = $request->validate([
            'dish' => ['nullable', 'string', 'max:120'],
            'cooks' => ['array', 'max:60'],
            'cooks.*' => ['integer', 'max:'.PHP_INT_MAX],
        ]);

        $this->meals->update($trip, $date, $slot, $data['dish'] ?? null, array_map(intval(...), array_values($data['cooks'] ?? [])), $this->me());

        return $this->toDay($trip, $date)->with('status', __('meals.saved'));
    }

    public function claim(Trip $trip, string $date, MealSlot $slot): RedirectResponse
    {
        abort_unless($this->meals->isPlannable($trip, $date, $slot), 404);
        $claimed = $this->meals->claim($trip, $date, $slot, $this->me());

        return $this->toDay($trip, $date)->with($claimed ? 'status' : 'error', __($claimed ? 'meals.claimed' : 'meals.already_claimed'));
    }

    private function toDay(Trip $trip, string $date): RedirectResponse
    {
        return to_route('meals.index', $trip)->withFragment('tag-'.$date);
    }
}
