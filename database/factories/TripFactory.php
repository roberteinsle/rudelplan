<?php

namespace Database\Factories;

use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $token = bin2hex(random_bytes(32));

        return [
            'name' => 'Hüttenwochenende',
            'location' => 'Musterdorf',
            'starts_on' => now()->addDays(10)->toDateString(),
            'ends_on' => now()->addDays(13)->toDateString(),
            'invite_token' => $token,
            'invite_token_hash' => hash('sha256', $token),
        ];
    }
}
