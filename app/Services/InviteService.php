<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InviteService
{
    public function __construct(
        private readonly ActivityLog $log,
        private readonly MemberService $members,
        private readonly Registration $registration,
    ) {}

    public function find(string $token): ?Trip
    {
        return Trip::where('invite_token_hash', hash('sha256', $token))->where('invite_enabled', true)->first();
    }

    public function assignToken(Trip $trip): void
    {
        $token = bin2hex(random_bytes(32));
        $trip->forceFill(['invite_token' => $token, 'invite_token_hash' => hash('sha256', $token)]);
    }

    /**
     * The old link stops working at once.
     */
    public function renew(Trip $trip, Member $by): void
    {
        DB::transaction(function () use ($trip, $by) {
            $this->assignToken($trip);
            $trip->forceFill(['invite_enabled' => true])->save();
            $this->log->add($trip, $by, 'invite_renewed');
        });
    }

    public function setEnabled(Trip $trip, bool $enabled, Member $by): void
    {
        DB::transaction(function () use ($trip, $enabled, $by) {
            $trip->forceFill(['invite_enabled' => $enabled])->save();
            $this->log->add($trip, $by, $enabled ? 'invite_enabled' : 'invite_disabled');
        });
    }

    /**
     * Takes over a name that is already on the list or adds a new person.
     *
     * @param  list<string>  $children
     */
    public function join(Trip $trip, ?User $user, ?int $memberId, ?string $name, ?int $withMemberId, array $children = []): Member
    {
        return DB::transaction(function () use ($trip, $user, $memberId, $name, $withMemberId, $children) {
            // Two people must not take the same name at the same time
            Trip::whereKey($trip->id)->lockForUpdate()->first();

            if ($user !== null && $existing = $trip->activeMembers()->where('user_id', $user->id)->first()) {
                return $existing;
            }

            $free = $trip->activeMembers()->whereNull('user_id')->where('is_child', false);

            if ($memberId !== null) {
                $member = $free->whereKey($memberId)->first()
                    ?? throw ValidationException::withMessages(['member' => __('invite.name_taken')]);
            } else {
                // Typing a name that is on the list means the same person
                $member = $free->whereRaw('lower(name) = ?', [mb_strtolower((string) $name)])->first();

                if ($member === null) {
                    $this->members->assertNamesFree($trip, [(string) $name], 'name');
                    $member = new Member(['name' => $name]);
                    $member->forceFill(['trip_id' => $trip->id]);
                }
            }

            if ($user === null) {
                $user = User::create(['name' => $member->name]);
                // Keeps this right when the operator closes an open registration later
                $user->forceFill(['can_create_trips' => $this->registration->isOpen()])->save();
            }

            $member->forceFill(['user_id' => $user->id, 'joined_at' => now()])->save();
            $trip->unsetRelation('activeMembers');

            if ($withMemberId !== null) {
                $this->members->joinGroup($trip, $member, $withMemberId);
            }

            if ($children !== []) {
                $this->members->addChildren($trip, $member, $children);
            }

            $this->log->add($trip, $member, 'joined');

            return $member;
        });
    }
}
