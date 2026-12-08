<?php

namespace Database\Factories;

use App\Enums\BookingEstimateStatus;
use App\Models\Booking;
use App\Models\BookingEstimate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingEstimate>
 */
class BookingEstimateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $laborTotal = fake()->numberBetween(50, 500) * 1000;
        $partsTotal = fake()->numberBetween(100, 1500) * 1000;

        return [
            'booking_id' => Booking::factory(),
            'estimate_number' => strtoupper(fake()->unique()->bothify('EST-########')),
            'status' => BookingEstimateStatus::Draft,
            'created_by' => null,
            'labor_total' => $laborTotal,
            'parts_total' => $partsTotal,
            'discount' => 0,
            'total' => $laborTotal + $partsTotal,
            'estimated_duration_minutes' => fake()->randomElement([60, 90, 120, 180]),
            'notes' => fake()->sentence(),
            'expires_at' => now()->addDay(),
            'approved_at' => null,
            'rejected_at' => null,
        ];
    }
}
