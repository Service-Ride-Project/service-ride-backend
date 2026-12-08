<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\MarketplaceOrder;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    /**
     * Seed invoices for the demo booking and marketplace orders.
     */
    public function run(): void
    {
        $booking = Booking::where('booking_number', 'BK-DEMO-0001')->firstOrFail();
        $onlineOrder = MarketplaceOrder::where('order_number', 'ORD-DEMO-0001')->firstOrFail();
        $offlineOrder = MarketplaceOrder::where('order_number', 'ORD-DEMO-OFFLINE-0001')->firstOrFail();

        Invoice::firstOrCreate(
            ['invoice_number' => 'INV-DEMO-0001'],
            [
                'invoiceable_type' => 'booking',
                'invoiceable_id' => $booking->id,
                'subtotal' => $booking->total,
                'discount' => $booking->discount,
                'tax' => 0,
                'total' => $booking->total,
                'status' => InvoiceStatus::Issued,
                'issued_at' => now(),
                'notes' => 'Kwitansi estimasi booking demo.',
            ],
        );

        Invoice::firstOrCreate(
            ['invoice_number' => 'INV-DEMO-ORDER-0001'],
            [
                'invoiceable_type' => 'marketplace_order',
                'invoiceable_id' => $onlineOrder->id,
                'subtotal' => $onlineOrder->total,
                'discount' => 0,
                'tax' => 0,
                'total' => $onlineOrder->total,
                'status' => InvoiceStatus::Paid,
                'issued_at' => now(),
                'paid_at' => now(),
                'notes' => 'Nota pembelian marketplace online.',
            ],
        );

        Invoice::firstOrCreate(
            ['invoice_number' => 'INV-DEMO-OFFLINE-0001'],
            [
                'invoiceable_type' => 'marketplace_order',
                'invoiceable_id' => $offlineOrder->id,
                'subtotal' => $offlineOrder->total,
                'discount' => 0,
                'tax' => 0,
                'total' => $offlineOrder->total,
                'status' => InvoiceStatus::Paid,
                'issued_at' => now(),
                'paid_at' => now(),
                'notes' => 'Nota penjualan offline.',
            ],
        );
    }
}
