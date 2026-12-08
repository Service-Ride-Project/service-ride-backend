<?php

namespace Database\Seeders;

use App\Enums\BookingEstimateItemType;
use App\Enums\StockItemStatus;
use App\Enums\StockMovementType;
use App\Models\BookingEstimate;
use App\Models\BookingEstimateItem;
use App\Models\Mitra;
use App\Models\MitraService;
use App\Models\Product;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class BookingEstimateItemSeeder extends Seeder
{
    /**
     * Seed the estimate items and hold their spare part stock.
     */
    public function run(): void
    {
        $estimate = BookingEstimate::where('estimate_number', 'EST-DEMO-0001')->firstOrFail();
        $service = MitraService::where('name', 'Ganti Oli')->firstOrFail();
        $oilProduct = Product::where('sku', 'OIL-TOY-5W30')->firstOrFail();
        $brakeProduct = Product::where('sku', 'BRK-TOY-AVANZA')->firstOrFail();

        BookingEstimateItem::firstOrCreate(
            ['booking_estimate_id' => $estimate->id, 'name' => 'Jasa Ganti Oli'],
            [
                'type' => BookingEstimateItemType::Service,
                'mitra_service_id' => $service->id,
                'quantity' => 1,
                'unit_price' => $service->base_price,
                'subtotal' => $service->base_price,
            ],
        );

        $partItems = [
            BookingEstimateItem::firstOrCreate(
                ['booking_estimate_id' => $estimate->id, 'name' => $oilProduct->name],
                [
                    'type' => BookingEstimateItemType::Part,
                    'product_id' => $oilProduct->id,
                    'quantity' => 1,
                    'unit_price' => $oilProduct->price,
                    'subtotal' => $oilProduct->price,
                ],
            ),
            BookingEstimateItem::firstOrCreate(
                ['booking_estimate_id' => $estimate->id, 'name' => $brakeProduct->name],
                [
                    'type' => BookingEstimateItemType::Part,
                    'product_id' => $brakeProduct->id,
                    'quantity' => 1,
                    'unit_price' => $brakeProduct->price,
                    'subtotal' => $brakeProduct->price,
                ],
            ),
        ];

        $mitra = Mitra::where('business_name', 'Bengkel Service Ride Demo')->firstOrFail();
        $warehouse = Warehouse::where('owner_type', 'mitra')->where('owner_id', $mitra->id)->firstOrFail();

        foreach ($partItems as $estimateItem) {
            if ($estimateItem->stockItems()->exists()) {
                continue;
            }

            $stockItem = StockItem::where('warehouse_id', $warehouse->id)
                ->where('product_id', $estimateItem->product_id)
                ->where('status', StockItemStatus::Available)
                ->first();

            if ($stockItem === null) {
                continue;
            }

            $stockItem->update([
                'status' => StockItemStatus::Held,
                'reference_type' => 'booking_estimate_item',
                'reference_id' => $estimateItem->id,
                'allocated_at' => now(),
            ]);

            StockMovement::firstOrCreate(
                [
                    'warehouse_id' => $warehouse->id,
                    'stock_item_id' => $stockItem->id,
                    'type' => StockMovementType::Hold,
                ],
                [
                    'product_id' => $stockItem->product_id,
                    'quantity' => 1,
                    'unit_price' => $stockItem->selling_price,
                    'reference_type' => 'booking_estimate_item',
                    'reference_id' => $estimateItem->id,
                    'notes' => 'Ditahan untuk estimasi booking.',
                ],
            );
        }
    }
}
