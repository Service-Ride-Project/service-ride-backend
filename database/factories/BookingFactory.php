<?php

namespace Database\Factories;

use App\Enums\BookingServiceType;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Mitra;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_number' => strtoupper(fake()->unique()->bothify('BK-########')),
            'user_id' => User::factory(),
            'mitra_id' => Mitra::factory(),
            'vehicle_id' => function (array $attributes) {
                return Vehicle::factory()->create(['user_id' => $attributes['user_id']])->id;
            },
            'service_type' => BookingServiceType::DropOff,
            'status' => BookingStatus::Pending,
            'pickup_address' => null,
            'pickup_scheduled_at' => null,
            'driver_id' => null,
            'promotion_id' => null,
            'subtotal' => 0,
            'discount' => 0,
            'total' => 0,
            'customer_notes' => fake()->sentence(),
            'internal_notes' => null,
            'approved_at' => null,
            'started_at' => null,
            'completed_at' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
        ];
    }

    /**
     * Indicate that the vehicle is picked up by a driver.
     */
    public function pickup(): static
    {
        return $this->state(fn (array $attributes) => [
            'service_type' => BookingServiceType::Pickup,
            'pickup_address' => fake()->address(),
            'pickup_scheduled_at' => now()->addDay(),
        ]);
    }
}
