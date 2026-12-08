<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RefreshToken>
 */
class RefreshTokenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'device_id' => function (array $attributes) {
                return Device::factory()->create(['user_id' => $attributes['user_id']])->id;
            },
            'token_hash' => hash('sha256', Str::random(64)),
            'expires_at' => now()->addDays(30),
            'revoked_at' => null,
            'revoked_reason' => null,
            'replaced_by_token_hash' => null,
        ];
    }

    /**
     * Indicate that the refresh token has been revoked.
     */
    public function revoked(): static
    {
        return $this->state(fn (array $attributes) => [
            'revoked_at' => now(),
            'revoked_reason' => 'rotated',
        ]);
    }
}
