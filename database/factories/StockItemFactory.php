<?php

namespace Database\Factories;

use App\Enums\StockItemStatus;
use App\Models\Product;
use App\Models\StockItem;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockItem>
 */
class StockItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $purchasePrice = fake()->numberBetween(20, 1000) * 1000;

        return [
            'warehouse_id' => Warehouse::factory(),
            'product_id' => Product::factory(),
            'code' => strtoupper(fake()->unique()->bothify('STK-####-????')),
            'quantity' => fake()->numberBetween(1, 10),
            'purchase_price' => $purchasePrice,
            'selling_price' => $purchasePrice + (fake()->numberBetween(5, 30) * 1000),
            'status' => StockItemStatus::Available,
            'reference_type' => null,
            'reference_id' => null,
            'allocated_at' => null,
            'received_at' => now(),
        ];
    }

    /**
     * Indicate that the stock item is held for a pending estimate.
     */
    public function held(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StockItemStatus::Held,
            'allocated_at' => now(),
        ]);
    }

    /**
     * Indicate that the stock item has been sold.
     */
    public function sold(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StockItemStatus::Sold,
            'allocated_at' => now(),
        ]);
    }

    /**
     * Indicate that the stock item has been used for a service.
     */
    public function used(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StockItemStatus::Used,
            'allocated_at' => now(),
        ]);
    }
}
