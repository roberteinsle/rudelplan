<?php

use App\Enums\InvitationStatus;
use App\Enums\LegalKind;
use App\Enums\RegistrationMode;
use App\Filament\Resources\Invitations\Pages\ManageInvitations;
use App\Mail\InvitationConfirmMail;
use App\Mail\InvitationMail;
use App\Mail\InvitationReceivedMail;
use App\Mail\InvitationRequestedMail;
use App\Mail\LoginCodeMail;
use App\Models\Admin;
use App\Models\Invitation;
use App\Models\Trip;
use App\Models\User;
use App\Services\AccountService;
use App\Services\InvitationService;
use App\Services\LegalPages;
use App\Services\LoginCodeService;
use App\Services\Registration;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    $this->withoutDefer();
    config(['app.admin_email' => 'admin@example.com', 'mail.default' => 'smtp']);
});

/** @return array<string, string> */
function requestData(array $data = []): array
{
    return ['first_name' => 'Max', 'last_name' => 'Mustermann', 'email' => 'max@example.com', 'phone' => '+49 (0)171 123-45', 'message' => 'Aus dem Sportverein', ...$data];
}

/** The path of the link that confirms the address of a request */
function confirmPath(string $email = 'max@example.com'): string
{
    return parse_url(Mail::sent(InvitationConfirmMail::class, fn ($mail) => $mail->hasTo($email))->last()->url, PHP_URL_PATH);
}

/** Invites someone and returns the path from the mail */
function invitationPath(string $email = 'max@example.com', string $name = 'Max'): string
{
    app(InvitationService::class)->invite(['first_name' => $name, 'email' => $email]);

    return parse_url(Mail::sent(InvitationMail::class, fn ($mail) => $mail->hasTo($email))->last()->url, PHP_URL_PATH);
}

function adminPage(): mixed
{
    test()->actingAs(Admin::first() ?? Admin::factory()->create(), 'admin');
    Filament::setCurrentPanel('admin');

    return Livewire::test(ManageInvitations::class);
}

test('without a setting nobody can register, whichever way they try', function () {
    expect(app(Registration::class)->mode())->toBe(RegistrationMode::Invite);

    $this->get('/starten')->assertRedirect('/einladung-anfragen');
    $this->post('/starten', ['name' => 'Max', 'email' => 'max@example.com'])->assertRedirect('/einladung-anfragen');
    $this->post('/anmelden', ['name' => 'Max', 'email' => 'max@example.com']);
    Mail::assertNothingSent();

    // Not even with a registration that was started before and a valid code
    $code = app(LoginCodeService::class)->create('max@example.com');
    $this->withSession(['login' => ['email' => 'max@example.com', 'name' => 'Max']])
        ->post('/anmelden/code', ['code' => $code])->assertSessionHasErrors('code');

    $this->assertGuest();
    expect(User::count())->toBe(0)->and(app(AccountService::class)->findOrCreate('max@example.com', 'Max'))->toBeNull();
});

test('existing accounts still sign in and create trips', function () {
    $user = User::factory()->create(['email' => 'erika@example.com']);
    $this->post('/anmelden', ['email' => 'erika@example.com']);
    $code = Mail::sent(LoginCodeMail::class)->last()->code;

    $this->post('/anmelden/code', ['code' => $code])->assertRedirect('/reisen/neu');
    $this->assertAuthenticatedAs($user);
    $this->get('/reisen/neu')->assertOk();
});

test('a request reaches the operator once the address is confirmed', function () {
    app(Registration::class)->save(RegistrationMode::Invite, 'Erika', null, 'Erika Mustermann');

    $this->get('/einladung-anfragen')->assertOk()->assertSee('Woher kennst du Erika?');
    $this->followingRedirects()->post('/einladung-anfragen', requestData(['email' => ' Max@Example.com ']))->assertOk()->assertSee(__('invitation.sent_title'));

    $invitation = Invitation::sole();
    expect($invitation->email)->toBe('max@example.com')->and($invitation->status)->toBe(InvitationStatus::Unconfirmed)
        ->and($invitation->phone)->toBe('+49 (0)171 123-45')
        ->and(json_encode(DB::table('invitations')->first()))->not->toContain('Sportverein')->not->toContain('171');

    // Only the person hears of it, without the name that anyone could have entered
    Mail::assertSentCount(1);
    Mail::assertSent(InvitationConfirmMail::class, fn (InvitationConfirmMail $mail) => $mail->hasTo('max@example.com') && $mail->assertDontSeeInHtml('Mustermann') instanceof InvitationConfirmMail);
    $path = confirmPath();
    expect($path)->toMatch('~^/einladung-anfragen/[0-9a-f]{64}$~')->and($invitation->token_hash)->toBe(hash('sha256', basename($path)));

    // Mail scanners open links, that must not confirm anything
    $this->get($path)->assertOk()->assertSee('max@example.com');
    Mail::assertSentCount(1);

    $this->post($path)->assertOk()->assertSee(__('invitation.confirmed_title'));
    expect($invitation->refresh()->status)->toBe(InvitationStatus::Pending)->and($invitation->token_hash)->toBeNull();
    $this->post($path)->assertNotFound()->assertSee(__('invitation.confirm_invalid_title'));

    Mail::assertSent(InvitationReceivedMail::class, function (InvitationReceivedMail $mail) {
        $mail->assertSeeInHtml('sobald Erika Mustermann die Einladung bestätigt hat')->assertSeeInText('Hallo Max');

        return $mail->hasTo('max@example.com');
    });
    Mail::assertSent(InvitationRequestedMail::class, function (InvitationRequestedMail $mail) {
        $mail->assertSeeInHtml('Max Mustermann')->assertSeeInText('/verwaltung/einladungen')->assertDontSeeInHtml('Sportverein');

        return $mail->hasTo('admin@example.com');
    });
    Mail::assertSentCount(3);
    expect(User::count())->toBe(0);
});

test('without a name of the operator the question stays neutral', function () {
    $this->get('/einladung-anfragen')->assertOk()->assertSee(__('invitation.message_neutral'));
});

test('the phone number is voluntary, everything else is checked', function () {
    $this->post('/einladung-anfragen', requestData(['phone' => '']))->assertSessionHasNoErrors();
    $this->post('/einladung-anfragen', [])->assertSessionHasErrors(['first_name', 'last_name', 'email', 'message'])->assertSessionDoesntHaveErrors('phone');
    $this->post('/einladung-anfragen', requestData(['phone' => 'keins', 'message' => str_repeat('a', 1001)]))->assertSessionHasErrors(['phone', 'message']);
    $this->post('/einladung-anfragen', ['first_name' => ['x'], 'last_name' => ['x'], 'email' => ['x'], 'phone' => ['x'], 'message' => ['x']])->assertSessionHasErrors(['first_name', 'phone']);

    expect(Invitation::count())->toBe(1);
});

test('asking twice, known addresses and spam get the same answer', function () {
    User::factory()->create(['email' => 'erika@example.com']);

    $this->post('/einladung-anfragen', requestData());
    $this->post(confirmPath());

    foreach ([['first_name' => 'Moritz'], ['email' => 'erika@example.com'], ['email' => 'spam@example.com', 'homepage' => 'https://spam.example']] as $data) {
        $this->post('/einladung-anfragen', requestData($data))->assertRedirect('/einladung-anfragen')->assertSessionHas('invitation_requested', true);
    }

    expect(Invitation::orderBy('id')->pluck('first_name', 'email')->all())->toBe(['max@example.com' => 'Max', 'erika@example.com' => 'Max']);
    Mail::assertSentCount(5);
    Mail::assertSent(InvitationRequestedMail::class, 1);
    // Whoever asks again while waiting learns that the request is there
    Mail::assertSent(InvitationReceivedMail::class, 2);
});

test('asking again before confirming replaces the request and its link', function () {
    $this->post('/einladung-anfragen', requestData());
    $old = confirmPath();
    $this->post('/einladung-anfragen', requestData(['first_name' => 'Maxi']));

    expect(Invitation::sole()->first_name)->toBe('Maxi');
    $this->post($old)->assertNotFound();
    $this->post(confirmPath())->assertOk();
});

test('a request cannot be confirmed late, while registration is closed or with the wrong kind of link', function () {
    $this->post('/einladung-anfragen', requestData());
    $path = confirmPath();
    $this->get('/zugang/'.basename($path))->assertNotFound();
    $this->post('/zugang/'.basename($path), ['name' => 'Max'])->assertNotFound();

    registration(RegistrationMode::Closed);
    $this->post($path)->assertNotFound();
    registration(RegistrationMode::Invite);

    $this->travel(8)->days();
    $this->post($path)->assertNotFound();
    Mail::assertNotSent(InvitationRequestedMail::class);
    $this->assertGuest();

    app(InvitationService::class)->prune();
    expect(Invitation::count())->toBe(0);
});

test('the operator does not see requests without a confirmed address', function () {
    $this->post('/einladung-anfragen', requestData());
    adminPage()->assertDontSee('Mustermann');

    $this->post(confirmPath());
    adminPage()->assertSee('Mustermann');
});

test('without the name of the operator the second mail stays neutral', function () {
    (new InvitationReceivedMail('Max', null))->assertSeeInText(__('invitation.received_mail.text_neutral'));
});

test('requests are limited', function () {
    foreach (range(1, 3) as $ignored) {
        $this->post('/einladung-anfragen', requestData())->assertRedirect();
    }

    $this->post('/einladung-anfragen', requestData())->assertTooManyRequests();
});

test('SQL in the form and in the link does no harm', function (string $payload) {
    $this->post('/einladung-anfragen', requestData(['email' => $payload]))->assertSessionHasErrors('email');
    $this->post('/einladung-anfragen', requestData(['first_name' => $payload, 'message' => $payload]))->assertRedirect('/einladung-anfragen');
    expect(Invitation::sole()->message)->toBe($payload);

    $this->get('/zugang/'.rawurlencode($payload))->assertNotFound()->assertDontSee('SQLSTATE');
    $this->post('/zugang/'.rawurlencode($payload), ['name' => 'Max'])->assertNotFound();
    $this->post('/einladung-anfragen/'.rawurlencode($payload))->assertNotFound();
    $this->assertGuest();
})->with('sql injections');

test('the link from the mail creates an account once', function () {
    $path = invitationPath();
    expect($path)->toMatch('~^/zugang/[0-9a-f]{64}$~')
        ->and(Invitation::sole()->token_hash)->toBe(hash('sha256', basename($path)));

    // Opening it changes nothing, mail scanners do that as well
    $this->get($path)->assertOk()->assertSee('max@example.com')->assertSee('value="Max"', false);
    $this->assertGuest();
    $this->post($path, ['name' => ''])->assertSessionHasErrors('name');

    $before = session()->getId();
    $this->post($path, ['name' => 'Maxi'])->assertRedirect('/reisen/neu');
    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->name)->toBe('Maxi')->and($user->email)->toBe('max@example.com')->and($user->email_verified_at)->not->toBeNull()
        ->and(session()->getId())->not->toBe($before)
        ->and(Invitation::sole()->status)->toBe(InvitationStatus::Accepted);
    $this->get('/reisen/neu')->assertOk();

    Auth::logout();
    $this->get($path)->assertNotFound();
    $this->post($path, ['name' => 'Moritz'])->assertNotFound();
    expect(User::count())->toBe(1);
});

test('expired, replaced, rejected, invented links and links while registration is closed do not work', function () {
    $invitations = app(InvitationService::class);
    $old = invitationPath();
    $invitation = Invitation::sole();
    $invitations->send($invitation);
    $new = parse_url(Mail::sent(InvitationMail::class)->last()->url, PHP_URL_PATH);

    $fails = function (string $path) {
        $this->get($path)->assertNotFound()->assertSee(__('invitation.invalid_title'));
        $this->post($path, ['name' => 'Max'])->assertNotFound();
        $this->assertGuest();
    };

    $fails($old);
    $fails('/zugang/'.str_repeat('a', 64));
    $this->get($new)->assertOk();

    registration(RegistrationMode::Closed);
    $fails($new);
    registration(RegistrationMode::Invite);
    $this->get($new)->assertOk();

    $this->travel(8)->days();
    $fails($new);
    $this->travelBack();

    $invitations->reject($invitation);
    $fails($new);
    expect(User::count())->toBe(0);
});

test('the link does not sign in to an account that already exists', function () {
    $user = User::factory()->create(['email' => 'max@example.com', 'name' => 'Max', 'can_create_trips' => false]);

    $this->post(invitationPath(), ['name' => 'Somebody'])->assertRedirect('/anmelden')->assertSessionHas('status');

    $this->assertGuest();
    expect($user->refresh()->can_create_trips)->toBeTrue()->and($user->name)->toBe('Max');
});

test('whoever is signed in keeps the account and may create trips from then on', function () {
    $user = User::factory()->guest()->create(['name' => 'Lena']);
    $this->actingAs($user)->get('/reisen/neu')->assertRedirect('/einladung-anfragen');

    $path = invitationPath();
    $this->get($path)->assertOk()->assertSee('Lena');
    $this->post($path)->assertRedirect('/reisen/neu');

    $this->assertAuthenticatedAs($user);
    expect(User::sole()->can_create_trips)->toBeTrue()->and(User::sole()->email)->toBeNull();
});

test('people who join through the link of a trip take part but create no trips', function () {
    $trip = trip();
    $this->post('/einladung/'.$trip->invite_token, ['member' => 'neu', 'name' => 'Max']);
    $this->get("/reisen/{$trip->public_id}")->assertOk();

    $this->get('/reisen')->assertOk()->assertDontSee('href="'.route('trips.create').'"', false)->assertSee('href="'.route('invitation.request').'"', false);
    $this->get('/reisen/neu')->assertRedirect('/einladung-anfragen');
    $this->get('/einladung-anfragen')->assertOk()->assertSee(__('invitation.text_member'));
    $this->post('/reisen', ['name' => 'Dänemark', 'starts_on' => '2027-02-12'])->assertForbidden();
    expect(Trip::count())->toBe(1);

    // Not with an address either
    app(AccountService::class)->attachEmail(auth()->user(), 'max@example.com');
    $this->post('/reisen', ['name' => 'Dänemark', 'starts_on' => '2027-02-12'])->assertForbidden();
});

test('while registration is open everyone creates trips and keeps that right', function () {
    registration(RegistrationMode::Open);
    $this->get('/einladung-anfragen')->assertRedirect('/starten');
    $this->post('/einladung/'.trip()->invite_token, ['member' => 'neu', 'name' => 'Max']);
    $this->get('/reisen/neu')->assertOk();

    registration(RegistrationMode::Invite);
    $this->get('/reisen/neu')->assertOk();
});

test('while registration is closed there are no requests, but trips still take people in', function () {
    registration(RegistrationMode::Closed);

    $this->get('/starten')->assertRedirect('/anmelden');
    $this->get('/einladung-anfragen')->assertRedirect('/anmelden');
    $this->post('/einladung-anfragen', requestData())->assertRedirect('/anmelden');
    $this->get('/anmelden')->assertOk()->assertDontSee(__('auth.no_account'));
    expect(Invitation::count())->toBe(0);

    $this->post('/einladung/'.trip()->invite_token, ['member' => 'neu', 'name' => 'Max'])->assertRedirect();
    $this->get('/reisen/neu')->assertRedirect('/reisen')->assertSessionHas('error');
});

test('joining accounts keeps the right to create trips', function () {
    $user = User::factory()->guest()->create(['can_create_trips' => true]);
    $existing = User::factory()->create(['email' => 'max@example.com', 'can_create_trips' => false]);

    app(AccountService::class)->attachEmail($user, 'max@example.com');

    expect($existing->refresh()->can_create_trips)->toBeTrue();
});

test('the operator sees requests and invites or rejects', function () {
    $invitation = Invitation::create(requestData());
    $page = adminPage();
    $page->assertSee('Max Mustermann')->assertSee('Aus dem Sportverein')->assertSee('+49 (0)171 123-45');

    $page->callAction(TestAction::make('reject')->table($invitation))->assertNotified(__('admin.invitations.rejected'));
    expect($invitation->refresh()->status)->toBe(InvitationStatus::Rejected);
    Mail::assertNothingSent();

    $page->callAction(TestAction::make('send')->table($invitation))->assertNotified(__('admin.invitations.sent'));
    expect($invitation->refresh()->status)->toBe(InvitationStatus::Invited)->and($invitation->expires_at->isSameDay(now()->addDays(7)))->toBeTrue();
    Mail::assertSent(InvitationMail::class, fn (InvitationMail $mail) => $mail->hasTo('max@example.com'));
});

test('the operator deletes a request, and the address can ask again at once', function () {
    // Uses up the three requests that one address has per hour
    foreach (range(1, 3) as $ignored) {
        $this->post('/einladung-anfragen', requestData())->assertRedirect();
    }
    $this->post('/einladung-anfragen', requestData())->assertTooManyRequests();
    $this->post(confirmPath());

    adminPage()->callAction(TestAction::make('delete')->table(Invitation::sole()));
    expect(Invitation::count())->toBe(0);

    $this->post('/einladung-anfragen', requestData(['first_name' => 'Maxi']))->assertRedirect();
    $this->post(confirmPath())->assertOk();
    expect(Invitation::sole())->first_name->toBe('Maxi')->status->toBe(InvitationStatus::Pending);
    Mail::assertSent(InvitationRequestedMail::class, 2);
});

test('deleting stops a link that was already sent and keeps the account', function () {
    $sent = invitationPath();
    adminPage()->callAction(TestAction::make('delete')->table(Invitation::sole()));
    auth('admin')->logout();
    $this->get($sent)->assertNotFound();

    $user = User::factory()->create(['email' => 'max@example.com']);
    $accepted = tap(Invitation::create(requestData()))->forceFill(['status' => InvitationStatus::Accepted, 'decided_at' => now()]);
    $accepted->save();
    adminPage()->callAction(TestAction::make('delete')->table($accepted));
    expect(Invitation::count())->toBe(0)->and($user->fresh())->not->toBeNull();
});

test('the operator invites someone directly and sets who may register', function () {
    $page = adminPage();

    $page->callAction('invite', ['first_name' => 'Kim', 'email' => 'Kim@Example.com'])->assertNotified(__('admin.invitations.sent'));
    Mail::assertSent(InvitationMail::class, fn (InvitationMail $mail) => $mail->hasTo('kim@example.com'));

    $page->callAction('registration', ['mode' => 'invite', 'guide_url' => 'javascript:alert(1)'])->assertHasFormErrors(['guide_url'])->call('unmountAction');
    $page->callAction('registration', ['mode' => 'closed', 'operator' => 'Erika', 'operator_full_name' => 'Erika Mustermann', 'guide_url' => 'https://example.com/server'])->assertHasNoFormErrors()->assertActionHidden('invite');
    expect(app(Registration::class)->mode())->toBe(RegistrationMode::Closed)->and(app(Registration::class)->operator())->toBe('Erika')
        ->and(app(Registration::class)->operatorFullName())->toBe('Erika Mustermann');
    auth('admin')->logout();
    $this->get('/')->assertSee('href="https://example.com/server"', false);
});

test('if the mail cannot be sent the request stays open', function () {
    $invitation = Invitation::create(requestData());
    $page = adminPage();
    Mail::swap(new class
    {
        public function __call(string $method, array $arguments): never
        {
            throw new RuntimeException('Mail server down');
        }
    });

    $page->callAction(TestAction::make('send')->table($invitation))->assertNotified(__('admin.invitations.failed'));

    expect($invitation->refresh()->status)->toBe(InvitationStatus::Pending)->and($invitation->token_hash)->toBeNull();
});

test('a failing mail server does not lose a request', function () {
    Mail::swap(new class
    {
        public function __call(string $method, array $arguments): never
        {
            throw new RuntimeException('Mail server down');
        }
    });

    $this->post('/einladung-anfragen', requestData())->assertRedirect('/einladung-anfragen');
    expect(Invitation::count())->toBe(1);
});

test('requests disappear 30 days after the decision, open ones stay', function () {
    $invitations = app(InvitationService::class);
    Invitation::create(requestData());
    $invitations->reject(Invitation::create(requestData(['email' => 'moritz@example.com'])));
    $this->get('/up')->assertOk();

    $this->travel(29)->days();
    $this->get('/up')->assertOk();
    expect(Invitation::count())->toBe(2);

    $this->travel(2)->days();
    $this->get('/up')->assertOk();
    expect(Invitation::pluck('email')->all())->toBe(['max@example.com']);
});

test('the privacy policy covers requests only where there are any', function () {
    $pages = app(LegalPages::class);
    expect($pages->generate(LegalKind::Privacy)->body)->toContain('Einladung anfragen')->toContain('30 Tage nach unserer Entscheidung')->toContain('nach 7 Tagen');

    registration(RegistrationMode::Closed);
    expect($pages->outdated(LegalKind::Privacy))->toBeTrue()
        ->and($pages->generate(LegalKind::Privacy)->body)->not->toContain('Einladung anfragen');
});

test('the address in the mail comes from the configuration', function () {
    config(['app.url' => 'https://rudelplan.example.com']);
    invitationPath();

    expect(Mail::sent(InvitationMail::class)->last()->url)->toStartWith('https://rudelplan.example.com/zugang/');
});

test('names are readable in the plain text of the mails', function () {
    (new InvitationMail("D'Arcy", 'https://rudelplan.example.com/zugang/x'))->assertSeeInText("D'Arcy")->assertSeeInHtml("D'Arcy", escape: true);
    (new InvitationMail('<b>x</b>', 'https://rudelplan.example.com/zugang/x'))->assertDontSeeInHtml('<b>x</b>', false);
});
