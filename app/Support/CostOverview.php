<?php

namespace App\Support;

/**
 * All amounts in cents, keyed by member id. A positive balance means the person gets money back.
 */
final readonly class CostOverview
{
    /**
     * @param  array<int, int>  $shares
     * @param  array<int, int>  $balances
     * @param  list<array{from: int, to: int, amount: int}>  $transfers
     */
    public function __construct(
        public int $total,
        public array $shares,
        public array $balances,
        public array $transfers,
    ) {}

    public function shareOf(int $memberId): int
    {
        return $this->shares[$memberId] ?? 0;
    }

    public function balanceOf(int $memberId): int
    {
        return $this->balances[$memberId] ?? 0;
    }
}
