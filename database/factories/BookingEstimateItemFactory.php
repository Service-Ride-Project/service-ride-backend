<?php

namespace Database\Factories;

use App\Enums\BookingEstimateItemType;
use App\Models\BookingEstimate;
use App\Models\BookingEstimateItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingEstimateItem>
 */
class BookingEstimateItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unitPrice = fake()->numberBetween(50, 1000) * 1000;
        $quantity = fake()->numberBetween(1, 3);

        return [
            'booking_estimate_id' => BookingEstimate::factory(),
            'type' => BookingEstimateItemType::Service,
            'mitra_service_id' => null,
            'product_id' => null,
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'subtotal' => $unitPrice * $quantity,
        ];
    }

    /**
     * Indicate that the estimate item is a spare part.
     */
    public function part(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => BookingEstimateItemType::Part,
        ]);
    }
}
