<?php

namespace Database\Factories;

use App\Models\Businesses;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A workshop or parts shop located in Bandung by default.
 *
 * @extends Factory<Businesses>
 */
class BusinessesFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 9999),
            'name' => $name,
            'desc' => fake()->sentence(),
            'province_id' => 32,
            'city_id' => 3273,
            'full_address' => fake()->streetAddress(),
            'latitude' => -6.9175 + fake()->randomFloat(4, -0.05, 0.05),
            'longitude' => 107.6191 + fake()->randomFloat(4, -0.05, 0.05),
            'postal_code' => '40111',
        ];
    }
}
