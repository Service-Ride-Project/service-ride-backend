<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductCategorySeeder extends Seeder
{
    /**
     * Seed the product categories.
     */
    public function run(): void
    {
        foreach ([
            'Oli & Cairan', 'Rem', 'Filter', 'Mesin', 'Kelistrikan', 'Ban & Roda', 'Body & Aksesoris',
        ] as $name) {
            ProductCategory::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name), 'description' => "Kategori {$name}."],
            );
        }
    }
}
