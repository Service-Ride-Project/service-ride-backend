<?php

namespace Database\Factories;

use App\Models\Mitra;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warehouse>
 */
class WarehouseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_type' => 'mitra',
            'owner_id' => Mitra::factory(),
            'name' => 'Gudang '.fake()->word(),
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }
}
