<?php

namespace Database\Factories;

use App\Models\MarketplaceListing;
use App\Models\Mitra;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketplaceListing>
 */
class MarketplaceListingFactory extends Factory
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
            'seller_type' => 'mitra',
            'seller_id' => Mitra::factory(),
            'price' => fake()->numberBetween(25, 1500) * 1000,
            'minimum_quantity' => 1,
            'is_active' => true,
        ];
    }
}
