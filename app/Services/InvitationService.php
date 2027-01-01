<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Enums\RegistrationMode;
use App\Mail\InvitationConfirmMail;
use App\Mail\InvitationMail;
use App\Mail\InvitationReceivedMail;
use App\Mail\InvitationRequestedMail;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * People ask for an account, the operator invites or rejects them. The link goes to the given address,
 * works once and for a few days. Not to be confused with InviteService, which handles the links of trips.
 */
class InvitationService
{
    /** The links to confirm an address and to accept an invitation. Requests that nobody confirms are deleted after that. */
    public const DAYS = 7;

    /** Requests are deleted this many days after the decision */
    public const KEEP_DAYS = 30;

    public function __construct(
        private readonly Registration $registration,
        private readonly AccountService $accounts,
    ) {}

    /**
     * Stores the request and asks to confirm the address. The operator hears of it only after that.
     *
     * @param  array{first_name: string, last_name: string, email: string, phone?: ?string, message: string}  $data
     */
    public function request(array $data): void
    {
        $this->prune();

        // Asking again while the operator still decides neither adds a second entry nor overwrites the first one
        $pending = Invitation::where('email', $data['email'])->where('status', InvitationStatus::Pending)->first();

        if ($pending !== null) {
            $this->mailLater($pending->email, $this->receivedMail($pending));

            return;
        }

        $token = bin2hex(random_bytes(32));

        DB::transaction(function () use ($data, $token) {
            Invitation::where('email', $data['email'])->where('status', InvitationStatus::Unconfirmed)->delete();
            (new Invitation($data))->forceFill([
                'status' => InvitationStatus::Unconfirmed,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(self::DAYS),
            ])->save();
        });

        $this->mailLater($data['email'], new InvitationConfirmMail($this->url('invitation.confirm', $token)));
    }

    public function findUnconfirmed(string $token): ?Invitation
    {
        return $this->valid($token, InvitationStatus::Unconfirmed)->first();
    }

    /** Uses up the link. From now on the operator sees the request. */
    public function confirm(string $token): bool
    {
        $invitation = $this->findUnconfirmed($token);

        // One statement, so that a double click does not send the mails twice
        $confirmed = $this->valid($token, InvitationStatus::Unconfirmed)
            ->update(['status' => InvitationStatus::Pending, 'token_hash' => null, 'expires_at' => null]);

        if ($invitation === null || $confirmed !== 1) {
            return false;
        }

        $admin = LoginCodeService::normalizeEmail(config('app.admin_email'));

        if ($admin !== '') {
            $this->mailLater($admin, new InvitationRequestedMail($invitation->fullName()));
        }

        $this->mailLater($invitation->email, $this->receivedMail($invitation));

        return true;
    }

    /**
     * The operator invites someone who did not ask for it.
     *
     * @param  array{first_name: string, last_name?: ?string, email: string}  $data
     */
    public function invite(array $data): Invitation
    {
        return DB::transaction(function () use ($data) {
            $invitation = Invitation::create($data);
            $this->send($invitation);

            return $invitation;
        });
    }

    /**
     * Sends a new link, an older one stops working. If the mail cannot be sent, nothing changes and the error is passed on.
     */
    public function send(Invitation $invitation): void
    {
        DB::transaction(function () use ($invitation) {
            $current = Invitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();
            abort_if(in_array($current->status, [InvitationStatus::Accepted, InvitationStatus::Unconfirmed], true), 409);

            $token = bin2hex(random_bytes(32));
            $invitation->forceFill([
                'status' => InvitationStatus::Invited,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(self::DAYS),
                'decided_at' => now(),
            ])->save();

            Mail::to($invitation->email)->send(new InvitationMail($invitation->first_name, $this->url('invitation.show', $token)));
        });
    }

    /** Also takes back an invitation that was already sent */
    public function reject(Invitation $invitation): void
    {
        Invitation::whereKey($invitation->id)->whereIn('status', [InvitationStatus::Pending, InvitationStatus::Invited])->update([
            'status' => InvitationStatus::Rejected,
            'token_hash' => null,
            'expires_at' => null,
            'decided_at' => now(),
        ]);
        $invitation->refresh();
    }

    /** Frees the address for a new request at once. A link that was already sent stops working, an account stays. */
    public function delete(Invitation $invitation): void
    {
        $invitation->delete();
        // The throttle middleware stores the limit per address under this key
        RateLimiter::clear(md5('invitation-request'.self::limitKey($invitation->email)));
    }

    /** The limit for requests per address, see AppServiceProvider */
    public static function limitKey(string $email): string
    {
        return 'email:'.hash('sha256', $email);
    }

    public function find(string $token): ?Invitation
    {
        return $this->valid($token)->first();
    }

    /**
     * Uses up the link. Whoever is signed in gets the right to create trips, everyone else a new account.
     * An account that already exists is not signed in: this link lives much longer than a sign-in code.
     *
     * @return ?array{user: User, signIn: bool} null if the link is wrong, used or expired
     */
    public function redeem(string $token, ?User $current, string $name): ?array
    {
        return DB::transaction(function () use ($token, $current, $name) {
            $invitation = $this->find($token);

            // One statement, so that a double click cannot redeem the link twice
            $redeemed = $this->valid($token)->update(['status' => InvitationStatus::Accepted, 'token_hash' => null, 'expires_at' => null]);

            if ($invitation === null || $redeemed !== 1) {
                return null;
            }

            $user = $current ?? $this->accounts->createInvited($invitation->email, $name);
            $user->forceFill(['can_create_trips' => true])->save();

            return ['user' => $user, 'signIn' => $current === null && $user->wasRecentlyCreated];
        });
    }

    /** There is no scheduler, so the health check of the container calls this */
    public function pruneDaily(): void
    {
        rescue(fn () => Cache::add('invitations-pruned', true, now()->addDay()) && $this->prune());
    }

    public function prune(): int
    {
        return Invitation::where('decided_at', '<', now()->subDays(self::KEEP_DAYS))
            ->orWhere(fn (Builder $query) => $query->where('status', InvitationStatus::Unconfirmed)->where('expires_at', '<', now()))
            ->delete();
    }

    /** After the response, so that the answer is the same for every address. Each mail fails on its own. */
    private function mailLater(string $email, Mailable $mail): void
    {
        defer(function () use ($email, $mail) {
            try {
                Mail::to($email)->send($mail);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }

    private function receivedMail(Invitation $invitation): InvitationReceivedMail
    {
        return new InvitationReceivedMail($invitation->first_name, $this->registration->operatorFullName());
    }

    /** The host always comes from APP_URL, never from the request */
    private function url(string $route, string $token): string
    {
        return rtrim((string) config('app.url'), '/').route($route, ['token' => $token], false);
    }

    /** @return Builder<Invitation> */
    private function valid(string $token, InvitationStatus $status = InvitationStatus::Invited): Builder
    {
        return Invitation::where('token_hash', hash('sha256', $token))
            ->where('status', $status)
            ->where('expires_at', '>', now())
            ->when($this->registration->mode() === RegistrationMode::Closed, fn (Builder $query) => $query->whereRaw('false'));
    }
}
