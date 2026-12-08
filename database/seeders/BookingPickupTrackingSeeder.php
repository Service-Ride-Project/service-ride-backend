<?php

namespace Database\Seeders;

use App\Enums\BookingPickupType;
use App\Enums\PickupTrackingStatus;
use App\Models\Booking;
use App\Models\BookingPickup;
use App\Models\BookingPickupTracking;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookingPickupTrackingSeeder extends Seeder
{
    /**
     * Seed driver position history during the pickup trip.
     */
    public function run(): void
    {
        $booking = Booking::where('booking_number', 'BK-DEMO-0001')->firstOrFail();
        $driver = User::where('email', 'driver@service-ride.test')->firstOrFail();
        $pickup = BookingPickup::where('booking_id', $booking->id)
            ->where('type', BookingPickupType::Pickup)
            ->firstOrFail();

        $trackings = [
            [PickupTrackingStatus::Departed, -6.9200000, 107.6000000, now()->subHours(3), 'Driver berangkat dari bengkel.'],
            [PickupTrackingStatus::EnRoute, -6.9180000, 107.6040000, now()->subHours(2)->subMinutes(40), 'Driver menuju lokasi pelanggan.'],
            [PickupTrackingStatus::Arrived, -6.9160000, 107.6080000, now()->subHours(2)->subMinutes(10), 'Driver tiba di lokasi pelanggan.'],
            [PickupTrackingStatus::PickedUp, -6.9160000, 107.6080000, now()->subHours(2), 'Kendaraan pelanggan dijemput.'],
            [PickupTrackingStatus::EnRoute, -6.9155000, 107.6090000, now()->subHours(1)->subMinutes(30), 'Driver membawa kendaraan ke bengkel.'],
            [PickupTrackingStatus::Delivered, -6.9147440, 107.6098100, now()->subHour(), 'Kendaraan tiba di bengkel.'],
        ];

        foreach ($trackings as [$status, $latitude, $longitude, $recordedAt, $notes]) {
            BookingPickupTracking::firstOrCreate(
                ['booking_pickup_id' => $pickup->id, 'status' => $status, 'notes' => $notes],
                [
                    'driver_id' => $driver->id,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'recorded_at' => $recordedAt,
                    'notes' => $notes,
                ],
            );
        }
    }
}
