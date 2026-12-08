<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\StockItem;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;

class StockMovementSeeder extends Seeder
{
    /**
     * Seed the initial stock-in movements.
     */
    public function run(): void
    {
        foreach (StockItem::all() as $stockItem) {
            StockMovement::firstOrCreate(
                [
                    'warehouse_id' => $stockItem->warehouse_id,
                    'stock_item_id' => $stockItem->id,
                    'type' => StockMovementType::In,
                ],
                [
                    'product_id' => $stockItem->product_id,
                    'quantity' => $stockItem->quantity,
                    'unit_price' => $stockItem->purchase_price,
                    'notes' => 'Stok awal demo.',
                ],
            );
        }
    }
}
