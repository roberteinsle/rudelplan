<?php

use App\Models\Member;

beforeEach(function () {
    $this->trip = trip();
    $this->erika = organizer($this->trip);
    $this->path = "/reisen/{$this->trip->public_id}/essen/".$this->trip->starts_on->toDateString().'/abendessen';
    $this->actingAs($this->erika->user);
});

test('one tap signs up the couple, but not the children', function () {
    $max = member($this->trip, 'Max');
    together($this->erika, $max, Member::factory()->child()->for($this->trip)->create());

    $this->get("/reisen/{$this->trip->public_id}/essen")->assertSee('Wir machen’s');
    $this->post($this->path)->assertSessionHas('status');

    expect($this->trip->meals()->sole()->cooks->pluck('name')->all())->toBe(['Erika', 'Max']);
});

test('someone alone signs up alone', function () {
    $this->get("/reisen/{$this->trip->public_id}/essen")->assertSee('Ich mach’s');
    $this->post($this->path);

    expect($this->trip->meals()->sole()->cooks->pluck('name')->all())->toBe(['Erika']);
});

test('a meal that is taken cannot be claimed again', function () {
    $this->post($this->path);
    $this->actingAs(member($this->trip, 'Max')->user)->post($this->path)->assertSessionHas('error');

    expect($this->trip->meals()->sole()->cooks->pluck('name')->all())->toBe(['Erika']);
});

test('the dish can be added later and is visible to everyone', function () {
    $this->post($this->path);
    $this->travelTo($this->trip->ends_on->addWeek());
    $this->put($this->path, ['dish' => 'Chili sin Carne', 'cooks' => [$this->erika->id]])->assertRedirect();

    $this->actingAs(member($this->trip, 'Max')->user)->get("/reisen/{$this->trip->public_id}/essen")->assertSee('Chili sin Carne');
});

test('only people of the trip can be cooks', function () {
    $this->put($this->path, ['dish' => 'Raclette', 'cooks' => [$this->erika->id, organizer(trip())->id]]);

    expect($this->trip->meals()->sole()->cooks->pluck('id')->all())->toBe([$this->erika->id]);
});

test('days outside the trip and unknown meals do not exist', function () {
    $base = "/reisen/{$this->trip->public_id}/essen/";
    $outside = $this->trip->ends_on->addDay()->toDateString();

    $this->get($base.$outside.'/abendessen')->assertNotFound();
    $this->post($base.$outside.'/abendessen')->assertNotFound();
    $this->get($base.$this->trip->starts_on->toDateString().'/brunch')->assertNotFound();
    $this->get($base.'2027-02-30/abendessen')->assertNotFound();
});

test('meals stay visible when the dates of the trip change', function () {
    $this->put($this->path, ['dish' => 'Raclette']);
    $this->trip->update(['starts_on' => $this->trip->starts_on->addDay()]);

    $this->get("/reisen/{$this->trip->public_id}/essen")->assertSee('Raclette');
    $this->get($this->path)->assertOk();
});

test('input is escaped', function () {
    $this->put($this->path, ['dish' => '<script>alert(1)</script>']);

    $this->get("/reisen/{$this->trip->public_id}/essen")->assertDontSee('<script>alert(1)', false);
});
