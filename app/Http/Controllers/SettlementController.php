<?php

namespace App\Http\Controllers;

use App\Models\Settlement;
use App\Models\Trip;
use App\Policies\SettlementPolicy;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettlementController extends Controller
{
    public function __construct(private readonly ExpenseService $expenses) {}

    public function store(Request $request, Trip $trip): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'integer', 'max:'.PHP_INT_MAX],
            'to' => ['required', 'integer', 'max:'.PHP_INT_MAX],
            'amount' => ['required', 'integer', 'min:1', 'max:2000000000'],
        ]);
        [$from, $to, $amount] = [(int) $data['from'], (int) $data['to'], (int) $data['amount']];

        abort_unless(SettlementPolicy::involves($this->me(), $from, $to), 403);
        $settled = $this->expenses->settle($trip, $from, $to, $amount, $this->me());

        return to_route('costs.index', $trip)->with($settled ? 'status' : 'error', __($settled ? 'costs.settled' : 'costs.settle_outdated'));
    }

    public function destroy(Trip $trip, Settlement $settlement): RedirectResponse
    {
        $this->authorizeMember('delete', $settlement);
        $this->expenses->undoSettlement($trip, $settlement, $this->me());

        return to_route('costs.index', $trip)->with('status', __('costs.settlement_undone'));
    }
}
