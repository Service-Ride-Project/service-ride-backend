<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /**
     * Seed the internal super admin account.
     */
    public function run(): void
    {
        $superAdmin = config('seed.super_admin');

        User::firstOrCreate(
            ['email' => $superAdmin['email']],
            [
                'name' => $superAdmin['name'],
                'password' => $superAdmin['password'],
                'role' => UserRole::SuperAdmin,
                'status' => UserStatus::Active,
            ],
        );
    }
}
