<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    /**
     * Seed the demo user's vehicle.
     */
    public function run(): void
    {
        $user = User::where('email', 'user@service-ride.test')->firstOrFail();

        Vehicle::firstOrCreate(
            ['plate_number' => 'B 1234 SRD'],
            [
                'user_id' => $user->id,
                'brand' => 'Toyota',
                'model' => 'Avanza',
                'year' => 2020,
                'color' => 'Hitam',
            ],
        );
    }
}
