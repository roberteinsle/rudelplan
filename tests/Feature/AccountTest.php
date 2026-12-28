<?php

use App\Mail\LoginCodeMail;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->withoutDefer();
});

function confirmEmail(string $email): void
{
    test()->post('/konto/email', ['email' => $email])->assertRedirect('/konto/email/code');
    test()->get('/konto/email/code')->assertOk();
    test()->post('/konto/email/code', ['code' => Mail::sent(LoginCodeMail::class)->last()->code]);
}

test('someone without an e-mail address can add one', function () {
    $user = User::factory()->guest()->create();
    $this->actingAs($user);

    confirmEmail('max@example.com');

    expect($user->refresh()->email)->toBe('max@example.com')->and($user->email_verified_at)->not->toBeNull();
});

test('an address is not saved before it is confirmed', function () {
    $user = User::factory()->guest()->create();
    $this->actingAs($user)->post('/konto/email', ['email' => 'max@example.com']);
    $this->post('/konto/email/code', ['code' => 'abc123'])->assertSessionHasErrors('code');

    expect($user->refresh()->email)->toBeNull();
});

test('confirming the address of an own older account moves the trips there', function () {
    $account = User::factory()->create(['email' => 'max@example.com']);
    $guest = User::factory()->guest()->create();
    $shared = trip();
    $own = trip();
    Member::factory()->for($shared)->for($account)->create(['name' => 'Max']);
    $double = Member::factory()->for($shared)->for($guest)->create(['name' => 'Max M']);
    $moved = Member::factory()->for($own)->for($guest)->create(['name' => 'Max']);
    $this->actingAs($guest);

    confirmEmail('max@example.com');

    $this->assertAuthenticatedAs($account);
    expect($moved->refresh()->user_id)->toBe($account->id)
        ->and($double->refresh()->user_id)->toBeNull()
        ->and(User::find($guest->id))->toBeNull();
});

test('two accounts with their own addresses are never merged', function () {
    User::factory()->create(['email' => 'max@example.com']);
    $erika = User::factory()->create(['email' => 'erika@example.com']);
    $this->actingAs($erika);

    confirmEmail('max@example.com');

    expect($erika->refresh()->email)->toBe('erika@example.com');
    $this->assertAuthenticatedAs($erika);
});

test('deleting the account removes the person from all trips', function () {
    $trip = trip();
    $max = member($trip, 'Max');

    $this->actingAs($max->user)->delete('/konto')->assertRedirect('/');

    $this->assertGuest();
    expect(User::find($max->user_id))->toBeNull()->and(Member::find($max->id))->toBeNull();
});

test('organizers have to delete their trips first', function () {
    $trip = trip();
    $user = organizer($trip)->user;

    $this->actingAs($user)->delete('/konto')->assertRedirect('/konto');

    expect(User::find($user->id))->not->toBeNull();
});

test('only the person with the address of the admin sees the link to the admin area', function () {
    config(['app.admin_email' => 'Admin@Example.com']);
    $link = 'href="'.url('/verwaltung').'"';

    $this->actingAs(User::factory()->create(['email' => 'admin@example.com']))->get('/konto')->assertOk()->assertSee($link, false);
    $this->actingAs(User::factory()->create(['email' => 'max@example.com']))->get('/konto')->assertOk()->assertDontSee($link, false);
    $this->actingAs(User::factory()->guest()->create())->get('/konto')->assertOk()->assertDontSee($link, false);
});

test('nobody sees the link while there is no admin', function () {
    config(['app.admin_email' => null]);

    $this->actingAs(User::factory()->guest()->create())->get('/konto')->assertOk()->assertDontSee(__('account.admin_open'));
});
