<?php

namespace Database\Factories;

use App\Enums\ProductConditionEnum;
use App\Enums\ProductStatusEnum;
use App\Models\Businesses;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * An active, new, in-stock product. States change status, stock, variants and condition.
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'business_id' => Businesses::factory(),
            'category_id' => Category::factory(),
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 9999),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-????-####')),
            'has_variant' => false,
            'description' => fake()->sentence(),
            'price' => fake()->randomElement([45000, 85000, 150000, 320000]),
            'compare_at_price' => null,
            'stock' => 50,
            'weight' => 800,
            'condition' => ProductConditionEnum::New,
            'status' => ProductStatusEnum::Active,
        ];
    }

    /**
     * Not yet published: hidden from buyers.
     *
     * @return static A factory state with the draft status.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ProductStatusEnum::Draft]);
    }

    /**
     * Removed from sale; kept for order history.
     *
     * @return static A factory state with the archived status.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ProductStatusEnum::Archived]);
    }

    /**
     * No stock left, so any purchase is refused.
     *
     * @return static A factory state with zero stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => ['stock' => 0]);
    }

    /**
     * A used item with a higher compare-at price shown as a discount.
     *
     * @return static A factory state with the used condition and a compare-at price.
     */
    public function used(): static
    {
        return $this->state(fn (array $attributes) => [
            'condition' => ProductConditionEnum::Used,
            'compare_at_price' => (float) $attributes['price'] + 50000,
        ]);
    }

    /**
     * A product sold in variants; its own price and stock are unused for sale.
     *
     * @return static A factory state with variants enabled.
     */
    public function withVariants(): static
    {
        return $this->state(fn (array $attributes) => ['has_variant' => true]);
    }
}
