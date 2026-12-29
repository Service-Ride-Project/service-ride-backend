<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoRoleTest extends TestCase
{
    use RefreshDatabase;

    private function demoUser(): User
    {
        return User::factory()->create([
            'email' => 'demo@example.com',
            'role' => Role::Admin,
        ]);
    }

    public function test_demo_account_can_switch_its_role_when_enabled(): void
    {
        config(['demo.enabled' => true, 'demo.email' => 'demo@example.com']);
        $demo = $this->demoUser();

        $this->actingAs($demo, 'sanctum')
            ->patchJson('/api/demo/role', ['role' => 'business.mechanic'])
            ->assertOk()
            ->assertJsonPath('user.role', 'business.mechanic');

        $this->assertSame(Role::BusinessMechanic, $demo->fresh()->role);
    }

    public function test_it_is_forbidden_when_demo_mode_is_disabled(): void
    {
        config(['demo.enabled' => false, 'demo.email' => 'demo@example.com']);
        $demo = $this->demoUser();

        $this->actingAs($demo, 'sanctum')
            ->patchJson('/api/demo/role', ['role' => 'user'])
            ->assertForbidden();

        $this->assertSame(Role::Admin, $demo->fresh()->role);
    }

    public function test_it_only_changes_the_demo_account(): void
    {
        config(['demo.enabled' => true, 'demo.email' => 'demo@example.com']);
        $other = User::factory()->create(['email' => 'user@example.com', 'role' => Role::User]);

        $this->actingAs($other, 'sanctum')
            ->patchJson('/api/demo/role', ['role' => 'admin'])
            ->assertForbidden();

        $this->assertSame(Role::User, $other->fresh()->role);
    }

    public function test_it_rejects_an_unknown_role(): void
    {
        config(['demo.enabled' => true, 'demo.email' => 'demo@example.com']);
        $demo = $this->demoUser();

        $this->actingAs($demo, 'sanctum')
            ->patchJson('/api/demo/role', ['role' => 'superuser'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    public function test_it_requires_authentication(): void
    {
        config(['demo.enabled' => true]);

        $this->patchJson('/api/demo/role', ['role' => 'user'])->assertUnauthorized();
    }
}
