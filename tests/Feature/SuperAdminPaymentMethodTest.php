<?php

namespace Tests\Feature;

use App\Enums\FeeTypeEnum;
use App\Enums\UserAccountRoleEnum;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Platform admin management of payment methods: only super admin accounts may
 * change them, and switching a method off keeps its row for the ledger.
 */
class SuperAdminPaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    private array $adminHeaders;

    private array $shopperHeaders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));

        $admin = User::factory()->create(['role' => UserAccountRoleEnum::SuperAdmin]);
        $shopper = User::factory()->create();

        $this->adminHeaders = ['Authorization' => 'Bearer '.$admin->createToken('api')->accessToken];
        $this->app['auth']->forgetGuards();
        $this->shopperHeaders = ['Authorization' => 'Bearer '.$shopper->createToken('api')->accessToken];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Transfer Bank',
            'supports_topup' => true,
            'supports_withdrawal' => true,
            'topup_fee_type' => 'flat',
            'topup_fee_value' => 2500,
            'withdrawal_fee_type' => 'percent',
            'withdrawal_fee_value' => 1.5,
            'min_topup' => 10000,
            'max_topup' => 5000000,
            'is_active' => true,
        ], $overrides);
    }

    public function test_admin_creates_a_method_with_fee_tokens_resolved(): void
    {
        $this->withHeaders($this->adminHeaders)->postJson('/api/super-admin/payment-methods', $this->payload())
            ->assertCreated()
            ->assertJsonPath('message', __('marketplace.payment_methods.created'))
            ->assertJsonPath('data.topup_fee_type', 'flat')
            ->assertJsonPath('data.withdrawal_fee_type', 'percent');

        $this->assertSame('Transfer Bank', PaymentMethod::query()->value('name'));
    }

    public function test_admin_switches_a_method_off_without_deleting_it(): void
    {
        $method = PaymentMethod::create(array_merge($this->payload(), [
            'topup_fee_type' => FeeTypeEnum::Flat,
            'withdrawal_fee_type' => FeeTypeEnum::Percent,
        ]));

        $this->withHeaders($this->adminHeaders)->patchJson("/api/super-admin/payment-methods/{$method->id}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertNotNull(PaymentMethod::query()->find($method->id));
        $this->assertFalse((bool) $method->fresh()->is_active);
    }

    public function test_admin_lists_inactive_methods_too(): void
    {
        PaymentMethod::create(array_merge($this->payload(['is_active' => false]), [
            'topup_fee_type' => FeeTypeEnum::Flat,
            'withdrawal_fee_type' => FeeTypeEnum::Flat,
        ]));

        $this->withHeaders($this->adminHeaders)->getJson('/api/super-admin/payment-methods')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_shopper_cannot_manage_payment_methods(): void
    {
        $this->withHeaders($this->shopperHeaders)->postJson('/api/super-admin/payment-methods', $this->payload())
            ->assertForbidden();

        $this->assertSame(0, PaymentMethod::query()->count());
    }

    public function test_limit_maximum_below_minimum_is_rejected(): void
    {
        $this->withHeaders($this->adminHeaders)->postJson('/api/super-admin/payment-methods', $this->payload(['min_topup' => 500000, 'max_topup' => 1000]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_topup']);
    }

    public function test_unknown_fee_type_is_rejected(): void
    {
        $this->withHeaders($this->adminHeaders)->postJson('/api/super-admin/payment-methods', $this->payload(['topup_fee_type' => 'bonus']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['topup_fee_type']);
    }

    public function test_unknown_method_returns_not_found_on_update(): void
    {
        $this->withHeaders($this->adminHeaders)->patchJson('/api/super-admin/payment-methods/999', ['is_active' => false])
            ->assertNotFound();
    }
}
