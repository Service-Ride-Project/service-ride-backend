<?php

namespace Tests\Feature;

use App\Enums\GenderEnum;
use App\Enums\UserAccountRoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->patchJson('/api/user', ['name' => 'x'])->assertUnauthorized();
    }

    public function test_signed_in_account_reads_its_own_profile_with_role_and_fields(): void
    {
        $user = User::factory()->create([
            'name' => 'Sari',
            'birthday' => '1995-04-12',
            'gender' => GenderEnum::Female,
        ]);
        Passport::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'Sari')
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'user')
            ->assertJsonPath('data.birthday', '1995-04-12')
            ->assertJsonPath('data.gender', 'female')
            ->assertJsonPath('data.is_email_verified', true)
            ->assertJsonMissingPath('data.password');
    }

    public function test_unverified_account_can_still_read_and_update_its_profile(): void
    {
        $user = User::factory()->unverified()->create();
        Passport::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.is_email_verified', false);

        $this->patchJson('/api/user', ['name' => 'Baru'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Baru');
    }

    public function test_business_account_reports_its_business_role_kind(): void
    {
        $owner = User::factory()->business()->create();
        Passport::actingAs($owner);

        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.role', 'business');
    }

    public function test_super_admin_reports_its_role_kind(): void
    {
        $staff = User::factory()->create(['role' => UserAccountRoleEnum::SuperAdmin]);
        Passport::actingAs($staff);

        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.role', 'super_admin');
    }

    public function test_update_changes_only_the_fields_sent(): void
    {
        $user = User::factory()->create(['name' => 'Lama', 'birthday' => null, 'gender' => null]);
        Passport::actingAs($user);

        $this->patchJson('/api/user', [
            'name' => 'Baru',
            'birthday' => '1990-01-31',
            'gender' => 'male',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Baru')
            ->assertJsonPath('data.birthday', '1990-01-31')
            ->assertJsonPath('data.gender', 'male');

        $user->refresh();
        $this->assertSame('Baru', $user->name);
        $this->assertSame(GenderEnum::Male, $user->gender);
    }

    public function test_update_clears_birthday_and_gender_when_null_is_sent(): void
    {
        $user = User::factory()->create(['birthday' => '1990-01-31', 'gender' => GenderEnum::Female]);
        Passport::actingAs($user);

        $this->patchJson('/api/user', ['birthday' => null, 'gender' => null])
            ->assertOk()
            ->assertJsonPath('data.birthday', null)
            ->assertJsonPath('data.gender', null);
    }

    public function test_email_cannot_be_changed_through_the_profile(): void
    {
        $user = User::factory()->create(['email' => 'tetap@demo.test']);
        Passport::actingAs($user);

        $this->patchJson('/api/user', ['email' => 'lain@demo.test', 'name' => 'Nama'])
            ->assertOk()
            ->assertJsonPath('data.email', 'tetap@demo.test');

        $this->assertSame('tetap@demo.test', $user->refresh()->email);
    }

    public function test_invalid_profile_values_are_rejected(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->patchJson('/api/user', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->patchJson('/api/user', ['birthday' => now()->addDay()->toDateString()])->assertUnprocessable()->assertJsonValidationErrors(['birthday']);
        $this->patchJson('/api/user', ['birthday' => '1800-01-01'])->assertUnprocessable()->assertJsonValidationErrors(['birthday']);
        $this->patchJson('/api/user', ['gender' => 'other'])->assertUnprocessable()->assertJsonValidationErrors(['gender']);
    }
}
