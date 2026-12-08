<?php

namespace Database\Seeders;

use App\Enums\BookingPickupStatus;
use App\Enums\BookingPickupType;
use App\Models\Booking;
use App\Models\BookingPickup;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookingPickupSeeder extends Seeder
{
    /**
     * Seed the pickup trip of the demo booking.
     */
    public function run(): void
    {
        $booking = Booking::where('booking_number', 'BK-DEMO-0001')->firstOrFail();
        $driver = User::where('email', 'driver@service-ride.test')->firstOrFail();

        BookingPickup::updateOrCreate(
            ['booking_id' => $booking->id, 'type' => BookingPickupType::Pickup],
            [
                'driver_id' => $driver->id,
                'status' => BookingPickupStatus::Completed,
                'scheduled_at' => now()->subHours(3),
                'picked_up_at' => now()->subHours(2),
                'delivered_at' => now()->subHour(),
                'fee' => 25000,
                'address' => 'Jl. Pelanggan No. 8, Bandung',
            ],
        );

        BookingPickup::updateOrCreate(
            ['booking_id' => $booking->id, 'type' => BookingPickupType::Return],
            [
                'driver_id' => $driver->id,
                'status' => BookingPickupStatus::Scheduled,
                'scheduled_at' => now()->addDay()->addHours(5),
                'fee' => 25000,
                'address' => 'Jl. Contoh No. 1, Bandung',
                'notes' => 'Pengantaran kendaraan kembali ke pelanggan.',
            ],
        );
    }
}
