<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\Trip;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function __construct(
        private readonly ActivityLog $log,
        private readonly CostCalculator $calculator,
    ) {}

    /**
     * @param  array{title: string, amount_cents: int, spent_on: string, paid_by_member_id: int}  $data
     */
    public function add(Trip $trip, array $data, Member $by): Expense
    {
        return DB::transaction(function () use ($trip, $data, $by) {
            $expense = $trip->expenses()->make($data);
            $expense->forceFill(['created_by_member_id' => $by->id])->save();
            $this->log->add($trip, $by, 'expense_added', $this->describe($expense));

            return $expense;
        });
    }

    /**
     * @param  array{title: string, amount_cents: int, spent_on: string, paid_by_member_id: int}  $data
     */
    public function update(Trip $trip, Expense $expense, array $data, Member $by): void
    {
        DB::transaction(function () use ($trip, $expense, $data, $by) {
            $expense->update($data);
            $this->log->add($trip, $by, 'expense_updated', $this->describe($expense));
        });
    }

    public function delete(Trip $trip, Expense $expense, Member $by): void
    {
        DB::transaction(function () use ($trip, $expense, $by) {
            $expense->delete();
            $this->log->add($trip, $by, 'expense_deleted', $this->describe($expense));
        });
    }

    /**
     * Records a suggested payment as done. False if the suggestion is out of date, for example after a double tap.
     */
    public function settle(Trip $trip, int $from, int $to, int $amount, Member $by): bool
    {
        return DB::transaction(function () use ($trip, $from, $to, $amount, $by) {
            Trip::whereKey($trip->id)->lockForUpdate()->first();

            if (! in_array(['from' => $from, 'to' => $to, 'amount' => $amount], $this->calculator->forTrip($trip)->transfers, true)) {
                return false;
            }

            $trip->settlements()->create(['from_member_id' => $from, 'to_member_id' => $to, 'amount_cents' => $amount]);
            $this->log->add($trip, $by, 'settled', Money::format($amount));

            return true;
        });
    }

    public function undoSettlement(Trip $trip, Settlement $settlement, Member $by): void
    {
        DB::transaction(function () use ($trip, $settlement, $by) {
            $settlement->delete();
            $this->log->add($trip, $by, 'settlement_undone', Money::format($settlement->amount_cents));
        });
    }

    private function describe(Expense $expense): string
    {
        return $expense->title.', '.Money::format($expense->amount_cents);
    }
}
