<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Enums\Role;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    private const PASSWORD = 'password';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (User::where('email', 'admin@example.com')->exists()) {
            return;
        }

        $accounts = [
            'admin' => ['Admin', Role::Admin],
            'user' => ['User', Role::User],
            'owner' => ['Business Owner', Role::BusinessOwner],
            'mechanic' => ['Business Mechanic', Role::BusinessMechanic],
            'operations' => ['Business Operations', Role::BusinessOperations],
            'cashier' => ['Business Cashier', Role::BusinessCashier],
            'warehouse' => ['Business Warehouse', Role::BusinessWarehouse],
            'driver' => ['Business Driver', Role::BusinessDriver],
        ];

        $users = [];

        foreach ($accounts as $key => [$name, $role]) {
            $users[$key] = User::create([
                'name' => $name,
                'email' => $key.'@example.com',
                'password' => self::PASSWORD,
                'role' => $role,
                'gender' => Gender::Male,
                'date_of_birth' => '1995-01-01',
                'email_verified_at' => now(),
            ]);
        }

        Business::create([
            'slug' => 'bengkel-maju',
            'name' => 'Bengkel Maju',
            'description' => 'Demo workshop for testing.',
            'province_code' => '32',
            'regency_code' => '3273',
            'district_code' => '327301',
            'snapshot_region' => [
                'province' => ['code' => '32', 'name' => 'Jawa Barat'],
                'regency' => ['code' => '3273', 'name' => 'Kota Bandung'],
                'district' => ['code' => '327301', 'name' => 'Bandung Kulon'],
            ],
            'address' => 'Jl. Contoh No. 1',
            'latitude' => -6.9175,
            'longitude' => 107.6191,
            'postal_code' => '40212',
            'phone' => '081200000001',
            'email' => 'bengkel@example.com',
            'owner_id' => $users['owner']->id,
        ]);
    }
}
