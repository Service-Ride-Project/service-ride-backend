<?php

namespace Database\Factories;

use App\Models\Courier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A shipping courier, active with a per-kilogram and per-kilometre rate.
 *
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Kurir Hemat', 'Kurir Cepat', 'Kurir Instan']),
            'price_per_kg' => 5000,
            'price_per_km' => 2000,
            'is_active' => true,
        ];
    }

    /**
     * Not offered at checkout.
     *
     * @return static A factory state with the courier inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
