<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Trip;
use App\Services\ExpenseService;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    /** Protects against typing errors and number overflows */
    private const MAX_CENTS = 100_000_00;

    public function __construct(private readonly ExpenseService $expenses) {}

    public function create(Trip $trip): View
    {
        return view('costs.create');
    }

    public function store(Request $request, Trip $trip): RedirectResponse
    {
        $this->expenses->add($trip, $this->validated($request, $trip), $this->me());

        return to_route('costs.index', $trip)->with('status', __('costs.added'));
    }

    public function show(Trip $trip, Expense $expense): View
    {
        return view('costs.show', [
            'expense' => $expense->load('payer'),
            'sharing' => $trip->members()->where('shares_costs', true)->get(),
        ]);
    }

    public function edit(Trip $trip, Expense $expense): View
    {
        $this->authorizeMember('update', $expense);

        return view('costs.edit', ['expense' => $expense]);
    }

    public function update(Request $request, Trip $trip, Expense $expense): RedirectResponse
    {
        $this->authorizeMember('update', $expense);
        $this->expenses->update($trip, $expense, $this->validated($request, $trip, $expense), $this->me());

        return to_route('costs.index', $trip)->with('status', __('costs.saved'));
    }

    public function destroy(Trip $trip, Expense $expense): RedirectResponse
    {
        $this->authorizeMember('update', $expense);
        $this->expenses->delete($trip, $expense, $this->me());

        return to_route('costs.index', $trip)->with('status', __('costs.deleted', ['title' => $expense->title]));
    }

    /**
     * @return array{title: string, amount_cents: int, spent_on: string, paid_by_member_id: int}
     */
    private function validated(Request $request, Trip $trip, ?Expense $expense = null): array
    {
        $payers = $trip->activeMembers->where('is_child', false)->pluck('id')->push($expense?->paid_by_member_id)->filter();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'string', 'max:20'],
            'spent_on' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'paid_by' => ['required', 'integer', Rule::in($payers->all())],
        ]);

        $cents = Money::parse($data['amount']);

        if ($cents === null || $cents < 1) {
            throw ValidationException::withMessages(['amount' => __('costs.amount_invalid')]);
        }
        if ($cents > self::MAX_CENTS) {
            throw ValidationException::withMessages(['amount' => __('costs.amount_too_large', ['max' => Money::format(self::MAX_CENTS)])]);
        }

        return [
            'title' => $data['title'],
            'amount_cents' => $cents,
            'spent_on' => $data['spent_on'],
            'paid_by_member_id' => (int) $data['paid_by'],
        ];
    }
}
