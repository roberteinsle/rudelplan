<?php

beforeEach(function () {
    $this->trip = trip();
    $this->erika = organizer($this->trip);
    $this->path = "/reisen/{$this->trip->public_id}/einkauf";
    $this->actingAs($this->erika->user);
});

test('items are added, changed and deleted', function () {
    $meal = $this->trip->meals()->create(['date' => $this->trip->starts_on, 'slot' => 'abendessen', 'dish' => 'Chili']);
    $this->post($this->path, ['name' => 'Reis', 'quantity' => '1 kg', 'meal_id' => $meal->id])->assertRedirect($this->path);
    $item = $this->trip->items()->sole();
    $this->get($this->path)->assertSee('Reis')->assertSee('1 kg')->assertSee('Chili');

    $this->put("{$this->path}/{$item->public_id}", ['name' => 'Basmatireis', 'quantity' => '', 'meal_id' => '']);
    expect($item->refresh()->only('name', 'quantity', 'meal_id'))->toBe(['name' => 'Basmatireis', 'quantity' => null, 'meal_id' => null]);

    $this->delete("{$this->path}/{$item->public_id}");
    expect($this->trip->items()->count())->toBe(0);
});

test('a meal of another trip is refused', function () {
    $meal = trip()->meals()->create(['date' => '2027-01-01', 'slot' => 'abendessen', 'dish' => 'Chili']);

    $this->post($this->path, ['name' => 'Reis', 'meal_id' => $meal->id])->assertSessionHasErrors('meal_id');
});

test('ticking off is repeatable and can be undone', function () {
    $item = $this->trip->items()->create(['name' => 'Reis']);

    $this->put("{$this->path}/{$item->public_id}/erledigt", ['done' => 1]);
    $this->put("{$this->path}/{$item->public_id}/erledigt", ['done' => 1]);
    expect($item->refresh()->done_at)->not->toBeNull()->and($item->assigned_member_id)->toBe($this->erika->id);

    $this->put("{$this->path}/{$item->public_id}/erledigt", ['done' => 0]);
    expect($item->refresh()->done_at)->toBeNull();
});

test('only one person takes an item and only that person gives it back', function () {
    $item = $this->trip->items()->create(['name' => 'Reis']);
    $max = member($this->trip, 'Max');

    $this->put("{$this->path}/{$item->public_id}/zustaendig", ['assigned' => 1])->assertSessionMissing('error');
    $this->actingAs($max->user);
    $this->put("{$this->path}/{$item->public_id}/zustaendig", ['assigned' => 1])->assertSessionHas('error');
    $this->put("{$this->path}/{$item->public_id}/zustaendig", ['assigned' => 0]);
    expect($item->refresh()->assigned_member_id)->toBe($this->erika->id);

    $this->actingAs($this->erika->user)->put("{$this->path}/{$item->public_id}/zustaendig", ['assigned' => 0]);
    expect($item->refresh()->assigned_member_id)->toBeNull();
});

test('null bytes do not cause a database error', function () {
    $this->post($this->path, ['name' => "Re\0is"])->assertRedirect($this->path);

    expect($this->trip->items()->sole()->name)->toBe('Reis');
});
