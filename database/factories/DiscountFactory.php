<?php

namespace Database\Factories;

use App\Enums\DiscountTypeEnum;
use App\Models\Discount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A usable percentage discount code with no minimum purchase and no date limit.
 *
 * @extends Factory<Discount>
 */
class DiscountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => null,
            'name' => 'Diskon',
            'code' => strtoupper(fake()->unique()->bothify('DISC-????')),
            'type' => DiscountTypeEnum::Percent,
            'value' => 10,
            'min_purchase' => 0,
            'max_uses' => null,
            'used_count' => 0,
            'valid_from' => null,
            'valid_until' => null,
            'is_active' => true,
        ];
    }

    /**
     * A fixed rupiah discount.
     *
     * @return static A factory state with the fixed discount type.
     */
    public function fixed(): static
    {
        return $this->state(fn (array $attributes) => ['type' => DiscountTypeEnum::Fixed, 'value' => 25000]);
    }

    /**
     * Its quota has been used up.
     *
     * @return static A factory state with max uses reached.
     */
    public function exhausted(): static
    {
        return $this->state(fn (array $attributes) => ['max_uses' => 1, 'used_count' => 1]);
    }

    /**
     * Its validity window ended in the past.
     *
     * @return static A factory state with an expired valid_until.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => ['valid_until' => now()->subDay()]);
    }
}
