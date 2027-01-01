<?php

use App\Models\User;

test('an unknown address shows strangers a landing page with status 404', function () {
    $html = $this->get('/gibt-es-nicht')->assertNotFound()
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertSee(__('errors.404.lost.guest'))
        ->assertSee(__('start.tagline'))
        ->assertSee('href="'.route('invitation.request').'"', false)
        ->assertSee('href="'.route('trips.index').'"', false)
        ->getContent();

    // No raw translation keys, and nothing the Content-Security-Policy would block
    expect($html)->not->toMatch('~(errors|start)\.[a-z0-9_]+\.~')->not->toContain('style="');
});

test('members get back to their trips', function (string $address) {
    $this->actingAs(User::factory()->create())->get($address)->assertNotFound()
        ->assertSee(__('errors.404.lost.member'))
        ->assertSee('href="'.route('trips.index').'"', false)
        ->assertDontSee('href="'.route('invitation.request').'"', false);
})->with(['unknown trip' => '/reisen/abcdefghijkl', 'old link with a running number' => '/reisen/1/essen']);

test('the page does not reveal whether a trip exists', function () {
    $trip = trip();
    $this->actingAs(User::factory()->create());

    $foreign = $this->get('/reisen/'.$trip->public_id)->assertNotFound()->assertDontSee($trip->name)->getContent();
    $missing = $this->get('/reisen/abcdefghijkl')->assertNotFound()->getContent();

    expect($foreign)->toBe($missing);
});

test('a request for JSON gets no page', function () {
    $this->getJson('/gibt-es-nicht')->assertNotFound()->assertHeader('Content-Type', 'application/json');
});
