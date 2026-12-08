<?php

namespace Database\Factories;

use App\Models\Mitra;
use App\Models\MitraService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MitraService>
 */
class MitraServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mitra_id' => Mitra::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'base_price' => fake()->numberBetween(50, 500) * 1000,
            'estimated_duration_minutes' => fake()->randomElement([30, 60, 90, 120]),
            'is_active' => true,
        ];
    }
}
