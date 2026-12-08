<?php

namespace Database\Seeders;

use App\Enums\StockItemStatus;
use App\Models\Mitra;
use App\Models\Product;
use App\Models\StockItem;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class StockItemSeeder extends Seeder
{
    /**
     * Seed the available stock in the demo warehouse.
     */
    public function run(): void
    {
        $mitra = Mitra::where('business_name', 'Bengkel Service Ride Demo')->firstOrFail();
        $warehouse = Warehouse::where('owner_type', 'mitra')
            ->where('owner_id', $mitra->id)
            ->firstOrFail();

        $products = Product::whereIn('sku', [
            'OIL-TOY-5W30', 'OIL-SHELL-HX7', 'BRK-TOY-AVANZA', 'FLT-HON-BIZZ',
            'SPK-DENSO-IR', 'BAT-NS60', 'TIR-MIC-185', 'BLT-MIT-CVT',
        ])->get();

        foreach ($products as $product) {
            foreach (range(1, 2) as $sequence) {
                StockItem::firstOrCreate(
                    ['code' => sprintf('STK-%s-%02d', strtoupper(substr($product->sku, 0, 6)), $sequence)],
                    [
                        'warehouse_id' => $warehouse->id,
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'purchase_price' => $product->price * 0.75,
                        'selling_price' => $product->price,
                        'status' => StockItemStatus::Available,
                        'received_at' => now()->subDays(3),
                    ],
                );
            }
        }
    }
}
