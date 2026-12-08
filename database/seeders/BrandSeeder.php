<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    /**
     * Seed the product and vehicle brands.
     */
    public function run(): void
    {
        foreach ([
            'Toyota', 'Honda', 'Suzuki', 'Mitsubishi', 'Daihatsu', 'Yamaha', 'Shell', 'Castrol',
        ] as $name) {
            Brand::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name), 'description' => "Produk resmi {$name}."],
            );
        }
    }
}
