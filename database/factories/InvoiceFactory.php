<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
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
            'invoice_number' => strtoupper(fake()->unique()->bothify('INV-########')),
            'invoiceable_type' => 'booking',
            'invoiceable_id' => Booking::factory(),
            'subtotal' => $subtotal,
            'discount' => 0,
            'tax' => 0,
            'total' => $subtotal,
            'status' => InvoiceStatus::Draft,
            'issued_at' => null,
            'due_at' => null,
            'paid_at' => null,
            'notes' => fake()->sentence(),
        ];
    }
}
