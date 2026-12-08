<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Super Admin Seeder
    |--------------------------------------------------------------------------
    |
    | Default credentials for the internal super admin account created by the
    | SuperAdminSeeder. Override these values through the environment.
    |
    */

    'super_admin' => [
        'name' => env('SEED_SUPERADMIN_NAME', 'Super Admin'),
        'email' => env('SEED_SUPERADMIN_EMAIL', 'superadmin@service-ride.test'),
        'password' => env('SEED_SUPERADMIN_PASSWORD', 'password'),
    ],

];
