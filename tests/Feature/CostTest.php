<?php

use App\Models\Member;
use App\Services\CostCalculator;

beforeEach(function () {
    $this->trip = trip();
    $this->erika = organizer($this->trip);
    $this->max = member($this->trip, 'Max');
    $this->path = "/reisen/{$this->trip->public_id}/kosten";
    $this->expense = fn (array $data = []) => ['title' => 'Supermarkt', 'amount' => '90', 'spent_on' => '2027-01-01', 'paid_by' => $this->erika->id, ...$data];
    $this->actingAs($this->erika->user);
});

test('an expense is split between everyone who shares the costs', function () {
    member($this->trip, 'Kim');
    $child = Member::factory()->child()->for($this->trip)->create();

    $this->post("{$this->path}/ausgaben", ($this->expense)())->assertRedirect($this->path);
    $overview = app(CostCalculator::class)->forTrip($this->trip);

    expect($overview->total)->toBe(9000)
        ->and($overview->balanceOf($this->erika->id))->toBe(6000)
        ->and($overview->balanceOf($this->max->id))->toBe(-3000)
        ->and($overview->balanceOf($child->id))->toBe(0)
        ->and($overview->transfers)->toHaveCount(2);

    // Joins later, shares everything as well
    $child->update(['shares_costs' => true]);
    expect(app(CostCalculator::class)->forTrip($this->trip)->balanceOf($this->erika->id))->toBe(6750);
});

test('partners settle for themselves', function () {
    together($this->erika, $this->max);
    $this->post("{$this->path}/ausgaben", ($this->expense)());

    expect(app(CostCalculator::class)->forTrip($this->trip)->transfers)
        ->toBe([['from' => $this->max->id, 'to' => $this->erika->id, 'amount' => 4500]]);
});

test('everyone sees what they owe or get', function () {
    $this->post("{$this->path}/ausgaben", ($this->expense)());

    $this->get($this->path)->assertSee('Du bekommst')->assertSee("45,00\u{A0}€");
    $this->actingAs($this->max->user)->get($this->path)->assertSee('Du schuldest')->assertSee('Du zahlst an Erika');
});

test('a payment settles the debt once and can be undone', function () {
    $this->post("{$this->path}/ausgaben", ($this->expense)());
    $payment = ['from' => $this->max->id, 'to' => $this->erika->id, 'amount' => 4500];

    $this->actingAs($this->max->user)->post("{$this->path}/zahlungen", $payment)->assertSessionHas('status');
    $this->post("{$this->path}/zahlungen", $payment)->assertSessionHas('error');
    expect($this->trip->settlements()->count())->toBe(1);
    $this->get($this->path)->assertSee('Alles ausgeglichen');

    $this->delete("{$this->path}/zahlungen/".$this->trip->settlements()->sole()->public_id);
    expect(app(CostCalculator::class)->forTrip($this->trip)->balanceOf($this->max->id))->toBe(-4500);
});

test('others cannot record or undo a payment', function () {
    $this->post("{$this->path}/ausgaben", ($this->expense)());
    $payment = ['from' => $this->max->id, 'to' => $this->erika->id, 'amount' => 4500];
    $this->post("{$this->path}/zahlungen", $payment);
    $settlement = $this->trip->settlements()->sole();

    $this->actingAs(member($this->trip, 'Kim')->user);
    $this->post("{$this->path}/zahlungen", $payment)->assertForbidden();
    $this->delete("{$this->path}/zahlungen/{$settlement->public_id}")->assertForbidden();
});

test('only those involved change an expense', function () {
    $this->actingAs($this->max->user)->post("{$this->path}/ausgaben", ($this->expense)(['paid_by' => $this->max->id]));
    $expense = $this->trip->expenses()->sole();
    $path = "{$this->path}/ausgaben/{$expense->public_id}";

    $this->actingAs(member($this->trip, 'Kim')->user);
    $this->get($path)->assertOk();
    $this->get("$path/bearbeiten")->assertForbidden();
    $this->put($path, ($this->expense)())->assertForbidden();
    $this->delete($path)->assertForbidden();

    $this->actingAs($this->max->user)->put($path, ($this->expense)(['amount' => '12,50', 'paid_by' => $this->max->id]))->assertRedirect($this->path);
    expect($expense->refresh()->amount_cents)->toBe(1250);
    $this->actingAs($this->erika->user)->delete($path);
    expect($this->trip->expenses()->count())->toBe(0);
});

test('invalid expenses are refused', function (array $data, string $field) {
    $this->post("{$this->path}/ausgaben", ($this->expense)($data))->assertSessionHasErrors($field);
    expect($this->trip->expenses()->count())->toBe(0);
})->with([
    [['amount' => 'viel'], 'amount'],
    [['amount' => '0'], 'amount'],
    [['amount' => '-5'], 'amount'],
    [['amount' => '99999999999999'], 'amount'],
    [['amount' => '100000,01'], 'amount'],
    [['title' => ''], 'title'],
    [['spent_on' => '31.12.2026'], 'spent_on'],
    [['paid_by' => 0], 'paid_by'],
]);

test('someone from another trip or a child cannot be the payer', function () {
    $child = Member::factory()->child()->for($this->trip)->create();

    foreach ([organizer(trip()), $child] as $payer) {
        $this->post("{$this->path}/ausgaben", ($this->expense)(['paid_by' => $payer->id]))->assertSessionHasErrors('paid_by');
    }
});
