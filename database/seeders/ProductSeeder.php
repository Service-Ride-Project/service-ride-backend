<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Seed the spare part products.
     */
    public function run(): void
    {
        foreach ([
            ['sku' => 'OIL-TOY-5W30', 'name' => 'Oli Mesin Syntetic 5W-30', 'brand' => 'Toyota', 'category' => 'Oli & Cairan', 'unit' => 'liter', 'price' => 145000],
            ['sku' => 'OIL-SHELL-HX7', 'name' => 'Shell Helix HX7 10W-40', 'brand' => 'Shell', 'category' => 'Oli & Cairan', 'unit' => 'liter', 'price' => 95000],
            ['sku' => 'BRK-TOY-AVANZA', 'name' => 'Kampas Rem Depan Avanza', 'brand' => 'Toyota', 'category' => 'Rem', 'unit' => 'set', 'price' => 285000],
            ['sku' => 'FLT-HON-BIZZ', 'name' => 'Filter Oli Honda Biz', 'brand' => 'Honda', 'category' => 'Filter', 'unit' => 'pcs', 'price' => 45000],
            ['sku' => 'SPK-DENSO-IR', 'name' => 'Busi Iridium Denso', 'brand' => 'Toyota', 'category' => 'Kelistrikan', 'unit' => 'pcs', 'price' => 125000],
            ['sku' => 'BAT-NS60', 'name' => 'Aki NS60 12V 45Ah', 'brand' => 'Toyota', 'category' => 'Kelistrikan', 'unit' => 'pcs', 'price' => 850000],
            ['sku' => 'TIR-MIC-185', 'name' => 'Ban Michelin 185/65 R15', 'brand' => 'Suzuki', 'category' => 'Ban & Roda', 'unit' => 'pcs', 'price' => 950000],
            ['sku' => 'BLT-MIT-CVT', 'name' => 'Belt CVT Mitsubishi Xpander', 'brand' => 'Mitsubishi', 'category' => 'Mesin', 'unit' => 'pcs', 'price' => 375000],
        ] as $product) {
            $brand = Brand::where('name', $product['brand'])->firstOrFail();
            $category = ProductCategory::where('name', $product['category'])->firstOrFail();

            Product::firstOrCreate(
                ['sku' => $product['sku']],
                [
                    'brand_id' => $brand->id,
                    'product_category_id' => $category->id,
                    'name' => $product['name'],
                    'slug' => Str::slug($product['name']),
                    'description' => "Suku cadang {$product['name']}.",
                    'unit' => $product['unit'],
                    'price' => $product['price'],
                    'is_active' => true,
                ],
            );
        }
    }
}
