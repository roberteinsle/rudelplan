<?php

use App\Enums\RegistrationMode;
use App\Mail\LoginCodeMail;
use App\Models\LoginCode;
use App\Models\User;
use App\Services\LoginCodeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->withoutDefer();
    registration(RegistrationMode::Open);
});

function sentCode(string $email): string
{
    return Mail::sent(LoginCodeMail::class, fn (LoginCodeMail $mail) => $mail->hasTo($email))->last()->code;
}

test('new people sign up with name, e-mail address and code', function () {
    $this->post('/starten', ['name' => 'Erika', 'email' => ' Erika@Example.com '])->assertRedirect('/anmelden/code');
    $this->get('/anmelden/code')->assertOk()->assertSee('erika@example.com');

    $code = sentCode('erika@example.com');
    $this->post('/anmelden/code', ['code' => substr($code, 0, 3).' '.substr($code, 3)])->assertRedirect('/reisen/neu');

    $user = User::sole();
    expect($user->name)->toBe('Erika')->and($user->email)->toBe('erika@example.com')->and($user->email_verified_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user);
    $this->get('/reisen/neu')->assertSee(__('auth.step', ['step' => 3, 'of' => 3]));
    $this->get('/reisen/neu')->assertDontSee(__('auth.step', ['step' => 3, 'of' => 3]));
});

test('existing people sign in and keep their name', function (string $path) {
    $user = User::factory()->create(['name' => 'Erika', 'email' => 'erika@example.com']);

    $this->post($path, ['name' => 'Somebody', 'email' => 'erika@example.com']);
    $this->post('/anmelden/code', ['code' => sentCode('erika@example.com')])->assertRedirect();

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->name)->toBe('Erika');
})->with(['/anmelden', '/starten']);

test('people stay signed in through the remember cookie although there are no passwords', function () {
    $user = User::factory()->guest()->create();
    Auth::login($user, remember: true);
    $name = Auth::guard('web')->getRecallerName();
    $value = app('cookie')->queued($name)->getValue();

    Auth::forgetGuards();
    $this->flushSession();

    $this->withCookie($name, $value)->get('/reisen')->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('known and unknown addresses get the same answer', function () {
    User::factory()->create(['email' => 'erika@example.com']);

    $pages = collect(['erika@example.com', 'max@example.com'])->map(function (string $email) {
        $this->flushSession();
        $this->post('/anmelden', ['email' => $email])->assertRedirect('/anmelden/code');

        return str_replace($email, '', preg_replace('/name="_token" value="[^"]+"/', '', $this->get('/anmelden/code')->getContent()));
    });

    expect($pages[0])->toBe($pages[1]);
    Mail::assertSentCount(1);
    Mail::assertNotSent(LoginCodeMail::class, fn (LoginCodeMail $mail) => $mail->hasTo('max@example.com'));
});

test('the code is only stored as a keyed hash', function () {
    $code = app(LoginCodeService::class)->create('erika@example.com');

    expect(LoginCode::sole()->code_hash)->not->toContain($code)->not->toBe(hash('sha256', $code));
});

test('a code works only once', function () {
    $codes = app(LoginCodeService::class);
    $code = $codes->create('erika@example.com');

    expect($codes->redeem('erika@example.com', $code))->toBeTrue()
        ->and($codes->redeem('erika@example.com', $code))->toBeFalse();
});

test('a code expires', function () {
    $codes = app(LoginCodeService::class);
    $code = $codes->create('erika@example.com');
    $this->travel(16)->minutes();

    expect($codes->redeem('erika@example.com', $code))->toBeFalse();
});

test('a new code replaces the old one', function () {
    $codes = app(LoginCodeService::class);
    $old = $codes->create('erika@example.com');
    do {
        $new = $codes->create('erika@example.com');
    } while ($new === $old);

    expect($codes->redeem('erika@example.com', $old))->toBeFalse()
        ->and($codes->redeem('erika@example.com', $new))->toBeTrue();
});

test('a code belongs to one address', function () {
    $codes = app(LoginCodeService::class);

    expect($codes->redeem('max@example.com', $codes->create('erika@example.com')))->toBeFalse();
});

test('after a few wrong attempts even the right code is refused', function () {
    $codes = app(LoginCodeService::class);
    $code = $codes->create('erika@example.com');
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, LoginCodeService::MAX_ATTEMPTS) as $ignored) {
        expect($codes->redeem('erika@example.com', $wrong))->toBeFalse();
    }

    expect($codes->redeem('erika@example.com', $code))->toBeFalse();
});

test('SQL in the e-mail field neither signs in nor fails', function (string $payload) {
    User::factory()->create(['email' => 'erika@example.com']);

    foreach (['/anmelden', '/starten'] as $path) {
        $this->from($path)->post($path, ['name' => 'Erika', 'email' => $payload])
            ->assertRedirect($path)->assertSessionHasErrors('email');
    }

    $this->assertGuest();
    Mail::assertNothingSent();
})->with('sql injections');

test('SQL in the code field neither signs in nor fails', function (string $payload) {
    User::factory()->create(['email' => 'erika@example.com']);
    $this->post('/anmelden', ['email' => 'erika@example.com']);

    $this->from('/anmelden/code')->post('/anmelden/code', ['code' => $payload])
        ->assertRedirect('/anmelden/code')->assertSessionHasErrors('code');

    $this->assertGuest();
})->with('sql injections');

test('malformed input is refused without an error page', function (mixed $email, mixed $code) {
    $this->post('/anmelden', ['email' => $email])->assertSessionHasErrors('email');
    $this->withSession(['login' => ['email' => 'erika@example.com']])
        ->post('/anmelden/code', ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
})->with([[['a'], ['1']], ['', ''], ['x@', '12345'], [str_repeat('a', 300).'@example.com', '1234567']]);

test('requesting codes is limited per address', function () {
    foreach (range(1, 6) as $ignored) {
        $this->post('/anmelden', ['email' => 'erika@example.com'])->assertRedirect();
    }

    $this->post('/anmelden', ['email' => 'erika@example.com'])->assertTooManyRequests()->assertSee('Zu viele Versuche');
    $this->post('/anmelden', ['email' => 'max@example.com'])->assertRedirect();
});

test('resending cannot dodge the limit with another address in the form', function () {
    $this->post('/anmelden', ['email' => 'erika@example.com']);

    foreach (range(1, 5) as $number) {
        $this->post('/anmelden/code/neu', ['email' => "x$number@example.com"])->assertRedirect();
    }

    $this->post('/anmelden/code/neu', ['email' => 'x6@example.com'])->assertTooManyRequests();
});

test('redeeming codes is limited', function () {
    $this->withSession(['login' => ['email' => 'erika@example.com']]);

    foreach (range(1, 10) as $ignored) {
        $this->post('/anmelden/code', ['code' => '123456'])->assertRedirect();
    }

    $this->post('/anmelden/code', ['code' => '123456'])->assertTooManyRequests();
});

test('a redirect address in the request is ignored', function () {
    $user = User::factory()->create(['email' => 'erika@example.com']);
    $this->post('/anmelden?next=https://evil.example&redirect=//evil.example', ['email' => $user->email]);

    $this->post('/anmelden/code?next=https://evil.example', ['code' => sentCode($user->email), 'redirect' => 'https://evil.example'])
        ->assertRedirect('/reisen/neu');
});

test('the session gets a new id when signing in', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    $this->post('/anmelden', ['email' => 'erika@example.com']);
    $before = session()->getId();

    $this->post('/anmelden/code', ['code' => sentCode('erika@example.com')]);

    expect(session()->getId())->not->toBe($before);
});

test('signing out works', function () {
    $this->actingAs(User::factory()->create())->post('/abmelden')->assertRedirect('/');
    $this->assertGuest();
});

test('a failing mail server is reported but shows no error', function () {
    Mail::swap(new class
    {
        public function __call(string $method, array $arguments): never
        {
            throw new RuntimeException('Mail server down');
        }
    });

    $this->post('/starten', ['name' => 'Erika', 'email' => 'erika@example.com'])->assertRedirect('/anmelden/code');
});

test('the mail contains the code', function () {
    $mail = new LoginCodeMail('012345');

    $mail->assertHasSubject('012345 ist dein Code für '.config('app.name'));
    $mail->assertSeeInHtml('012345');
    $mail->assertSeeInText('012345');
});
