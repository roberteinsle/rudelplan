<?php

use App\Models\Activity;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use App\Services\ActivityLog;

test('whoever creates a trip manages it', function () {
    $user = User::factory()->create(['name' => 'Erika']);

    $this->actingAs($user)->post('/reisen', ['name' => 'Dänemark', 'location' => '', 'starts_on' => '2027-02-12', 'ends_on' => '2027-02-16'])
        ->assertRedirect('/reisen/'.Trip::sole()->public_id.'/gruppe');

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
    $base = "/reisen/{$trip->public_id}";
    $pages = ['', '/mehr', '/bearbeiten', '/gruppe', "/personen/{$max->public_id}", "/personen/{$max->public_id}/ernaehrung", '/essen', '/essen/'.$trip->starts_on->toDateString().'/abendessen', '/einkauf', "/einkauf/{$item->public_id}", '/kosten', '/kosten/ausgaben/neu', "/kosten/ausgaben/{$expense->public_id}", '/einstieg'];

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
    $base = "/reisen/{$own->public_id}";

    $this->get("$base/personen/{$max->public_id}")->assertNotFound();
    $this->put("$base/personen/{$max->public_id}/ernaehrung", [])->assertNotFound();
    $this->delete("$base/personen/{$max->public_id}")->assertNotFound();
    $this->put("$base/einkauf/{$item->public_id}/erledigt", ['done' => 1])->assertNotFound();
    $this->delete("$base/einkauf/{$item->public_id}")->assertNotFound();
    $this->get("$base/kosten/ausgaben/{$expense->public_id}")->assertNotFound();
    $this->delete("$base/kosten/ausgaben/{$expense->public_id}")->assertNotFound();
    $this->delete("$base/kosten/zahlungen/{$settlement->public_id}")->assertNotFound();
});

test('all pages of a trip open', function () {
    $this->seed();
    $trip = Trip::sole();
    $lena = $trip->members()->where('name', 'Lena')->sole();
    $expense = $trip->expenses()->firstOrFail();
    $this->actingAs(organizer($trip)->user);

    foreach (['', '/mehr', '/bearbeiten', '/gruppe', "/personen/{$lena->public_id}", "/personen/{$lena->public_id}/ernaehrung", '/essen', '/essen/'.$trip->starts_on->toDateString().'/abendessen', '/einkauf', '/einkauf/'.$trip->items()->firstOrFail()->public_id, '/kosten', '/kosten/ausgaben/neu', "/kosten/ausgaben/{$expense->public_id}", "/kosten/ausgaben/{$expense->public_id}/bearbeiten"] as $page) {
        $response = $this->get("/reisen/{$trip->public_id}$page");
        expect($response->status())->toBe(200, $page);
        $response
            // Missing translations show up as their key
            ->assertDontSeeText(['app.', 'trips.', 'members.', 'meals.', 'shopping.', 'costs.', 'diet.', 'activity.', 'invite.']);
    }
    $this->get('/reisen')->assertOk()->assertSee('Dänemark');
    $this->get('/konto')->assertOk();
});

test('addresses use a random id and never the running number', function () {
    $trip = trip();
    $erika = organizer($trip);
    $item = $trip->items()->create(['name' => 'Kaffee']);
    $expense = $trip->expenses()->create(['title' => 'Pizza', 'amount_cents' => 100, 'spent_on' => '2027-01-01', 'paid_by_member_id' => $erika->id]);
    $settlement = $trip->settlements()->create(['from_member_id' => $erika->id, 'to_member_id' => member($trip, 'Max')->id, 'amount_cents' => 100]);

    foreach ([$trip, $erika, $item, $expense, $settlement] as $model) {
        expect($model->getRouteKey())->toMatch('/^[0-9a-z]{12}$/');
    }
    expect(trip()->public_id)->not->toBe($trip->public_id)
        ->and(route('trips.show', $trip, false))->toBe("/reisen/{$trip->public_id}");

    $this->actingAs($erika->user)->get("/reisen/{$trip->id}")->assertNotFound();
    $this->get("/reisen/{$trip->public_id}/personen/{$erika->id}")->assertNotFound();
    $this->get("/reisen/{$trip->public_id}")->assertOk();
});

test('existing trips get a random id and keep their data', function () {
    $migration = require database_path('migrations/2026_12_29_000002_add_public_ids.php');
    $trips = [trip(), trip()];
    $migration->down();
    $migration->up();

    $ids = collect($trips)->map(fn (Trip $trip) => $trip->refresh()->public_id);
    expect($ids->unique())->toHaveCount(2)->each->toMatch('/^[0-9a-z]{12}$/')
        ->and(Member::whereNull('public_id')->count())->toBe(0);
    $this->actingAs(organizer($trips[0])->user)->get("/reisen/{$ids[0]}")->assertOk();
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
    $this->get("/reisen/{$trip->public_id}/bearbeiten")->assertForbidden();
    $this->put("/reisen/{$trip->public_id}", $data)->assertForbidden();
    $this->delete("/reisen/{$trip->public_id}")->assertForbidden();

    $this->actingAs(organizer($trip)->user);
    $this->put("/reisen/{$trip->public_id}", $data)->assertRedirect();
    expect($trip->refresh()->name)->toBe('Neu');
    $this->delete("/reisen/{$trip->public_id}")->assertRedirect('/reisen');
    expect(Trip::count())->toBe(0)->and(Member::count())->toBe(0)->and(User::find($guest->id))->toBeNull();
});

test('changes are recorded, but never what someone does not eat', function () {
    $trip = trip();
    $erika = organizer($trip);
    $this->actingAs($erika->user);

    $this->post("/reisen/{$trip->public_id}/einkauf", ['name' => 'Kaffee']);
    $this->put("/reisen/{$trip->public_id}/personen/{$erika->public_id}/ernaehrung", ['diet' => ['gluten'], 'diet_note' => 'Nussallergie']);

    expect(Activity::pluck('type')->all())->toBe(['item_added', 'diet_updated'])
        ->and(Activity::get()->toJson())->not->toContain('gluten')->not->toContain('Nuss');
});

test('news since the last visit is marked once, but not what someone did themselves', function () {
    $trip = trip();
    $max = member($trip, 'Max');
    $log = app(ActivityLog::class);
    $newIds = fn (Member $member) => $this->actingAs($member->user)->get("/reisen/{$trip->public_id}")->assertOk()->viewData('newIds');

    $log->add($trip, organizer($trip), 'item_added', 'Kaffee');
    // On the first visit everything is old
    expect($newIds($max))->toBe([]);

    $log->add($trip, $max, 'item_added', 'Tee');
    $log->add($trip, organizer($trip), 'item_added', 'Milch');
    expect($newIds($max))->toBe([Activity::where('subject', 'Milch')->sole()->id])
        ->and($newIds($max))->toBe([]);
});

test('more than five news are all shown before they count as seen', function () {
    $trip = trip();
    $max = member($trip, 'Max');
    $log = app(ActivityLog::class);
    $page = fn () => $this->actingAs($max->user)->get("/reisen/{$trip->public_id}")->assertOk();

    $log->add($trip, organizer($trip), 'item_added', 'Kaffee');
    $page();
    foreach (range(1, 7) as $number) {
        $log->add($trip, organizer($trip), 'item_added', "Artikel {$number}");
    }

    expect($page()->assertSee('Artikel 1')->viewData('newIds'))->toHaveCount(7);
    $page()->assertSee('Artikel 7')->assertDontSee('Artikel 1');
});

test('errors can be closed, success needs no button', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['error' => 'Kaputt'])->get('/reisen')->assertSee('data-flash-close', false);
    $this->actingAs($user)->withSession(['error' => null, 'status' => 'Fertig'])->get('/reisen')
        ->assertSee('flash-status', false)
        // The template for a lost connection is an error, too
        ->assertSeeInOrder(['Fertig', 'id="offline-message"', 'data-retry', 'data-flash-close'], false);
});
