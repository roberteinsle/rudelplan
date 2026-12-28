<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Models\ShoppingItem;
use App\Models\Trip;
use App\Services\ShoppingService;
use App\Support\LocalDate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class ShoppingController extends Controller
{
    public function __construct(private readonly ShoppingService $shopping) {}

    public function index(Trip $trip): View
    {
        $items = $trip->items()->with(['meal', 'assignee'])->orderBy('id')->get()->toBase();

        // Meals in the order of the trip, everything else at the end; done items last
        $groups = $items
            ->groupBy(fn (ShoppingItem $item) => $item->meal_id ?? 0)
            ->map(fn (Collection $group) => $group->sortBy(fn (ShoppingItem $item) => $item->done_at !== null)->values())
            ->sortBy(fn (Collection $group) => $group[0]->meal === null
                ? '9'
                : $group[0]->meal->date->toDateString().($group[0]->meal->slot->value === 'fruehstueck' ? '0' : '1'));

        return view('shopping.index', ['groups' => $groups, 'meals' => $this->meals($trip)]);
    }

    public function store(Request $request, Trip $trip): RedirectResponse
    {
        $item = $this->shopping->add($trip, $this->validated($request, $trip), $this->me());

        // Several items usually belong to the same meal
        return to_route('shopping.index', $trip)->with(['status' => __('shopping.added', ['name' => $item->name]), 'last_meal' => $item->meal_id, 'focus_add' => true]);
    }

    public function edit(Trip $trip, ShoppingItem $item): View
    {
        return view('shopping.edit', ['item' => $item, 'meals' => $this->meals($trip, $item->meal_id)]);
    }

    public function update(Request $request, Trip $trip, ShoppingItem $item): RedirectResponse
    {
        $this->shopping->update($trip, $item, $this->validated($request, $trip), $this->me());

        return to_route('shopping.index', $trip)->with('status', __('shopping.saved'));
    }

    public function destroy(Trip $trip, ShoppingItem $item): RedirectResponse
    {
        $this->shopping->delete($trip, $item, $this->me());

        return to_route('shopping.index', $trip)->with('status', __('shopping.deleted', ['name' => $item->name]));
    }

    public function done(Request $request, Trip $trip, ShoppingItem $item): RedirectResponse
    {
        $this->shopping->setDone($trip, $item, (bool) $request->validate(['done' => ['required', 'boolean']])['done'], $this->me());

        return to_route('shopping.index', $trip);
    }

    public function assign(Request $request, Trip $trip, ShoppingItem $item): RedirectResponse
    {
        $assigned = (bool) $request->validate(['assigned' => ['required', 'boolean']])['assigned'];
        $changed = $this->shopping->setAssigned($trip, $item, $assigned, $this->me());

        return to_route('shopping.index', $trip)->with($changed ? [] : ['error' => __('shopping.already_assigned')]);
    }

    /**
     * Meals with a dish, from today on.
     *
     * @return Collection<int, Meal>
     */
    private function meals(Trip $trip, ?int $alsoId = null): Collection
    {
        return $trip->meals()->whereNotNull('dish')
            ->where(fn ($query) => $query->where('date', '>=', LocalDate::today())->when($alsoId, fn ($query) => $query->orWhere('id', $alsoId)))
            ->get()->toBase()
            ->sortBy(fn (Meal $meal) => $meal->date->toDateString().($meal->slot->value === 'fruehstueck' ? '0' : '1'));
    }

    /**
     * @return array{name: string, quantity: ?string, meal_id: ?int}
     */
    private function validated(Request $request, Trip $trip): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'quantity' => ['nullable', 'string', 'max:40'],
            'meal_id' => ['nullable', 'integer', 'max:'.PHP_INT_MAX, Rule::exists('meals', 'id')->where('trip_id', $trip->id)],
        ]);

        return [
            'name' => $data['name'],
            'quantity' => $data['quantity'] ?? null,
            'meal_id' => isset($data['meal_id']) ? (int) $data['meal_id'] : null,
        ];
    }
}
