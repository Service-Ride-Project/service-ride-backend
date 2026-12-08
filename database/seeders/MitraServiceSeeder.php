<?php

namespace Database\Seeders;

use App\Models\Mitra;
use App\Models\MitraService;
use Illuminate\Database\Seeder;

class MitraServiceSeeder extends Seeder
{
    /**
     * Seed the services offered by the demo mitra.
     */
    public function run(): void
    {
        $mitra = Mitra::where('business_name', 'Bengkel Service Ride Demo')->firstOrFail();

        MitraService::firstOrCreate(
            ['mitra_id' => $mitra->id, 'name' => 'Ganti Oli'],
            ['base_price' => 150000, 'estimated_duration_minutes' => 60, 'is_active' => true],
        );
    }
}
