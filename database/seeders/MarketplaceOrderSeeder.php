<?php

namespace Database\Seeders;

use App\Enums\MarketplaceChannel;
use App\Enums\MarketplaceOrderStatus;
use App\Enums\PaymentMethod;
use App\Models\MarketplaceOrder;
use App\Models\Mitra;
use App\Models\Partshop;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class MarketplaceOrderSeeder extends Seeder
{
    /**
     * Seed the online and offline marketplace orders.
     */
    public function run(): void
    {
        $user = User::where('email', 'user@service-ride.test')->firstOrFail();
        $mitra = Mitra::where('business_name', 'Bengkel Service Ride Demo')->firstOrFail();
        $partshop = Partshop::where('name', 'Toyota Partshop Resmi')->firstOrFail();
        $oilProduct = Product::where('sku', 'OIL-TOY-5W30')->firstOrFail();
        $brakeProduct = Product::where('sku', 'BRK-TOY-AVANZA')->firstOrFail();

        MarketplaceOrder::firstOrCreate(
            ['order_number' => 'ORD-DEMO-0001'],
            [
                'buyer_type' => 'user',
                'buyer_id' => $user->id,
                'seller_type' => 'partshop',
                'seller_id' => $partshop->id,
                'channel' => MarketplaceChannel::Online,
                'status' => MarketplaceOrderStatus::Paid,
                'subtotal' => $oilProduct->price,
                'discount' => 0,
                'shipping_cost' => 0,
                'total' => $oilProduct->price,
                'payment_method' => PaymentMethod::BankTransfer->value,
                'placed_at' => now(),
            ],
        );

        MarketplaceOrder::firstOrCreate(
            ['order_number' => 'ORD-DEMO-OFFLINE-0001'],
            [
                'buyer_type' => 'user',
                'buyer_id' => $user->id,
                'seller_type' => 'mitra',
                'seller_id' => $mitra->id,
                'channel' => MarketplaceChannel::Offline,
                'status' => MarketplaceOrderStatus::Completed,
                'subtotal' => $brakeProduct->price,
                'discount' => 0,
                'shipping_cost' => 0,
                'total' => $brakeProduct->price,
                'payment_method' => PaymentMethod::Cash->value,
                'placed_at' => now(),
                'completed_at' => now(),
                'notes' => 'Penjualan offline di gudang bengkel.',
            ],
        );
    }
}
