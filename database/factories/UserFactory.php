<?php

namespace Database\Factories;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Businesses;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Accounts in each lifecycle state. The default is a verified shopper; the
 * states below cover every combination the login gate and account gate check.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'status' => UserStatusEnum::Verified->value,
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRoleEnum::User,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Email not yet confirmed: the account can log in but the gate blocks feature routes.
     *
     * @return static A factory state with no verification timestamp and the pending status.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
            'status' => UserStatusEnum::Pending->value,
        ]);
    }

    /**
     * Account blocked by the platform: login is refused outright.
     *
     * @return static A factory state with the blocked status.
     */
    public function blocked(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatusEnum::Blocked->value,
        ]);
    }

    /**
     * Account linked to a business as one of its staff.
     *
     * @param Businesses $business Business the account works for.
     * @param UserRoleEnum $role Business staff role, one of the business.* cases.
     * @return static A factory state linking the account to the business with that role.
     */
    public function member(Businesses $business, UserRoleEnum $role = UserRoleEnum::BusinessOwner): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => $role,
            'business_id' => $business->id,
        ]);
    }

    /**
     * Service Ride internal (super admin) account.
     *
     * @return static A factory state with the super admin role.
     */
    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRoleEnum::SuperAdmin,
        ]);
    }
}
