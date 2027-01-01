<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Trips\Pages\ManageTrips;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Mail\TestMail;
use App\Models\Admin;
use App\Models\Trip;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    config(['app.admin_email' => 'admin@example.com']);
    Filament::setCurrentPanel('admin');
});

dataset('admin pages', ['/verwaltung', '/verwaltung/einladungen', '/verwaltung/reisen', '/verwaltung/konten', '/verwaltung/anmeldung']);

test('guests are sent to the sign-in of the admin area', function (string $path) {
    $this->get($path)->assertRedirect('/verwaltung/anmelden');
})->with('admin pages');

test('the admin can open the admin area', function (string $path) {
    $this->actingAs(Admin::factory()->create(), 'admin')->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with('admin pages');

test('a traveller never gets in, not even with the address of the admin', function (string $path) {
    $this->actingAs(User::factory()->create(['email' => 'admin@example.com']))
        ->get($path)->assertRedirect('/verwaltung/anmelden');
})->with('admin pages');

test('an admin is locked out once ADMIN_EMAIL names someone else or nobody', function (?string $email) {
    config(['app.admin_email' => $email]);

    $this->actingAs(Admin::factory()->create(), 'admin')->get('/verwaltung')->assertForbidden();
    $this->getJson('/verwaltung/passkeys/neu')->assertForbidden();
})->with([null, '', 'max@example.com']);

test('being admin does not open any trip', function () {
    $trip = trip();

    $this->actingAs(Admin::factory()->create(), 'admin')->get('/reisen/'.$trip->public_id)->assertNotFound();
});

test('the old address is gone', function () {
    $this->get('/admin')->assertNotFound();
});

test('the lists show no plans and no diets', function () {
    $trip = trip(['name' => 'Hüttenurlaub', 'location' => 'Geheimort']);
    organizer($trip)->forceFill(['diet' => ['vegan'], 'diet_note' => 'Nussallergie'])->save();
    $this->actingAs(Admin::factory()->create(), 'admin');

    $this->get('/verwaltung/reisen')->assertSee('Hüttenurlaub')->assertDontSee('Geheimort')->assertDontSee('Nussallergie')->assertDontSee($trip->invite_token);
    $this->get('/verwaltung/konten')->assertSee('Erika')->assertDontSee('Nussallergie');
});

test('the admin can delete a trip', function () {
    $trip = trip();
    $this->actingAs(Admin::factory()->create(), 'admin');

    Livewire::test(ManageTrips::class)->callAction(TestAction::make(DeleteAction::class)->table($trip));

    expect(Trip::count())->toBe(0);
});

test('the admin can delete an account, but not of someone who runs a trip', function () {
    $trip = trip();
    $organizer = organizer($trip)->user;
    $max = member($trip, 'Max')->user;
    $this->actingAs(Admin::factory()->create(), 'admin');

    Livewire::test(ManageUsers::class)->callAction(TestAction::make(DeleteAction::class)->table($max));
    Livewire::test(ManageUsers::class)->callAction(TestAction::make(DeleteAction::class)->table($organizer))
        ->assertNotified(__('admin.users.delete_blocked'));

    expect(User::pluck('name')->all())->toBe(['Erika']);
});

test('a test e-mail goes to the admin', function () {
    config(['mail.default' => 'smtp']);
    Mail::fake();
    $this->actingAs(Admin::factory()->create(), 'admin');

    Livewire::test(Dashboard::class)->callAction('testMail')->assertNotified(__('admin.test_mail.sent'));

    Mail::assertSent(TestMail::class, fn (TestMail $mail) => $mail->hasTo('admin@example.com'));
});

test('the overview says when no e-mails are sent at all', function () {
    config(['mail.default' => 'log']);
    $this->actingAs(Admin::factory()->create(), 'admin');

    Livewire::test(Dashboard::class)->callAction('testMail')->assertNotified(__('admin.test_mail.not_configured'));
});
