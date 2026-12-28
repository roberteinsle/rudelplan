<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'user_id' => User::factory(),
            'name' => fake()->unique()->firstName(),
            'joined_at' => now(),
        ];
    }

    public function organizer(): static
    {
        return $this->state(['is_organizer' => true]);
    }

    /** Entered by someone else, has not joined */
    public function unclaimed(): static
    {
        return $this->state(['user_id' => null, 'joined_at' => null]);
    }

    public function child(): static
    {
        return $this->unclaimed()->state(['is_child' => true, 'shares_costs' => false]);
    }
}
