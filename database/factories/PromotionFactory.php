<?php

namespace Database\Factories;

use App\Enums\PromotionType;
use App\Models\Mitra;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mitra_id' => Mitra::factory(),
            'code' => strtoupper(fake()->unique()->bothify('PROMO-####')),
            'name' => fake()->words(2, true),
            'type' => PromotionType::Percentage,
            'value' => fake()->numberBetween(5, 30),
            'starts_at' => now(),
            'ends_at' => now()->addDays(30),
            'is_active' => true,
        ];
    }
}
