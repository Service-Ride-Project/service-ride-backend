<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Partshop;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PartshopSeeder extends Seeder
{
    /**
     * Seed the official partshops.
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Toyota Partshop Resmi', 'brand' => 'Toyota'],
            ['name' => 'Honda Partshop Resmi', 'brand' => 'Honda'],
        ] as $partshop) {
            $brand = Brand::where('name', $partshop['brand'])->firstOrFail();

            Partshop::firstOrCreate(
                ['name' => $partshop['name']],
                [
                    'brand_id' => $brand->id,
                    'slug' => Str::slug($partshop['name']),
                    'phone_number' => '022-1234567',
                    'address' => 'Jl. Partshop Resmi No. 10, Bandung',
                    'is_active' => true,
                ],
            );
        }
    }
}
