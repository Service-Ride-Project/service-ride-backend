<?php

namespace Database\Seeders;

use App\Enums\BookingServiceType;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Mitra;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    /**
     * Seed the demo booking.
     */
    public function run(): void
    {
        $user = User::where('email', 'user@service-ride.test')->firstOrFail();
        $mitra = Mitra::where('business_name', 'Bengkel Service Ride Demo')->firstOrFail();
        $driver = User::where('email', 'driver@service-ride.test')->firstOrFail();
        $vehicle = Vehicle::where('plate_number', 'B 1234 SRD')->firstOrFail();

        Booking::firstOrCreate(
            ['booking_number' => 'BK-DEMO-0001'],
            [
                'user_id' => $user->id,
                'mitra_id' => $mitra->id,
                'vehicle_id' => $vehicle->id,
                'service_type' => BookingServiceType::Pickup,
                'status' => BookingStatus::WaitingApproval,
                'pickup_address' => 'Jl. Pelanggan No. 8, Bandung',
                'pickup_scheduled_at' => now()->addDay(),
                'driver_id' => $driver->id,
                'customer_notes' => 'Minta dijemput pagi.',
            ],
        );
    }
}
