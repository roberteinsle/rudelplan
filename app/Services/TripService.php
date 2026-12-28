<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TripService
{
    /** Longer trips would make the meal plan unusable */
    public const MAX_DAYS = 60;

    public function __construct(
        private readonly ActivityLog $log,
        private readonly InviteService $invites,
        private readonly MemberService $members,
    ) {}

    /**
     * @param  array{name: string, location?: ?string, starts_on: string, ends_on: string}  $data
     */
    public function create(User $user, array $data): Trip
    {
        return DB::transaction(function () use ($user, $data) {
            $trip = new Trip($data);
            $this->invites->assignToken($trip);
            $trip->save();

            $organizer = new Member(['name' => $user->name]);
            $organizer->forceFill([
                'trip_id' => $trip->id,
                'user_id' => $user->id,
                'is_organizer' => true,
                'joined_at' => now(),
            ])->save();

            $this->log->add($trip, $organizer, 'trip_created', $trip->name);

            return $trip;
        });
    }

    /**
     * @param  array{name: string, location?: ?string, starts_on: string, ends_on: string}  $data
     */
    public function update(Trip $trip, array $data, Member $by): void
    {
        DB::transaction(function () use ($trip, $data, $by) {
            $trip->update($data);
            $this->log->add($trip, $by, 'trip_updated', $trip->name);
        });
    }

    public function delete(Trip $trip): void
    {
        DB::transaction(function () use ($trip) {
            $users = User::whereIn('id', $trip->members()->whereNotNull('user_id')->select('user_id'))->get();
            $trip->delete();
            $users->each(fn (User $user) => $this->members->deleteUserWithoutAccess($user));
        });
    }
}
