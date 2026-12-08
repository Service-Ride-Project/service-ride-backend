<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Database\Seeder;

class CartSeeder extends Seeder
{
    /**
     * Seed the demo user's marketplace cart.
     */
    public function run(): void
    {
        $user = User::where('email', 'user@service-ride.test')->firstOrFail();

        Cart::firstOrCreate([
            'owner_type' => 'user',
            'owner_id' => $user->id,
        ]);
    }
}
