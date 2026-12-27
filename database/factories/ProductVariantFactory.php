<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * One sellable variant of a product, active with stock by default.
 *
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->withVariants(),
            'sku' => strtoupper(fake()->unique()->bothify('VAR-????-####')),
            'label' => fake()->randomElement(['Hitam', 'Putih', 'Merah', 'Standar']),
            'price' => 95000,
            'stock' => 20,
            'weight' => 900,
            'is_active' => true,
        ];
    }

    /**
     * Turned off by the seller: not sellable.
     *
     * @return static A factory state with the variant inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
