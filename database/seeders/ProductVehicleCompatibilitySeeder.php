<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVehicleCompatibility;
use Illuminate\Database\Seeder;

class ProductVehicleCompatibilitySeeder extends Seeder
{
    /**
     * Seed the vehicle compatibility of each product.
     */
    public function run(): void
    {
        $compatibilities = [
            'OIL-TOY-5W30' => ['Toyota', 'Avanza'],
            'OIL-SHELL-HX7' => ['Toyota', 'Avanza'],
            'BRK-TOY-AVANZA' => ['Toyota', 'Avanza'],
            'FLT-HON-BIZZ' => ['Honda', 'Beat'],
            'SPK-DENSO-IR' => ['Toyota', 'Avanza'],
            'BAT-NS60' => ['Toyota', 'Avanza'],
            'TIR-MIC-185' => ['Suzuki', 'Ertiga'],
            'BLT-MIT-CVT' => ['Mitsubishi', 'Xpander'],
        ];

        foreach ($compatibilities as $sku => [$vehicleBrand, $vehicleModel]) {
            $product = Product::where('sku', $sku)->firstOrFail();

            ProductVehicleCompatibility::firstOrCreate([
                'product_id' => $product->id,
                'vehicle_brand' => $vehicleBrand,
                'vehicle_model' => $vehicleModel,
                'year_from' => 2015,
                'year_to' => 2025,
            ]);
        }
    }
}
