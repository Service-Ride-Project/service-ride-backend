<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Mitra;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /**
     * Seed the demo accounts for each role.
     */
    public function run(): void
    {
        $mitra = Mitra::where('business_name', 'Bengkel Service Ride Demo')->firstOrFail();

        User::firstOrCreate(
            ['email' => 'owner@service-ride.test'],
            [
                'name' => 'Owner Demo',
                'password' => 'password',
                'role' => UserRole::MitraOwner,
                'status' => UserStatus::Active,
                'mitra_id' => $mitra->id,
            ],
        );

        foreach ([
            [UserRole::MitraOperation, 'operation@service-ride.test', 'Operation Demo'],
            [UserRole::MitraMechanic, 'mechanic@service-ride.test', 'Mechanic Demo'],
            [UserRole::MitraWarehouse, 'warehouse@service-ride.test', 'Warehouse Demo'],
            [UserRole::MitraDriver, 'driver@service-ride.test', 'Driver Demo'],
        ] as [$role, $email, $name]) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => 'password',
                    'role' => $role,
                    'status' => UserStatus::Active,
                    'mitra_id' => $mitra->id,
                ],
            );
        }

        User::firstOrCreate(
            ['email' => 'user@service-ride.test'],
            [
                'name' => 'User Demo',
                'password' => 'password',
                'role' => UserRole::User,
                'status' => UserStatus::Active,
            ],
        );
    }
}
