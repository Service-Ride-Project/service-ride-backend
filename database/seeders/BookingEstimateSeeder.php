<?php

namespace Database\Seeders;

use App\Enums\BookingEstimateStatus;
use App\Models\Booking;
use App\Models\BookingEstimate;
use App\Models\MitraService;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookingEstimateSeeder extends Seeder
{
    /**
     * Seed the waiting-approval estimate of the demo booking.
     */
    public function run(): void
    {
        $booking = Booking::where('booking_number', 'BK-DEMO-0001')->firstOrFail();
        $mechanic = User::where('email', 'mechanic@service-ride.test')->firstOrFail();
        $service = MitraService::where('name', 'Ganti Oli')->firstOrFail();
        $oilProduct = Product::where('sku', 'OIL-TOY-5W30')->firstOrFail();
        $brakeProduct = Product::where('sku', 'BRK-TOY-AVANZA')->firstOrFail();

        $partsTotal = $oilProduct->price + $brakeProduct->price;
        $total = $service->base_price + $partsTotal;

        $estimate = BookingEstimate::firstOrCreate(
            ['estimate_number' => 'EST-DEMO-0001'],
            [
                'booking_id' => $booking->id,
                'status' => BookingEstimateStatus::WaitingApproval,
                'created_by' => $mechanic->id,
                'labor_total' => $service->base_price,
                'parts_total' => $partsTotal,
                'discount' => 0,
                'total' => $total,
                'estimated_duration_minutes' => 120,
                'notes' => 'Estimasi menunggu persetujuan pengguna.',
                'expires_at' => now()->addDay(),
            ],
        );

        $booking->update([
            'subtotal' => $estimate->total,
            'discount' => $estimate->discount,
            'total' => $estimate->total,
        ]);
    }
}
