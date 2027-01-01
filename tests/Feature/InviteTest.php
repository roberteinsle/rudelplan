<?php

use App\Models\Member;
use App\Models\User;
use App\Services\InviteService;

test('an invited person joins with just a name', function () {
    $trip = trip();
    $path = '/einladung/'.$trip->invite_token;

    $this->get($path)->assertOk()->assertSee($trip->name)->assertSee('Erika');
    $response = $this->post($path, ['member' => 'neu', 'name' => 'Max']);

    $max = $trip->members()->where('name', 'Max')->sole();
    $response->assertRedirect("/reisen/{$trip->public_id}/personen/{$max->public_id}/ernaehrung");
    $this->assertAuthenticatedAs($max->user);
    expect($max->user->email)->toBeNull()->and($max->joined_at)->not->toBeNull()->and($max->is_organizer)->toBeFalse();

    // The remaining steps are voluntary
    $this->put("/reisen/{$trip->public_id}/personen/{$max->public_id}/ernaehrung", ['diet_style' => 'vegan'])->assertRedirect("/reisen/{$trip->public_id}/einstieg");
    $this->get("/reisen/{$trip->public_id}/einstieg")->assertOk();
    $this->get("/reisen/{$trip->public_id}")->assertOk();
});

test('an invited person picks a name from the list', function () {
    $trip = trip();
    $lena = Member::factory()->unclaimed()->for($trip)->create(['name' => 'Lena']);

    $this->get('/einladung/'.$trip->invite_token)->assertSee('Lena');
    $this->post('/einladung/'.$trip->invite_token, ['member' => (string) $lena->id]);

    expect($lena->refresh()->user_id)->toBe(auth()->id())->and($trip->members()->count())->toBe(2);
});

test('typing a name from the list takes over that entry', function () {
    $trip = trip();
    $lena = Member::factory()->unclaimed()->for($trip)->create(['name' => 'Lena']);

    $this->post('/einladung/'.$trip->invite_token, ['member' => 'neu', 'name' => 'lena']);

    expect($lena->refresh()->user_id)->not->toBeNull()->and($trip->members()->count())->toBe(2);
});

test('nobody can take a name that is in use, of a child or from another trip', function () {
    $trip = trip();
    $path = '/einladung/'.$trip->invite_token;
    $child = Member::factory()->child()->for($trip)->create();
    $foreign = Member::factory()->unclaimed()->for(trip())->create();

    foreach ([organizer($trip), $child, $foreign] as $member) {
        $this->post($path, ['member' => (string) $member->id])->assertSessionHasErrors('member');
    }
    $this->post($path, ['member' => 'neu', 'name' => 'ERIKA'])->assertSessionHasErrors('name');
    $this->post($path, ['member' => 'neu', 'name' => ''])->assertSessionHasErrors('name');
    $this->post($path, [])->assertSessionHasErrors('member');
    $this->post($path, ['member' => ['1'], 'name' => ['x'], 'with' => ['y']])->assertSessionHasErrors(['member', 'name', 'with']);

    $this->assertGuest();
});

test('joining together with someone forms a couple', function () {
    $trip = trip();
    $erika = organizer($trip);

    $this->post('/einladung/'.$trip->invite_token, ['member' => 'neu', 'name' => 'Max', 'with' => (string) $erika->id]);

    expect($erika->refresh()->party_id)->not->toBeNull()
        ->and($trip->members()->where('name', 'Max')->sole()->party_id)->toBe($erika->party_id);
});

test('someone who is signed in joins with the existing account', function () {
    $trip = trip();
    $user = User::factory()->create();

    $this->actingAs($user)->post('/einladung/'.$trip->invite_token, ['member' => 'neu', 'name' => 'Max']);
    expect($user->members()->sole()->trip_id)->toBe($trip->id);

    // The link leads straight to the trip from now on
    $this->get('/einladung/'.$trip->invite_token)->assertRedirect("/reisen/{$trip->public_id}");
    $this->post('/einladung/'.$trip->invite_token, ['member' => 'neu', 'name' => 'Moritz']);
    expect($trip->members()->count())->toBe(2);
});

test('a disabled, renewed or invented link does not work', function () {
    $trip = trip();
    $old = $trip->invite_token;
    $this->actingAs(organizer($trip)->user);

    $this->put("/reisen/{$trip->public_id}/einladung", ['enabled' => '0']);
    $this->get('/einladung/'.$old)->assertNotFound()->assertSee('Dieser Link gilt nicht mehr');
    $this->post('/einladung/'.$old, ['member' => 'neu', 'name' => 'Max'])->assertNotFound();

    $this->post("/reisen/{$trip->public_id}/einladung/erneuern");
    $new = $trip->refresh()->invite_token;
    expect($new)->not->toBe($old)->toMatch('/^[0-9a-f]{64}$/');
    $this->get('/einladung/'.$old)->assertNotFound();
    $this->get('/einladung/'.$new)->assertRedirect();
    $this->get('/einladung/'.str_repeat('a', 64))->assertNotFound();
});

test('SQL in the invite token is refused before any query', function (string $payload) {
    $this->get('/einladung/'.rawurlencode($payload))->assertNotFound()->assertDontSee('SQLSTATE');
})->with('sql injections');

test('the token is not stored in plain text', function () {
    $trip = trip();

    expect(json_encode(DB::table('trips')->first()))->not->toContain($trip->invite_token);
});

test('the link uses the configured address and not the host of the request', function () {
    config(['app.url' => 'https://rudelplan.example.com']);
    $trip = trip();

    $this->actingAs(organizer($trip)->user)->get("http://evil.example/reisen/{$trip->public_id}/gruppe")
        ->assertSee('https://rudelplan.example.com/einladung/'.$trip->invite_token)
        ->assertDontSee('evil.example/einladung');
});

test('only the organizer sees and changes the link', function () {
    $trip = trip();
    $this->actingAs(member($trip, 'Max')->user);

    $this->get("/reisen/{$trip->public_id}/gruppe")->assertOk()->assertDontSee($trip->invite_token);
    $this->post("/reisen/{$trip->public_id}/einladung/erneuern")->assertForbidden();
    $this->put("/reisen/{$trip->public_id}/einladung", ['enabled' => '0'])->assertForbidden();
});

test('joining is limited', function () {
    $trip = trip();

    foreach (range(1, 20) as $ignored) {
        $this->post('/einladung/'.$trip->invite_token, []);
    }

    $this->post('/einladung/'.$trip->invite_token, [])->assertTooManyRequests();
});

test('after renewing the access the name can be chosen on another phone', function () {
    $trip = trip();
    $guest = User::factory()->guest()->create();
    $max = Member::factory()->for($trip)->for($guest)->create(['name' => 'Max']);

    $this->actingAs(organizer($trip)->user)->post("/reisen/{$trip->public_id}/personen/{$max->public_id}/zugang")->assertRedirect();
    expect($max->refresh()->user_id)->toBeNull()->and(User::find($guest->id))->toBeNull();

    $joined = app(InviteService::class)->join($trip->refresh(), null, $max->id, null, null);
    expect($joined->id)->toBe($max->id);
});

test('the first page of joining counts the steps that are still to come', function () {
    $path = '/einladung/'.trip()->invite_token;
    $three = __('auth.step', ['step' => 1, 'of' => 3]);

    $this->get($path)->assertSee($three);
    $this->actingAs(User::factory()->create(['email' => null]))->get($path)->assertSee($three);
    $this->actingAs(User::factory()->create())->get($path)->assertSee(__('auth.step', ['step' => 1, 'of' => 2]));
});
