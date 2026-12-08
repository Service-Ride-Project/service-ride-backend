<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\MarketplaceOrder;
use App\Models\Payment;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    /**
     * Seed payments for the demo booking and marketplace orders.
     */
    public function run(): void
    {
        $booking = Booking::where('booking_number', 'BK-DEMO-0001')->firstOrFail();
        $onlineOrder = MarketplaceOrder::where('order_number', 'ORD-DEMO-0001')->firstOrFail();
        $offlineOrder = MarketplaceOrder::where('order_number', 'ORD-DEMO-OFFLINE-0001')->firstOrFail();

        Payment::firstOrCreate(
            ['payment_number' => 'PAY-DEMO-PICKUP'],
            [
                'payable_type' => 'booking',
                'payable_id' => $booking->id,
                'method' => PaymentMethod::Cash,
                'status' => PaymentStatus::Paid,
                'amount' => 25000,
                'paid_at' => now(),
                'notes' => 'Pembayaran jasa penjemputan di awal.',
            ],
        );

        Payment::firstOrCreate(
            ['payment_number' => 'PAY-DEMO-ORDER-0001'],
            [
                'payable_type' => 'marketplace_order',
                'payable_id' => $onlineOrder->id,
                'method' => PaymentMethod::BankTransfer,
                'status' => PaymentStatus::Paid,
                'amount' => $onlineOrder->total,
                'paid_at' => now(),
                'notes' => 'Pembayaran marketplace online.',
            ],
        );

        Payment::firstOrCreate(
            ['payment_number' => 'PAY-DEMO-OFFLINE-0001'],
            [
                'payable_type' => 'marketplace_order',
                'payable_id' => $offlineOrder->id,
                'method' => PaymentMethod::Cash,
                'status' => PaymentStatus::Paid,
                'amount' => $offlineOrder->total,
                'paid_at' => now(),
                'notes' => 'Pembayaran tunai di kasir bengkel.',
            ],
        );
    }
}
