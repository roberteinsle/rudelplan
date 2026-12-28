<?php

use App\Support\Money;

test('amounts are read the way people type them', function (string $input, ?int $cents) {
    expect(Money::parse($input))->toBe($cents);
})->with([
    ['12', 1200], ['12,5', 1250], ['12.50', 1250], ['12,50 €', 1250], ['€ 7', 700], ['0,05', 5],
    ['1.234', 123400], ['1.234,56', 123456], ['1,234.56', 123456], ['1 234,56', 123456], ['1.234.567', 123456700],
    ['', null], ['abc', null], ['-5', null], ['12,', null], ['1,2,3', null], ['12,505', 1250500], ['1e3', null], ['99999999999', null],
]);

test('amounts are shown the German way', function () {
    expect(Money::format(123456))->toBe("1.234,56\u{A0}€")->and(Money::input(123456))->toBe('1234,56');
});
