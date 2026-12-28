<?php

namespace App\Services;

use App\Models\Trip;
use App\Support\CostOverview;

/**
 * Solidarity principle: everything is split evenly between all people who share the costs,
 * and everybody settles for themselves. Other rules only need a change here.
 */
class CostCalculator
{
    public function forTrip(Trip $trip): CostOverview
    {
        $paid = [];
        foreach ($trip->expenses()->get(['id', 'paid_by_member_id', 'amount_cents']) as $expense) {
            $paid[$expense->paid_by_member_id] = ($paid[$expense->paid_by_member_id] ?? 0) + $expense->amount_cents;
        }

        $settled = $trip->settlements()->get()
            ->map(fn ($settlement) => ['from' => $settlement->from_member_id, 'to' => $settlement->to_member_id, 'amount' => $settlement->amount_cents])
            ->all();

        return $this->calculate(
            $trip->members()->where('shares_costs', true)->pluck('id')->all(),
            $paid,
            $settled,
        );
    }

    /**
     * @param  array<int>  $sharing  members who share the costs
     * @param  array<int, int>  $paid  member => cents
     * @param  array<array{from: int, to: int, amount: int}>  $settled
     */
    public function calculate(array $sharing, array $paid, array $settled = []): CostOverview
    {
        $total = array_sum($paid);
        $shares = $this->split($total, $sharing);
        $balances = [];

        foreach ($shares as $member => $share) {
            $balances[$member] = -$share;
        }
        foreach ($paid as $member => $amount) {
            $balances[$member] = ($balances[$member] ?? 0) + $amount;
        }
        foreach ($settled as $payment) {
            $balances[$payment['from']] = ($balances[$payment['from']] ?? 0) + $payment['amount'];
            $balances[$payment['to']] = ($balances[$payment['to']] ?? 0) - $payment['amount'];
        }

        return new CostOverview($total, $shares, $balances, $this->transfers($balances));
    }

    /**
     * Even split; cents that cannot be divided go to the first members, one each.
     *
     * @param  array<int>  $members
     * @return array<int, int>
     */
    private function split(int $total, array $members): array
    {
        if ($members === []) {
            return [];
        }

        sort($members);
        $base = intdiv($total, count($members));
        $rest = $total % count($members);
        $shares = [];

        foreach ($members as $index => $member) {
            $shares[$member] = $base + ($index < $rest ? 1 : 0);
        }

        return $shares;
    }

    /**
     * The largest debt pays the largest credit first, which keeps the number of transfers small.
     *
     * @param  array<int, int>  $balances
     * @return list<array{from: int, to: int, amount: int}>
     */
    private function transfers(array $balances): array
    {
        $transfers = [];

        while (true) {
            // Ties are broken by id so that the result is always the same
            ksort($balances);
            asort($balances);
            $from = array_key_first($balances);
            $to = array_key_last($balances);

            if ($from === null || $balances[$from] >= 0 || $balances[$to] <= 0) {
                return $transfers;
            }

            $amount = min(-$balances[$from], $balances[$to]);
            $transfers[] = ['from' => $from, 'to' => $to, 'amount' => $amount];
            $balances[$from] += $amount;
            $balances[$to] -= $amount;
        }
    }
}
