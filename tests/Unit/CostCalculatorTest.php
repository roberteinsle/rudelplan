<?php

use App\Services\CostCalculator;

test('no cent gets lost', function (int $total, int $people) {
    $overview = (new CostCalculator)->calculate(range(1, $people), [1 => $total]);

    expect(array_sum($overview->shares))->toBe($total)
        ->and(array_sum($overview->balances))->toBe(0)
        ->and(max($overview->shares) - min($overview->shares))->toBeLessThanOrEqual(1);
})->with([[10000, 3], [1, 7], [99999, 8], [132000, 8]]);

test('the suggested payments settle everything with few transfers', function () {
    $calculator = new CostCalculator;
    $paid = [1 => 96000, 2 => 18460, 3 => 6000, 4 => 1335];
    $overview = $calculator->calculate([1, 2, 3, 4, 5, 6], $paid);

    expect(count($overview->transfers))->toBeLessThanOrEqual(5);

    $after = $calculator->calculate([1, 2, 3, 4, 5, 6], $paid, $overview->transfers);
    expect(array_filter($after->balances))->toBe([])->and($after->transfers)->toBe([]);
});

test('without expenses nobody owes anything', function () {
    $overview = (new CostCalculator)->calculate([1, 2], []);

    expect($overview->total)->toBe(0)->and($overview->transfers)->toBe([]);
});
