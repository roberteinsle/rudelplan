<?php

namespace App\Services;

use App\Enums\MealSlot;
use App\Models\Meal;
use App\Models\Member;
use App\Models\Trip;
use App\Support\Names;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MealService
{
    public function __construct(private readonly ActivityLog $log) {}

    /**
     * All days of the trip with their meals. Days outside the trip only appear if something is planned there,
     * for example after the dates have changed.
     *
     * @return Collection<string, array<string, ?Meal>> date => slot => meal
     */
    public function plan(Trip $trip): Collection
    {
        $meals = $trip->meals()->with('cooks')->get()->keyBy(fn (Meal $meal) => $meal->date->toDateString().$meal->slot->value);

        $days = collect();
        for ($day = $trip->starts_on; $day->lessThanOrEqualTo($trip->ends_on); $day = $day->addDay()) {
            $days->push($day->toDateString());
        }

        return $days
            ->merge($meals->toBase()
                ->filter(fn (Meal $meal) => $meal->dish !== null || $meal->cooks->isNotEmpty())
                ->map(fn (Meal $meal) => $meal->date->toDateString()))
            ->unique()
            ->sort()
            ->mapWithKeys(fn (string $date) => [$date => collect(MealSlot::cases())
                ->mapWithKeys(fn (MealSlot $slot) => [$slot->value => $meals->get($date.$slot->value)])
                ->all()]);
    }

    public function find(Trip $trip, string $date, MealSlot $slot): ?Meal
    {
        return $trip->meals()->where('date', $date)->where('slot', $slot)->with('cooks')->first();
    }

    public function isPlannable(Trip $trip, string $date, MealSlot $slot): bool
    {
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $date);

        return $day !== null && $day->toDateString() === $date
            && ($day->betweenIncluded($trip->starts_on, $trip->ends_on) || $this->find($trip, $date, $slot) !== null);
    }

    /**
     * Signs up the person together with the adults of their couple or family. False if someone else was faster.
     */
    public function claim(Trip $trip, string $date, MealSlot $slot, Member $by): bool
    {
        return DB::transaction(function () use ($trip, $date, $slot, $by) {
            $meal = $this->lock($trip, $date, $slot);

            if ($meal->cooks()->exists()) {
                return false;
            }

            $meal->cooks()->sync($by->adultsOfGroup()->pluck('id'));
            $this->log->add($trip, $by, 'meal_cooks', $meal->title());

            return true;
        });
    }

    /**
     * @param  list<int>  $cookIds
     */
    public function update(Trip $trip, string $date, MealSlot $slot, ?string $dish, array $cookIds, Member $by): void
    {
        DB::transaction(function () use ($trip, $date, $slot, $dish, $cookIds, $by) {
            $meal = $this->lock($trip, $date, $slot);

            if ($meal->dish !== $dish) {
                $meal->update(['dish' => $dish]);
                $this->log->add($trip, $by, $dish === null ? 'meal_dish_removed' : 'meal_dish', $dish ?? $meal->title());
            }

            // Only people of this trip, whatever the form sends
            $changes = $meal->cooks()->sync($trip->activeMembers()->whereKey($cookIds)->pluck('id'));

            if (array_filter($changes) !== []) {
                $this->log->add($trip, $by, 'meal_cooks', $meal->title());
            }
        });
    }

    /**
     * What the cooks have to keep in mind: option or note => names.
     *
     * @return Collection<string, string>
     */
    public function dietSummary(Trip $trip): Collection
    {
        $summary = [];

        foreach ($trip->activeMembers as $member) {
            foreach ($member->dietOptions() as $option) {
                $summary[$option->label()][] = $member->name;
            }
        }

        return collect($summary)->map(fn (array $names) => Names::join($names));
    }

    private function lock(Trip $trip, string $date, MealSlot $slot): Meal
    {
        $meal = $trip->meals()->createOrFirst(['date' => $date, 'slot' => $slot]);

        return Meal::whereKey($meal->id)->lockForUpdate()->firstOrFail();
    }
}
