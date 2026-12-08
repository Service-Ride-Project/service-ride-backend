<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_number' => strtoupper(fake()->unique()->bothify('PAY-########')),
            'payable_type' => 'booking',
            'payable_id' => Booking::factory(),
            'method' => PaymentMethod::Cash,
            'status' => PaymentStatus::Pending,
            'amount' => fake()->numberBetween(50, 2000) * 1000,
            'paid_at' => null,
            'external_reference' => null,
            'notes' => fake()->sentence(),
        ];
    }

    /**
     * Indicate that the payment has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }
}
