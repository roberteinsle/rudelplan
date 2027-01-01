<?php

use App\Enums\RegistrationMode;
use App\Models\Member;
use App\Models\Party;
use App\Models\Trip;
use App\Models\User;
use App\Services\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->withoutVite();
        // Livewire remembers across tests that the admin area used it and would add its scripts to other pages
        Livewire::flushState();
    })
    ->in('Feature');

function registration(RegistrationMode $mode, ?string $operator = null): void
{
    app(Registration::class)->save($mode, $operator);
}

/** A trip with its organizer */
function trip(array $attributes = []): Trip
{
    $trip = Trip::factory()->create($attributes);
    Member::factory()->organizer()->for($trip)->for(User::factory()->create(['name' => 'Erika']))->create(['name' => 'Erika']);

    return $trip;
}

function organizer(Trip $trip): Member
{
    return $trip->members()->where('is_organizer', true)->firstOrFail();
}

/** Someone who has joined the trip */
function member(Trip $trip, string $name, array $attributes = []): Member
{
    return Member::factory()->for($trip)->for(User::factory()->create(['name' => $name]))->create(['name' => $name, ...$attributes]);
}

function together(Member ...$members): void
{
    $party = (new Party)->forceFill(['trip_id' => $members[0]->trip_id]);
    $party->save();

    foreach ($members as $member) {
        $member->forceFill(['party_id' => $party->id])->save();
    }
}

dataset('sql injections', [
    "' OR '1'='1",
    "' OR 1=1 --",
    "admin'--",
    "'; DROP TABLE users; --",
    '" OR ""="',
    "1' UNION SELECT NULL--",
    '%27%20OR%20%271%27%3D%271',
]);
