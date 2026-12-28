<?php

use App\Filament\Auth\Login;
use App\Filament\Pages\SignInMethods;
use App\Mail\AdminLoginLinkMail;
use App\Models\Admin;
use App\Models\AdminLoginLink;
use App\Models\AdminPasskey;
use App\Models\User;
use App\Services\AdminAccountService;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

const ADMIN_SECRET = 'JBSWY3DPEHPK3PXP';
const ADMIN_PASSWORD = 'correct horse battery';

beforeEach(function () {
    config(['app.admin_email' => 'Admin@Example.com', 'app.url' => 'https://rudelplan.example.com']);
    Mail::fake();
    $this->withoutDefer();
    Filament::setCurrentPanel('admin');
});

function adminWithPassword(array $attributes = []): Admin
{
    $admin = Admin::factory()->create();
    $admin->forceFill([
        'username' => 'erika',
        'password' => ADMIN_PASSWORD,
        'app_authentication_secret' => ADMIN_SECRET,
        'app_authentication_recovery_codes' => [Hash::make('recovery-one')],
        ...$attributes,
    ])->save();

    return $admin;
}

function adminPath(string $url): string
{
    return (string) parse_url($url, PHP_URL_PATH);
}

/** What a browser sends, well-formed but signed by nobody */
function assertion(): array
{
    $encode = fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');

    return ['id' => $encode('unknown'), 'rawId' => $encode('unknown'), 'type' => 'public-key', 'response' => [
        'clientDataJSON' => $encode(json_encode(['type' => 'webauthn.get', 'challenge' => $encode('x'), 'origin' => 'https://rudelplan.example.com'])),
        'authenticatorData' => $encode(hash('sha256', 'rudelplan.example.com', true)."\x05\0\0\0\1"),
        'signature' => $encode('nobody'),
    ]];
}

// --- Link by e-mail ---

test('the first link creates the admin and signs in', function () {
    $this->post('/verwaltung/anmelden/link', ['email' => ' admin@EXAMPLE.com '])->assertRedirect('/verwaltung/anmelden');
    $url = Mail::sent(AdminLoginLinkMail::class)->sole()->url;
    expect($url)->toStartWith('https://rudelplan.example.com/verwaltung/anmelden/link/');

    // Opening the link alone does nothing: mail scanners do that too
    $this->get(adminPath($url))->assertOk()->assertSee(__('admin.confirm.button'));
    expect(Admin::count())->toBe(0);

    $session = session()->getId();
    $this->post(adminPath($url))->assertRedirect('/verwaltung');
    $this->assertAuthenticatedAs(Admin::sole(), 'admin');
    $this->assertGuest('web');
    expect(session()->getId())->not->toBe($session);
    $this->get('/verwaltung')->assertOk();
});

test('other addresses get the same answer but no link', function () {
    User::factory()->create(['email' => 'max@example.com']);
    $answers = collect(['admin@example.com', 'max@example.com', 'nobody@example.com'])->map(function (string $email) {
        $response = $this->post('/verwaltung/anmelden/link', ['email' => $email]);

        return [$response->status(), $response->headers->get('Location'), session('admin_link_sent'), session('errors')];
    });

    expect($answers->unique()->count())->toBe(1);
    Mail::assertSentCount(1);
});

test('nobody gets a link while ADMIN_EMAIL is empty', function () {
    config(['app.admin_email' => '']);
    $this->post('/verwaltung/anmelden/link', ['email' => 'admin@example.com'])->assertRedirect();

    Mail::assertNothingSent();
    $this->artisan('admin:link')->assertFailed();
});

test('a link works only once, for 15 minutes and until a newer one exists', function () {
    $accounts = app(AdminAccountService::class);
    $token = fn () => basename($accounts->createLink());

    $used = $token();
    expect(AdminLoginLink::sole()->token_hash)->toBe(hash('sha256', $used));
    expect($accounts->redeemLink($used))->not->toBeNull()->and($accounts->redeemLink($used))->toBeNull();

    $older = $token();
    $newer = $token();
    expect($accounts->redeemLink($older))->toBeNull();

    $this->travel(16)->minutes();
    expect($accounts->redeemLink($newer))->toBeNull();
    $this->post('/verwaltung/anmelden/link/'.$newer)->assertRedirect('/verwaltung/anmelden');
    $this->assertGuest('admin');
});

test('malformed and invented tokens are refused', function () {
    $this->get('/verwaltung/anmelden/link/'.str_repeat('g', 64))->assertNotFound();
    $this->post('/verwaltung/anmelden/link/abc')->assertNotFound();
    $this->post('/verwaltung/anmelden/link/'.str_repeat('0', 64))->assertRedirect('/verwaltung/anmelden');
    $this->assertGuest('admin');
});

test('a link sent before ADMIN_EMAIL changed is worthless, and the new admin replaces the old one', function () {
    $accounts = app(AdminAccountService::class);
    adminWithPassword();
    $old = basename($accounts->createLink());

    config(['app.admin_email' => 'max@example.com']);
    expect($accounts->redeemLink($old))->toBeNull();

    $accounts->redeemLink(basename($accounts->createLink()));
    expect(Admin::sole()->email)->toBe('max@example.com')->and(Admin::sole()->password)->toBeNull();
});

test('the command prints a working link', function () {
    $this->artisan('admin:link')->expectsOutputToContain('https://rudelplan.example.com/verwaltung/anmelden/link/')->assertSuccessful();
});

test('SQL injection in the link form and token changes nothing', function (string $payload) {
    Admin::factory()->create();

    $this->post('/verwaltung/anmelden/link', ['email' => $payload])->assertSessionHasErrors('email');
    $response = $this->post('/verwaltung/anmelden/link/'.rawurlencode($payload));
    expect($response->status())->toBe(404)->and($response->getContent())->not->toContain('SQLSTATE');
    $this->assertGuest('admin');
    expect(Admin::count())->toBe(1);
})->with('sql injections');

test('requesting and redeeming links is limited', function () {
    foreach (range(1, 6) as $i) {
        $this->post('/verwaltung/anmelden/link', ['email' => 'admin@example.com'])->assertRedirect();
    }
    $this->post('/verwaltung/anmelden/link', ['email' => 'admin@example.com'])->assertTooManyRequests();

    foreach (range(1, 10) as $i) {
        $this->post('/verwaltung/anmelden/link/'.str_repeat('0', 64))->assertRedirect();
    }
    $this->post('/verwaltung/anmelden/link/'.str_repeat('0', 64))->assertTooManyRequests();
});

// --- Username and password ---

test('username and password need the code of the app as well', function () {
    $admin = adminWithPassword();

    $login = Livewire::test(Login::class)
        ->fillForm(['username' => ' Erika ', 'password' => ADMIN_PASSWORD])
        ->call('authenticate')->assertHasNoErrors();
    $this->assertGuest('admin');

    $login->set('data.multiFactor.app.code', '000000')->call('authenticate')->assertHasErrors();
    $this->assertGuest('admin');

    $login->set('data.multiFactor.app.code', app(Google2FA::class)->getCurrentOtp(ADMIN_SECRET))
        ->call('authenticate')->assertHasNoErrors()->assertRedirect('/verwaltung');
    $this->assertAuthenticatedAs($admin, 'admin');
});

test('a recovery code works once instead of the app', function () {
    $admin = adminWithPassword();
    $signIn = fn () => Livewire::test(Login::class)
        ->fillForm(['username' => 'erika', 'password' => ADMIN_PASSWORD])->call('authenticate')
        ->set('data.multiFactor.app.useRecoveryCode', true)
        ->set('data.multiFactor.app.recoveryCode', 'recovery-one')
        ->call('authenticate');

    $signIn();
    $this->assertAuthenticatedAs($admin, 'admin');

    auth('admin')->logout();
    $signIn()->assertHasErrors();
    $this->assertGuest('admin');
});

test('without the app, or for someone else, the right password fails like a wrong one', function (array $attributes, string $adminEmail, string $password) {
    adminWithPassword($attributes);
    config(['app.admin_email' => $adminEmail]);

    Livewire::test(Login::class)->fillForm(['username' => 'erika', 'password' => $password])->call('authenticate')
        ->assertHasErrors(['data.username' => __('admin.login.failed')])
        ->assertSet('userUndertakingMultiFactorAuthentication', null);
    $this->assertGuest('admin');
})->with([
    'no app' => [['app_authentication_secret' => null], 'admin@example.com', ADMIN_PASSWORD],
    'no longer admin' => [[], 'max@example.com', ADMIN_PASSWORD],
    'wrong password' => [[], 'admin@example.com', 'wrong'],
]);

test('SQL injection in username and password does not sign in', function (string $payload) {
    adminWithPassword();

    Livewire::test(Login::class)->fillForm(['username' => $payload, 'password' => $payload])->call('authenticate')
        ->assertHasErrors(['data.username' => __('admin.login.failed')]);
    $this->assertGuest('admin');
    expect(Admin::count())->toBe(1);
})->with('sql injections');

test('guessing a password is limited per username, whatever address it comes from', function () {
    adminWithPassword();
    foreach (range(1, 20) as $i) {
        RateLimiter::hit('admin-password:'.hash('sha256', 'erika'), 3600);
    }

    Livewire::test(Login::class)->fillForm(['username' => 'erika', 'password' => ADMIN_PASSWORD])->call('authenticate')
        ->assertHasErrors(['data.username' => __('admin.login.throttled')]);
});

test('the admin sets a password, which stays useless until the app is connected', function () {
    $admin = Admin::factory()->create();
    $this->actingAs($admin, 'admin');

    Livewire::test(SignInMethods::class)
        ->callAction('setPassword', ['username' => 'x', 'password' => 'short', 'passwordConfirmation' => 'other'])
        ->assertHasFormErrors(['username', 'password']);

    Livewire::test(SignInMethods::class)
        ->callAction('setPassword', ['username' => ' Erika ', 'password' => ADMIN_PASSWORD, 'passwordConfirmation' => ADMIN_PASSWORD])
        ->assertHasNoFormErrors()
        ->assertSee(__('admin.password.app_missing'));

    $admin->refresh();
    expect($admin->username)->toBe('erika')->and(Hash::check(ADMIN_PASSWORD, $admin->password))->toBeTrue()->and($admin->canUsePassword())->toBeFalse();
});

test('removing the password also removes app and recovery codes', function () {
    $admin = adminWithPassword();
    $this->actingAs($admin, 'admin');

    Livewire::test(SignInMethods::class)->callAction('removePassword');

    expect($admin->refresh()->only(['username', 'password', 'app_authentication_secret', 'app_authentication_recovery_codes']))->each->toBeNull();
});

test('the secret of the app is stored encrypted', function () {
    adminWithPassword();

    expect(DB::table('admins')->value('app_authentication_secret'))->not->toContain(ADMIN_SECRET);
});

// --- Passkeys ---

test('an unknown passkey does not sign in', function () {
    $this->getJson('/verwaltung/anmelden/passkey')->assertOk()
        ->assertJsonPath('options.rpId', parse_url((string) config('passkeys.allowed_origins.0'), PHP_URL_HOST))
        ->assertJsonPath('options.userVerification', 'required');

    $this->postJson('/verwaltung/anmelden/passkey', ['credential' => assertion()])->assertUnprocessable();
    $this->postJson('/verwaltung/anmelden/passkey', ['credential' => "' OR 1=1 --"])->assertUnprocessable();
    $this->assertGuest('admin');
});

test('a valid passkey only signs in the current admin', function (string $adminEmail, bool $allowed) {
    $admin = Admin::factory()->create();
    $passkey = $admin->passkeys()->create(['name' => 'Handy', 'credential_id' => 'abc', 'credential' => []]);
    // The check of the signature itself is the package's job
    $this->mock(VerifyPasskey::class)->shouldReceive('__invoke')->andReturn($passkey);
    config(['app.admin_email' => $adminEmail]);

    $this->getJson('/verwaltung/anmelden/passkey')->assertOk();
    $response = $this->postJson('/verwaltung/anmelden/passkey', ['credential' => assertion()]);

    $allowed ? $response->assertOk()->assertJsonStructure(['redirect']) : $response->assertUnprocessable();
    expect(auth('admin')->check())->toBe($allowed);
})->with([['admin@example.com', true], ['max@example.com', false]]);

test('only the signed-in admin can add passkeys', function () {
    $this->getJson('/verwaltung/passkeys/neu')->assertUnauthorized();
    $this->postJson('/verwaltung/passkeys/neu', [])->assertUnauthorized();
    $this->actingAs(User::factory()->create(['email' => 'admin@example.com']))->getJson('/verwaltung/passkeys/neu')->assertUnauthorized();

    $this->actingAs(Admin::factory()->create(), 'admin')->getJson('/verwaltung/passkeys/neu')->assertOk()
        ->assertJsonPath('options.user.name', 'admin@example.com');
});

test('the admin can remove a passkey', function () {
    $admin = Admin::factory()->create();
    $passkey = $admin->passkeys()->create(['name' => 'Handy', 'credential_id' => 'abc', 'credential' => []]);
    $this->actingAs($admin, 'admin');

    Livewire::test(SignInMethods::class)->assertSee('Handy')->callAction('deletePasskey', arguments: ['passkey' => $passkey->id]);

    expect(AdminPasskey::count())->toBe(0);
});

test('the routes of the passkey package are not reachable', function () {
    $this->getJson('/passkeys/login/options')->assertNotFound();
    $this->getJson('/user/passkeys/options')->assertNotFound();
});
