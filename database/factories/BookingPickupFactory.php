<?php

namespace Database\Factories;

use App\Enums\BookingPickupStatus;
use App\Enums\BookingPickupType;
use App\Models\Booking;
use App\Models\BookingPickup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingPickup>
 */
class BookingPickupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'type' => BookingPickupType::Pickup,
            'driver_id' => null,
            'status' => BookingPickupStatus::Scheduled,
            'scheduled_at' => now()->addDay(),
            'picked_up_at' => null,
            'delivered_at' => null,
            'fee' => 25000,
            'address' => fake()->address(),
            'notes' => fake()->sentence(),
        ];
    }
}
