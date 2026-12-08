<?php

namespace Database\Seeders;

use App\Enums\MitraStatus;
use App\Models\Mitra;
use Illuminate\Database\Seeder;

class MitraSeeder extends Seeder
{
    /**
     * Seed the demo mitra workshop.
     */
    public function run(): void
    {
        Mitra::updateOrCreate(
            ['business_name' => 'Bengkel Service Ride Demo'],
            [
                'phone_number' => '022-7654321',
                'address' => 'Jl. Contoh No. 1, Bandung',
                'province_id' => 32,
                'city_id' => 3273,
                'latitude' => -6.9147440,
                'longitude' => 107.6098100,
                'opening_time' => '08:00:00',
                'closing_time' => '17:00:00',
                'status' => MitraStatus::Approved,
                'marketplace_enabled' => true,
                'reviewed_at' => now(),
            ],
        );
    }
}
