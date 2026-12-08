<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVehicleCompatibility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVehicleCompatibility>
 */
class ProductVehicleCompatibilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'vehicle_brand' => fake()->randomElement(['Toyota', 'Honda', 'Suzuki', 'Mitsubishi', 'Daihatsu']),
            'vehicle_model' => fake()->word(),
            'year_from' => 2015,
            'year_to' => 2025,
        ];
    }
}
