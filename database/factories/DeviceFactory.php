<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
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
            'device_identifier' => Str::uuid()->toString(),
            'device_name' => fake()->word(),
            'platform' => fake()->randomElement(['android', 'ios', 'web']),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'last_used_at' => now(),
            'revoked_at' => null,
            'revoked_reason' => null,
        ];
    }

    /**
     * Indicate that the device has been revoked.
     */
    public function revoked(): static
    {
        return $this->state(fn (array $attributes) => [
            'revoked_at' => now(),
            'revoked_reason' => 'user_revoked',
        ]);
    }
}
