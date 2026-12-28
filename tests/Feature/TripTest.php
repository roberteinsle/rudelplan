<?php

use App\Models\Activity;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;

test('whoever creates a trip manages it', function () {
    $user = User::factory()->create(['name' => 'Erika']);

    $this->actingAs($user)->post('/reisen', ['name' => 'Dänemark', 'location' => '', 'starts_on' => '2027-02-12', 'ends_on' => '2027-02-16'])
        ->assertRedirect('/reisen/'.Trip::sole()->id.'/gruppe');

    expect(organizer(Trip::sole())->user_id)->toBe($user->id);
});

test('a single evening needs only one date', function () {
    $this->actingAs(User::factory()->create())->post('/reisen', ['name' => 'Spieleabend', 'starts_on' => '2027-02-12', 'ends_on' => '']);

    expect(Trip::sole()->ends_on->toDateString())->toBe('2027-02-12');
});

test('impossible dates are refused', function (array $dates, string $field) {
    $this->actingAs(User::factory()->create())->post('/reisen', ['name' => 'Dänemark', ...$dates])->assertSessionHasErrors($field);
    expect(Trip::count())->toBe(0);
})->with([
    [['starts_on' => '2027-02-12', 'ends_on' => '2027-02-11'], 'ends_on'],
    [['starts_on' => '2027-02-12', 'ends_on' => '2028-02-11'], 'ends_on'],
    [['starts_on' => '2027-02-30'], 'starts_on'],
    [['starts_on' => 'morgen'], 'starts_on'],
    [['starts_on' => ''], 'starts_on'],
]);

test('people outside the trip and guests see nothing of it', function () {
    $trip = trip();
    $max = member($trip, 'Max');
    $item = $trip->items()->create(['name' => 'Kaffee']);
    $expense = $trip->expenses()->create(['title' => 'Pizza', 'amount_cents' => 100, 'spent_on' => '2027-01-01', 'paid_by_member_id' => $max->id]);
    $base = "/reisen/{$trip->id}";
    $pages = ['', '/mehr', '/bearbeiten', '/gruppe', "/personen/{$max->id}", "/personen/{$max->id}/ernaehrung", '/essen', '/essen/'.$trip->starts_on->toDateString().'/abendessen', '/einkauf', "/einkauf/{$item->id}", '/kosten', '/kosten/ausgaben/neu', "/kosten/ausgaben/{$expense->id}", '/einstieg'];

    foreach ($pages as $page) {
        $this->get($base.$page)->assertRedirect('/anmelden');
    }

    // Someone who organizes another trip
    $this->actingAs(organizer(trip())->user);
    foreach ($pages as $page) {
        $this->get($base.$page)->assertNotFound();
    }
    $this->post($base.'/einkauf', ['name' => 'Tee'])->assertNotFound();
    $this->put($base, ['name' => 'X'])->assertNotFound();
    $this->delete($base)->assertNotFound();
    expect($trip->items()->count())->toBe(1);
});

test('entries of another trip cannot be reached through the own one', function () {
    $own = trip();
    $other = trip();
    $max = member($other, 'Max');
    $item = $other->items()->create(['name' => 'Kaffee']);
    $expense = $other->expenses()->create(['title' => 'Pizza', 'amount_cents' => 100, 'spent_on' => '2027-01-01', 'paid_by_member_id' => $max->id]);
    $settlement = $other->settlements()->create(['from_member_id' => $max->id, 'to_member_id' => organizer($other)->id, 'amount_cents' => 100]);
    $this->actingAs(organizer($own)->user);
    $base = "/reisen/{$own->id}";

    $this->get("$base/personen/{$max->id}")->assertNotFound();
    $this->put("$base/personen/{$max->id}/ernaehrung", [])->assertNotFound();
    $this->delete("$base/personen/{$max->id}")->assertNotFound();
    $this->put("$base/einkauf/{$item->id}/erledigt", ['done' => 1])->assertNotFound();
    $this->delete("$base/einkauf/{$item->id}")->assertNotFound();
    $this->get("$base/kosten/ausgaben/{$expense->id}")->assertNotFound();
    $this->delete("$base/kosten/ausgaben/{$expense->id}")->assertNotFound();
    $this->delete("$base/kosten/zahlungen/{$settlement->id}")->assertNotFound();
});

test('all pages of a trip open', function () {
    $this->seed();
    $trip = Trip::sole();
    $lena = $trip->members()->where('name', 'Lena')->sole();
    $expense = $trip->expenses()->firstOrFail();
    $this->actingAs(organizer($trip)->user);

    foreach (['', '/mehr', '/bearbeiten', '/gruppe', "/personen/{$lena->id}", "/personen/{$lena->id}/ernaehrung", '/essen', '/essen/'.$trip->starts_on->toDateString().'/abendessen', '/einkauf', '/einkauf/'.$trip->items()->firstOrFail()->id, '/kosten', '/kosten/ausgaben/neu', "/kosten/ausgaben/{$expense->id}", "/kosten/ausgaben/{$expense->id}/bearbeiten"] as $page) {
        $response = $this->get("/reisen/{$trip->id}$page");
        expect($response->status())->toBe(200, $page);
        $response
            // Missing translations show up as their key
            ->assertDontSeeText(['app.', 'trips.', 'members.', 'meals.', 'shopping.', 'costs.', 'diet.', 'activity.', 'invite.']);
    }
    $this->get('/reisen')->assertOk()->assertSee('Dänemark');
    $this->get('/konto')->assertOk();
});

test('huge ids lead to a normal 404', function () {
    $this->actingAs(User::factory()->create())->get('/reisen/99999999999999999999999')->assertNotFound();
});

test('only the organizer edits and deletes the trip', function () {
    $trip = trip();
    $guest = User::factory()->guest()->create();
    Member::factory()->for($trip)->for($guest)->create();
    $data = ['name' => 'Neu', 'starts_on' => '2027-02-12', 'ends_on' => '2027-02-13'];

    $this->actingAs(member($trip, 'Max')->user);
    $this->get("/reisen/{$trip->id}/bearbeiten")->assertForbidden();
    $this->put("/reisen/{$trip->id}", $data)->assertForbidden();
    $this->delete("/reisen/{$trip->id}")->assertForbidden();

    $this->actingAs(organizer($trip)->user);
    $this->put("/reisen/{$trip->id}", $data)->assertRedirect();
    expect($trip->refresh()->name)->toBe('Neu');
    $this->delete("/reisen/{$trip->id}")->assertRedirect('/reisen');
    expect(Trip::count())->toBe(0)->and(Member::count())->toBe(0)->and(User::find($guest->id))->toBeNull();
});

test('changes are recorded, but never what someone does not eat', function () {
    $trip = trip();
    $erika = organizer($trip);
    $this->actingAs($erika->user);

    $this->post("/reisen/{$trip->id}/einkauf", ['name' => 'Kaffee']);
    $this->put("/reisen/{$trip->id}/personen/{$erika->id}/ernaehrung", ['diet' => ['gluten'], 'diet_note' => 'Nussallergie']);

    expect(Activity::pluck('type')->all())->toBe(['item_added', 'diet_updated'])
        ->and(Activity::get()->toJson())->not->toContain('gluten')->not->toContain('Nuss');
});
