<?php

namespace App\Services;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AccountService
{
    public function __construct(
        private readonly MemberService $members,
        private readonly Registration $registration,
    ) {}

    /**
     * The user of an address that was just confirmed with a code. Null if there is none and
     * none may be created: no name is known, or registration is not open.
     */
    public function findOrCreate(string $email, ?string $name): ?User
    {
        $user = User::where('email', $email)->first();

        if ($user !== null || $name === null || ! $this->registration->isOpen()) {
            return $user;
        }

        return $this->create($email, $name);
    }

    /** For a redeemed invitation. The link was sent to this address, so it counts as confirmed. */
    public function createInvited(string $email, string $name): User
    {
        return User::where('email', $email)->first() ?? $this->create($email, $name);
    }

    /**
     * Adds a confirmed address to someone who joined without one. If the address already belongs to
     * another account of the same person, the trips move there. Returns the account to continue with.
     */
    public function attachEmail(User $user, string $email): User
    {
        return DB::transaction(function () use ($user, $email) {
            $existing = User::where('email', $email)->whereKeyNot($user->id)->lockForUpdate()->first();

            if ($existing === null) {
                $user->forceFill(['email' => $email, 'email_verified_at' => now()])->save();

                return $user;
            }

            // Accounts with their own address stay separate
            if ($user->email !== null) {
                return $user;
            }

            $trips = $existing->members()->pluck('trip_id');

            // Where the person takes part twice, the second entry becomes a free name again
            $user->members()->whereIn('trip_id', $trips)->update(['user_id' => null, 'joined_at' => null]);
            $user->members()->update(['user_id' => $existing->id]);
            $existing->forceFill(['can_create_trips' => $existing->can_create_trips || $user->can_create_trips])->save();
            $user->delete();

            return $existing;
        });
    }

    /**
     * @return Collection<int, Trip>
     */
    public function organizedTrips(User $user): Collection
    {
        return $user->members()->where('is_organizer', true)->with('trip')->get()->toBase()->map(fn ($member) => $member->trip);
    }

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            foreach ($user->members()->with('trip')->get() as $member) {
                $this->members->remove($member, null, 'left');
            }

            User::whereKey($user->id)->delete();
        });
    }

    private function create(string $email, string $name): User
    {
        return User::unguarded(fn () => User::createOrFirst(['email' => $email], ['name' => $name, 'email_verified_at' => now(), 'can_create_trips' => true]));
    }
}
