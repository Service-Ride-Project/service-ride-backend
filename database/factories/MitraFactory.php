<?php

namespace Database\Factories;

use App\Enums\MitraStatus;
use App\Models\Mitra;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mitra>
 */
class MitraFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_name' => fake()->company(),
            'phone_number' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'province_id' => fake()->numberBetween(11, 36),
            'city_id' => fake()->numberBetween(1101, 9999),
            'latitude' => fake()->latitude(-8.5, -6.0),
            'longitude' => fake()->longitude(105.0, 115.0),
            'opening_time' => '08:00:00',
            'closing_time' => '17:00:00',
            'status' => MitraStatus::Pending,
            'marketplace_enabled' => true,
            'review_notes' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    /**
     * Indicate that the mitra has been approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MitraStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Indicate that the mitra has been rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MitraStatus::Rejected,
            'reviewed_at' => now(),
        ]);
    }
}
