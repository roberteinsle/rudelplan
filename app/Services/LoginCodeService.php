<?php

namespace App\Services;

use App\Mail\LoginCodeMail;
use App\Models\LoginCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Six-digit codes sent by e-mail. Only a keyed hash is stored, a code works once,
 * for 15 minutes and for a few attempts.
 */
class LoginCodeService
{
    public const MINUTES = 15;

    public const MAX_ATTEMPTS = 5;

    /**
     * Sends a code after the response, so that the answer is the same for known and unknown addresses.
     */
    public function request(string $email, bool $onlyExistingUsers): void
    {
        defer(function () use ($email, $onlyExistingUsers) {
            if ($onlyExistingUsers && ! User::where('email', $email)->exists()) {
                return;
            }

            try {
                Mail::to($email)->send(new LoginCodeMail($this->create($email)));
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }

    /**
     * Replaces all older codes of this address.
     */
    public function create(string $email): string
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($email, $code) {
            LoginCode::where('email', $email)->orWhere('expires_at', '<', now()->subDay())->delete();
            LoginCode::create([
                'email' => $email,
                'code_hash' => $this->hash($email, $code),
                'expires_at' => now()->addMinutes(self::MINUTES),
            ]);
        });

        return $code;
    }

    public function redeem(string $email, string $code): bool
    {
        if (preg_match('/^\d{6}$/D', $code) !== 1) {
            return false;
        }

        return DB::transaction(function () use ($email, $code) {
            // The lock lets two simultaneous attempts count one after the other
            $entry = LoginCode::where('email', $email)->latest('id')->lockForUpdate()->first();

            if ($entry === null || $entry->used_at !== null || $entry->expires_at->isPast() || $entry->attempts >= self::MAX_ATTEMPTS) {
                return false;
            }

            if (! hash_equals($entry->code_hash, $this->hash($email, $code))) {
                $entry->increment('attempts');

                return false;
            }

            $entry->forceFill(['used_at' => now()])->save();

            return true;
        });
    }

    public static function normalizeEmail(mixed $email): string
    {
        return is_string($email) ? Str::lower(trim($email)) : '';
    }

    private function hash(string $email, string $code): string
    {
        // Keyed, because a plain hash of six digits could be reversed by trying all of them
        return hash_hmac('sha256', $email.'|'.$code, (string) config('app.key'));
    }
}
