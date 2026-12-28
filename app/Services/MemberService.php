<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Party;
use App\Models\Trip;
use App\Models\User;
use App\Modules\TripModuleRegistry;
use App\Support\Names;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberService
{
    public const MAX_MEMBERS = 60;

    public function __construct(
        private readonly ActivityLog $log,
        private readonly TripModuleRegistry $modules,
    ) {}

    /**
     * Adds a person, couple or family that has not joined yet.
     *
     * @param  list<string>  $adults
     * @param  list<string>  $children
     */
    public function addGroup(Trip $trip, array $adults, array $children, Member $by): void
    {
        DB::transaction(function () use ($trip, $adults, $children, $by) {
            Trip::whereKey($trip->id)->lockForUpdate()->first();
            $this->assertNamesFree($trip, $adults, 'adults');
            $this->assertNamesFree($trip, $children, 'children', $adults);

            $party = count($adults) + count($children) > 1 ? $this->newParty($trip) : null;

            foreach ($adults as $name) {
                $this->addMember($trip, $name, $party);
            }
            foreach ($children as $name) {
                $this->addMember($trip, $name, $party, isChild: true);
            }

            $this->log->add($trip, $by, 'people_added', Names::join([...$adults, ...$children]));
        });
    }

    /**
     * @param  list<string>  $children
     */
    public function addChildren(Trip $trip, Member $parent, array $children): void
    {
        DB::transaction(function () use ($trip, $parent, $children) {
            Trip::whereKey($trip->id)->lockForUpdate()->first();
            $this->assertNamesFree($trip, $children, 'children');
            $party = $this->partyOf($trip, $parent);

            foreach ($children as $name) {
                $this->addMember($trip, $name, $party, isChild: true);
            }

            $this->log->add($trip, $parent, 'people_added', Names::join($children));
        });
    }

    /**
     * Joins the couple or family of another person, or forms a new one with them.
     */
    public function joinGroup(Trip $trip, Member $member, int $withMemberId): void
    {
        $other = $trip->activeMembers()->whereKey($withMemberId)->whereKeyNot($member->id)->first()
            ?? throw ValidationException::withMessages(['with' => __('members.group_unknown')]);

        if ($other->party_id !== null && $other->party_id === $member->party_id) {
            return;
        }

        $old = $member->party_id;
        $member->forceFill(['party_id' => $this->partyOf($trip, $other)->id])->save();
        $this->dissolveIfAlone($old);
        $trip->unsetRelation('activeMembers');
    }

    /**
     * @param  array{name: string, shares_costs?: bool, with?: ?int}  $data  "with" is a member of the couple or family, null means alone
     */
    public function update(Trip $trip, Member $member, array $data, Member $by): void
    {
        DB::transaction(function () use ($trip, $member, $data, $by) {
            Trip::whereKey($trip->id)->lockForUpdate()->first();

            if (mb_strtolower($data['name']) !== mb_strtolower($member->name)) {
                $this->assertNamesFree($trip, [$data['name']], 'name');
            }

            $member->name = $data['name'];

            // Adults always share the costs
            if (($member->is_child || $member->removed_at !== null) && array_key_exists('shares_costs', $data)) {
                $member->shares_costs = $data['shares_costs'];
            }

            $member->save();

            if ($member->removed_at === null && array_key_exists('with', $data)) {
                if ($data['with'] !== null) {
                    $this->joinGroup($trip, $member, $data['with']);
                } elseif ($member->party_id !== null) {
                    $old = $member->party_id;
                    $member->forceFill(['party_id' => null])->save();
                    $this->dissolveIfAlone($old);
                }
            }

            $this->log->add($trip, $by, 'member_updated', $member->name);
        });
    }

    /**
     * @param  list<string>  $options
     */
    public function updateDiet(Trip $trip, Member $member, array $options, ?string $note, Member $by): void
    {
        DB::transaction(function () use ($trip, $member, $options, $note, $by) {
            $member->forceFill([
                'diet' => $options === [] ? null : $options,
                'diet_note' => $note,
            ])->save();

            // Only that something changed, never what
            $this->log->add($trip, $by, 'diet_updated', $member->name);
        });
    }

    /**
     * Takes someone off the trip. Whoever still appears in the costs stays there as a former member.
     */
    public function remove(Member $member, ?Member $by, string $type = 'member_removed'): void
    {
        DB::transaction(function () use ($member, $by, $type) {
            $trip = $member->trip;
            $user = $member->user;
            $party = $member->party_id;
            $keep = $this->modules->keepsMember($member);

            if ($keep) {
                $this->modules->memberRemoved($member);
                $member->forceFill([
                    'user_id' => null,
                    'party_id' => null,
                    'diet' => null,
                    'diet_note' => null,
                    'removed_at' => now(),
                ])->save();
            } else {
                $member->delete();
            }

            $this->dissolveIfAlone($party);
            $trip->unsetRelation('activeMembers');
            $this->log->add($trip, $by, $type, $member->name);

            if ($user !== null) {
                $this->deleteUserWithoutAccess($user);
            }
        });
    }

    /**
     * Frees the name so that the person can pick it again through the invite link, for example on a new phone.
     */
    public function releaseAccess(Trip $trip, Member $member, Member $by): void
    {
        DB::transaction(function () use ($trip, $member, $by) {
            $user = $member->user;
            $member->forceFill(['user_id' => null, 'joined_at' => null])->save();
            $this->log->add($trip, $by, 'access_released', $member->name);

            if ($user !== null) {
                $this->deleteUserWithoutAccess($user);
            }
        });
    }

    /**
     * Without an e-mail address and without a trip nobody could ever use the account again.
     */
    public function deleteUserWithoutAccess(User $user): void
    {
        if ($user->email === null && ! $user->members()->exists()) {
            $user->delete();
        }
    }

    /**
     * @param  list<string>  $names
     * @param  list<string>  $alsoTaken
     */
    public function assertNamesFree(Trip $trip, array $names, string $field, array $alsoTaken = []): void
    {
        $existing = $trip->activeMembers()->pluck('name')->all();

        if (count($existing) + count($alsoTaken) + count($names) > self::MAX_MEMBERS) {
            throw ValidationException::withMessages([$field => __('members.too_many', ['max' => self::MAX_MEMBERS])]);
        }

        $taken = array_map(mb_strtolower(...), [...$existing, ...$alsoTaken]);

        foreach ($names as $name) {
            if (in_array(mb_strtolower($name), $taken, true)) {
                throw ValidationException::withMessages([$field => __('members.name_exists', ['name' => $name])]);
            }
            $taken[] = mb_strtolower($name);
        }
    }

    private function addMember(Trip $trip, string $name, ?Party $party, bool $isChild = false): void
    {
        // Children take part for free unless someone changes that
        $member = new Member(['name' => $name, 'is_child' => $isChild, 'shares_costs' => ! $isChild]);
        $member->forceFill(['trip_id' => $trip->id, 'party_id' => $party?->id])->save();
        $trip->unsetRelation('activeMembers');
    }

    private function partyOf(Trip $trip, Member $member): Party
    {
        if ($member->party_id !== null) {
            return Party::findOrFail($member->party_id);
        }

        $party = $this->newParty($trip);
        $member->forceFill(['party_id' => $party->id])->save();

        return $party;
    }

    private function newParty(Trip $trip): Party
    {
        $party = (new Party)->forceFill(['trip_id' => $trip->id]);
        $party->save();

        return $party;
    }

    private function dissolveIfAlone(?int $partyId): void
    {
        if ($partyId !== null && Member::where('party_id', $partyId)->count() < 2) {
            // members.party_id is set to null by the database
            Party::whereKey($partyId)->delete();
        }
    }
}
