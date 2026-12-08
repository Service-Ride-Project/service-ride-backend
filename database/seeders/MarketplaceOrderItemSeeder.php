<?php

namespace Database\Seeders;

use App\Enums\StockItemStatus;
use App\Enums\StockMovementType;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceOrderItem;
use App\Models\Mitra;
use App\Models\Partshop;
use App\Models\Product;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class MarketplaceOrderItemSeeder extends Seeder
{
    /**
     * Seed order items and mark the offline stock as sold.
     */
    public function run(): void
    {
        $partshop = Partshop::where('name', 'Toyota Partshop Resmi')->firstOrFail();
        $mitra = Mitra::where('business_name', 'Bengkel Service Ride Demo')->firstOrFail();
        $oilProduct = Product::where('sku', 'OIL-TOY-5W30')->firstOrFail();
        $brakeProduct = Product::where('sku', 'BRK-TOY-AVANZA')->firstOrFail();

        $listing = MarketplaceListing::where('product_id', $oilProduct->id)
            ->where('seller_type', 'partshop')
            ->where('seller_id', $partshop->id)
            ->firstOrFail();

        $onlineOrder = MarketplaceOrder::where('order_number', 'ORD-DEMO-0001')->firstOrFail();
        $offlineOrder = MarketplaceOrder::where('order_number', 'ORD-DEMO-OFFLINE-0001')->firstOrFail();

        MarketplaceOrderItem::firstOrCreate(
            ['marketplace_order_id' => $onlineOrder->id, 'product_id' => $oilProduct->id],
            [
                'marketplace_listing_id' => $listing->id,
                'product_name' => $oilProduct->name,
                'quantity' => 1,
                'unit_price' => $listing->price,
                'subtotal' => $listing->price,
            ],
        );

        $offlineItem = MarketplaceOrderItem::firstOrCreate(
            ['marketplace_order_id' => $offlineOrder->id, 'product_id' => $brakeProduct->id],
            [
                'marketplace_listing_id' => null,
                'product_name' => $brakeProduct->name,
                'quantity' => 1,
                'unit_price' => $brakeProduct->price,
                'subtotal' => $brakeProduct->price,
            ],
        );

        $warehouse = Warehouse::where('owner_type', 'mitra')->where('owner_id', $mitra->id)->firstOrFail();

        $soldStock = StockItem::where('warehouse_id', $warehouse->id)
            ->where('product_id', $brakeProduct->id)
            ->where('status', StockItemStatus::Available)
            ->first();

        if ($soldStock === null) {
            return;
        }

        $soldStock->update([
            'status' => StockItemStatus::Sold,
            'reference_type' => 'marketplace_order_item',
            'reference_id' => $offlineItem->id,
            'allocated_at' => now(),
        ]);

        StockMovement::firstOrCreate(
            [
                'warehouse_id' => $warehouse->id,
                'stock_item_id' => $soldStock->id,
                'type' => StockMovementType::Sold,
            ],
            [
                'product_id' => $soldStock->product_id,
                'quantity' => 1,
                'unit_price' => $soldStock->selling_price,
                'reference_type' => 'marketplace_order_item',
                'reference_id' => $offlineItem->id,
                'notes' => 'Terjual melalui transaksi offline.',
            ],
        );
    }
}
