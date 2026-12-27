<?php

namespace Database\Factories;

use App\Enums\EmployeeBusinessEnum;
use App\Models\Businesses;
use App\Models\EmployeeBusiness;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A membership linking a business account to a business, owner by default.
 *
 * @extends Factory<EmployeeBusiness>
 */
class EmployeeBusinessFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->business(),
            'businesses_id' => Businesses::factory(),
            'role' => EmployeeBusinessEnum::Owner,
        ];
    }

    /**
     * Membership with the given staff role.
     *
     * @param EmployeeBusinessEnum $role Role inside the business.
     * @return static A factory state with that role.
     */
    public function role(EmployeeBusinessEnum $role): static
    {
        return $this->state(fn (array $attributes) => ['role' => $role]);
    }
}
