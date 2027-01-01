<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'can_create_trips' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /** Joined through an invite link without an e-mail address */
    public function guest(): static
    {
        return $this->state(['email' => null, 'email_verified_at' => null, 'can_create_trips' => false]);
    }
}
