<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /**
     * Create or reset the demo admin account. Skipped unless demo mode is on
     * and the app is not running in production.
     */
    public function run(): void
    {
        if (! config('demo.enabled') || app()->isProduction()) {
            return;
        }

        User::updateOrCreate(
            ['email' => config('demo.email')],
            [
                'name' => 'Demo Admin',
                'password' => 'password',
                'role' => Role::Admin,
                'gender' => Gender::Male,
                'date_of_birth' => '1995-01-01',
                'email_verified_at' => now(),
            ],
        );
    }
}
