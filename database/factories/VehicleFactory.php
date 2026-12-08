<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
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
            'brand' => fake()->randomElement(['Toyota', 'Honda', 'Suzuki', 'Mitsubishi', 'Daihatsu']),
            'model' => fake()->word(),
            'year' => fake()->numberBetween(2010, 2025),
            'plate_number' => strtoupper(fake()->unique()->bothify('B #### ???')),
            'color' => fake()->safeColorName(),
            'notes' => fake()->sentence(),
        ];
    }
}
