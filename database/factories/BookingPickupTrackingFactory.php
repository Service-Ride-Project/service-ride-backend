<?php

namespace Database\Factories;

use App\Enums\PickupTrackingStatus;
use App\Models\BookingPickup;
use App\Models\BookingPickupTracking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingPickupTracking>
 */
class BookingPickupTrackingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_pickup_id' => BookingPickup::factory(),
            'driver_id' => null,
            'status' => PickupTrackingStatus::EnRoute,
            'latitude' => fake()->latitude(-8.5, -6.0),
            'longitude' => fake()->longitude(105.0, 115.0),
            'recorded_at' => now(),
            'notes' => fake()->sentence(),
        ];
    }
}
