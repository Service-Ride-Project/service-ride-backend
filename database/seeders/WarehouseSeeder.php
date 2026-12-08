<?php

namespace Database\Seeders;

use App\Models\Mitra;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    /**
     * Seed the demo mitra warehouse.
     */
    public function run(): void
    {
        $mitra = Mitra::where('business_name', 'Bengkel Service Ride Demo')->firstOrFail();

        Warehouse::firstOrCreate(
            ['owner_type' => 'mitra', 'owner_id' => $mitra->id, 'name' => 'Gudang Utama'],
            [
                'address' => 'Jl. Contoh No. 1, Bandung',
                'is_active' => true,
            ],
        );
    }
}
