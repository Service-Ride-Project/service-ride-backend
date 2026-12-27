<?php

namespace Database\Seeders;

use App\Enums\UserAccountRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the first Service Ride staff account.
 *
 * Credentials come from ADMIN_SEED_EMAIL and ADMIN_SEED_PASSWORD. Nothing is
 * created when either is absent (including when the configuration is cached,
 * because env() then returns null), so no default password can ever ship.
 * An existing account with that email is promoted to the staff role and keeps
 * its current password.
 */
class SuperAdminSeeder extends Seeder
{
    /**
     * Seed or promote the staff account.
     *
     * @return void
     */
    public function run(): void
    {
        $email = env('ADMIN_SEED_EMAIL');
        $password = env('ADMIN_SEED_PASSWORD');

        if (blank($email) || blank($password)) {
            $this->command?->warn('SuperAdminSeeder skipped: set ADMIN_SEED_EMAIL and ADMIN_SEED_PASSWORD.');

            return;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            User::create([
                'name' => env('ADMIN_SEED_NAME', 'Service Ride Staff'),
                'email' => $email,
                'password' => Hash::make($password),
                'role' => UserAccountRoleEnum::SuperAdmin,
                'status' => UserStatusEnum::Verified->value,
                'email_verified_at' => now(),
            ]);

            return;
        }

        $user->role = UserAccountRoleEnum::SuperAdmin;
        $user->save();
    }
}
