<?php

namespace Database\Seeders;

use App\Models\MarketplaceListing;
use App\Models\Partshop;
use App\Models\Product;
use Illuminate\Database\Seeder;

class MarketplaceListingSeeder extends Seeder
{
    /**
     * Seed the partshop marketplace listing.
     */
    public function run(): void
    {
        $partshop = Partshop::where('name', 'Toyota Partshop Resmi')->firstOrFail();
        $product = Product::where('sku', 'OIL-TOY-5W30')->firstOrFail();

        MarketplaceListing::firstOrCreate(
            [
                'product_id' => $product->id,
                'seller_type' => 'partshop',
                'seller_id' => $partshop->id,
            ],
            [
                'price' => $product->price,
                'minimum_quantity' => 1,
                'is_active' => true,
            ],
        );
    }
}
