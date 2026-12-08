<?php

namespace Database\Seeders;

use App\Enums\PromotionType;
use App\Models\Mitra;
use App\Models\Promotion;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    /**
     * Seed a demo promotion for the mitra.
     */
    public function run(): void
    {
        $mitra = Mitra::where('business_name', 'Bengkel Service Ride Demo')->firstOrFail();

        Promotion::firstOrCreate(
            ['code' => 'DEMO10'],
            [
                'mitra_id' => $mitra->id,
                'name' => 'Diskon Demo 10%',
                'type' => PromotionType::Percentage,
                'value' => 10,
                'starts_at' => now(),
                'ends_at' => now()->addMonth(),
                'is_active' => true,
            ],
        );
    }
}
