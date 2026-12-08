<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookingStatusHistorySeeder extends Seeder
{
    /**
     * Seed the status timeline of the demo booking.
     */
    public function run(): void
    {
        $booking = Booking::where('booking_number', 'BK-DEMO-0001')->firstOrFail();
        $mechanic = User::where('email', 'mechanic@service-ride.test')->firstOrFail();

        foreach ([
            BookingStatus::Pending,
            BookingStatus::Confirmed,
            BookingStatus::VehiclePickedUp,
            BookingStatus::Inspecting,
            BookingStatus::WaitingApproval,
        ] as $status) {
            BookingStatusHistory::firstOrCreate(
                ['booking_id' => $booking->id, 'status' => $status],
                ['changed_by' => $mechanic->id, 'notes' => "Status booking: {$status->value}."],
            );
        }
    }
}
