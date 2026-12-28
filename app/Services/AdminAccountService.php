<?php

namespace App\Services;

use App\Mail\AdminLoginLinkMail;
use App\Models\Admin;
use App\Models\AdminLoginLink;
use App\Models\AdminPasskey;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sign-in to the admin area. ADMIN_EMAIL alone decides who the admin is; the account is
 * created with the first sign-in link, and passkeys and a password are added afterwards.
 */
class AdminAccountService
{
    public const MINUTES = 15;

    public function isAdminEmail(string $email): bool
    {
        $adminEmail = LoginCodeService::normalizeEmail(config('app.admin_email'));

        return $adminEmail !== '' && LoginCodeService::normalizeEmail($email) === $adminEmail;
    }

    /**
     * Sends a link after the response, so that the answer is the same for every address.
     */
    public function requestLink(string $email): void
    {
        defer(function () use ($email) {
            if (! $this->isAdminEmail($email)) {
                return;
            }

            try {
                Mail::to($email)->send(new AdminLoginLinkMail($this->createLink()));
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }

    /**
     * A new link replaces all older ones. The host always comes from APP_URL, never from the request.
     */
    public function createLink(): string
    {
        $token = bin2hex(random_bytes(32));

        DB::transaction(function () use ($token) {
            AdminLoginLink::query()->delete();
            AdminLoginLink::create([
                'email' => LoginCodeService::normalizeEmail(config('app.admin_email')),
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(self::MINUTES),
            ]);
        });

        return rtrim((string) config('app.url'), '/').route('admin.link', ['token' => $token], false);
    }

    /** The admin of a valid link, which is used up by this. Null if the link is wrong, used or expired. */
    public function redeemLink(string $token): ?Admin
    {
        return DB::transaction(function () use ($token) {
            $hash = hash('sha256', $token);

            // One statement, so that a double click cannot redeem the link twice
            $redeemed = AdminLoginLink::where('token_hash', $hash)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->update(['used_at' => now()]);

            $email = $redeemed === 1 ? AdminLoginLink::where('token_hash', $hash)->value('email') : null;

            if (! is_string($email) || ! $this->isAdminEmail($email)) {
                return null;
            }

            // After ADMIN_EMAIL has changed, the previous admin's passkeys and password must not stay behind
            Admin::where('email', '!=', $email)->delete();

            return Admin::unguarded(fn () => Admin::createOrFirst(['email' => $email]));
        });
    }

    public function signIn(Admin $admin, Session $session, string $method): void
    {
        Auth::guard('admin')->login($admin);
        $session->regenerate();
        $this->signedIn($admin, $method);
    }

    /** After every sign-in, whatever the method */
    public function signedIn(Admin $admin, string $method): void
    {
        AdminLoginLink::query()->delete();
        $this->record($admin, 'signed in', ['method' => $method]);
    }

    public function setPassword(Admin $admin, string $username, #[\SensitiveParameter] string $password): void
    {
        $admin->forceFill(['username' => $username, 'password' => $password])->save();
        $this->record($admin, 'password set');
    }

    public function removePassword(Admin $admin): void
    {
        $admin->forceFill([
            'username' => null,
            'password' => null,
            'app_authentication_secret' => null,
            'app_authentication_recovery_codes' => null,
        ])->save();
        $this->record($admin, 'password removed');
    }

    public function passkeyAdded(Admin $admin): void
    {
        $this->record($admin, 'passkey added');
    }

    public function removePasskey(Admin $admin, AdminPasskey $passkey): void
    {
        abort_unless($passkey->user_id === $admin->id, 403);
        $passkey->delete();
        $this->record($admin, 'passkey removed');
    }

    /**
     * @param  array<string, string>  $context
     */
    private function record(Admin $admin, string $event, array $context = []): void
    {
        Log::info('Admin '.$event, ['admin' => $admin->id, ...$context]);
    }
}
