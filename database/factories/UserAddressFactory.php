<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A delivery address near the default business location, so shipping is priced
 * over a short distance.
 *
 * @extends Factory<UserAddress>
 */
class UserAddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Rumah',
            'province_id' => 32,
            'city_id' => 3273,
            'full_address' => fake()->streetAddress(),
            'latitude' => -6.9175 + fake()->randomFloat(4, -0.03, 0.03),
            'longitude' => 107.6191 + fake()->randomFloat(4, -0.03, 0.03),
            'postal_code' => '40111',
        ];
    }
}
