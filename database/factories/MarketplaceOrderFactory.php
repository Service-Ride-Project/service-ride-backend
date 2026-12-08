<?php

namespace Database\Factories;

use App\Enums\MarketplaceChannel;
use App\Enums\MarketplaceOrderStatus;
use App\Models\MarketplaceOrder;
use App\Models\Mitra;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketplaceOrder>
 */
class MarketplaceOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(50, 2000) * 1000;

        return [
            'order_number' => strtoupper(fake()->unique()->bothify('ORD-########')),
            'buyer_type' => 'user',
            'buyer_id' => User::factory(),
            'seller_type' => 'mitra',
            'seller_id' => Mitra::factory(),
            'channel' => MarketplaceChannel::Online,
            'status' => MarketplaceOrderStatus::Pending,
            'promotion_id' => null,
            'subtotal' => $subtotal,
            'discount' => 0,
            'shipping_cost' => 0,
            'total' => $subtotal,
            'payment_method' => null,
            'notes' => fake()->sentence(),
            'placed_at' => now(),
            'completed_at' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
        ];
    }

    /**
     * Indicate that the order was created through an offline sale.
     */
    public function offline(): static
    {
        return $this->state(fn (array $attributes) => [
            'channel' => MarketplaceChannel::Offline,
        ]);
    }
}
