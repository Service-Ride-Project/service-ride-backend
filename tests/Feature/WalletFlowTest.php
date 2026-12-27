<?php

namespace Tests\Feature;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\FeeTypeEnum;
use App\Enums\UserAccountRoleEnum;
use App\Enums\VerificationCodeForEnum;
use App\Enums\WalletTransactionTypeEnum;
use App\Models\Businesses;
use App\Models\EmployeeBusiness;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Covers wallet auto-provisioning on both registrations and the wallet /
 * payment-method endpoints (personal shape + OWNER-only business shape).
 */
class WalletFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));
    }

    private function bearer(User $user): array
    {
        // Tests reuse the application; reset guards so each request
        // authenticates against ITS OWN bearer token (production gets a
        // fresh process per request).
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer ' . $user->createToken('api')->accessToken];
    }

    private function topupMethod(array $overrides = []): PaymentMethod
    {
        return PaymentMethod::create(array_merge([
            'name' => 'VA Bank Test',
            'supports_topup' => true,
            'supports_withdrawal' => true,
            'topup_fee_type' => FeeTypeEnum::Percent,
            'topup_fee_value' => '1.00',
            'withdrawal_fee_type' => FeeTypeEnum::Flat,
            'withdrawal_fee_value' => '2500.00',
        ], $overrides));
    }

    private function businessWith(string $slug): Businesses
    {
        return Businesses::create([
            'slug' => $slug,
            'name' => 'Bengkit ' . $slug,
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Test 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);
    }

    public function test_personal_register_provisions_wallet_atomically(): void
    {
        Queue::fake();

        $this->postJson('/api/register', [
            'name' => 'Rovino',
            'email' => 'rovino@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(201);

        $user = User::where('email', 'rovino@example.test')->firstOrFail();
        $this->assertDatabaseHas('wallets', ['user_id' => $user->id, 'business_id' => null]);
    }

    public function test_business_register_provisions_business_wallet_not_personal(): void
    {
        Queue::fake();

        $this->postJson('/api/business/register', [
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'business' => [
                'name' => 'Bengkit Berkah',
                'desc' => null,
                'logo' => null,
                'province_id' => 1,
                'city_id' => 2,
                'full_address' => 'Jl. Merdeka 1',
                'latitude' => -6.9,
                'longitude' => 107.6,
                'postal_code' => '40115',
            ],
        ])->assertStatus(201);

        $user = User::where('email', 'owner@example.test')->firstOrFail();
        $business = Businesses::firstOrFail();

        $this->assertDatabaseHas('wallets', ['business_id' => $business->id]);
        $this->assertDatabaseMissing('wallets', ['user_id' => $user->id]);
    }

    public function test_personal_wallet_show_topup_and_history(): void
    {
        $user = User::factory()->create();
        $method = $this->topupMethod();

        $this->withHeaders($this->bearer($user))->getJson('/api/wallet')
            ->assertStatus(200)
            ->assertJsonPath('data.owner', 'user')
            ->assertJsonPath('data.balance', '0.00');

        // 100.000 rupiah via a 1% percent-fee channel, pending only.
        $this->withHeaders($this->bearer($user))->postJson('/api/wallet/topup', [
            'payment_method_id' => $method->id,
            'amount' => 100000,
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.type', 'topup')
            ->assertJsonPath('data.amount', '100000.00')
            ->assertJsonPath('data.fee', '1000.00')
            ->assertJsonPath('data.meta.method_name', 'VA Bank Test');

        // Balance unchanged until an external confirmation succeeds.
        $this->withHeaders($this->bearer($user))->getJson('/api/wallet')
            ->assertJsonPath('data.balance', '0.00');

        $this->withHeaders($this->bearer($user))->getJson('/api/wallet/transactions')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.payment_method.name', 'VA Bank Test');
    }

    public function test_topup_respects_channel_direction_and_limits(): void
    {
        $user = User::factory()->create();
        $withdrawOnly = $this->topupMethod(['supports_topup' => false]);
        $minHigh = $this->topupMethod(['min_topup' => '50000.00']);

        $this->withHeaders($this->bearer($user))->postJson('/api/wallet/topup', [
            'payment_method_id' => $withdrawOnly->id,
            'amount' => 100000,
        ])->assertStatus(422)->assertJsonPath('message', __('wallet.unavailable'));

        $this->withHeaders($this->bearer($user))->postJson('/api/wallet/topup', [
            'payment_method_id' => $minHigh->id,
            'amount' => 10000,
        ])->assertStatus(422)->assertJsonPath('message', __('wallet.below_min'));

        $this->withHeaders($this->bearer($user))->postJson('/api/wallet/topup', [
            'payment_method_id' => $withdrawOnly->id + 9999,
            'amount' => 100000,
        ])->assertStatus(422)->assertJsonPath('message', __('wallet.method_unavailable'));
    }

    public function test_withdraw_debits_total_and_blocks_overdraft(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => '200000.00']);
        $method = $this->topupMethod();

        // 100.000 payout + 2.500 flat fee = 102.500 debited.
        $this->withHeaders($this->bearer($user))->postJson('/api/wallet/withdraw', [
            'payment_method_id' => $method->id,
            'amount' => 100000,
            'account_number' => '1234567890',
            'account_name' => 'Rovino Ramadhani',
        ])->assertStatus(201)
            ->assertJsonPath('data.balance', '97500.00')
            ->assertJsonPath('data.transaction.meta.account_number', '1234567890')
            ->assertJsonPath('data.transaction.fee', '2500.00');

        $this->assertSame('97500.00', $wallet->fresh()->balance);

        // Remaining balance cannot cover 149.000 + fee.
        $this->withHeaders($this->bearer($user))->postJson('/api/wallet/withdraw', [
            'payment_method_id' => $method->id,
            'amount' => 149000,
            'account_number' => '1234567890',
            'account_name' => 'Rovino Ramadhani',
        ])->assertStatus(422)->assertJsonPath('message', __('wallet.insufficient'));

        $this->assertSame('97500.00', $wallet->fresh()->balance);
        $this->assertSame(1, WalletTransaction::query()->where('type', WalletTransactionTypeEnum::Withdrawal)->count());
    }

    public function test_personal_wallet_endpoints_reject_business_accounts(): void
    {
        $user = User::factory()->create(['role' => UserAccountRoleEnum::Business]);

        $this->withHeaders($this->bearer($user))->getJson('/api/wallet')
            ->assertStatus(422)
            ->assertJsonPath('message', __('wallet.not_available'));
    }

    public function test_business_wallet_requires_ownership(): void
    {
        $business = $this->businessWith('bengkit-own');
        $owner = User::factory()->create(['role' => UserAccountRoleEnum::Business]);
        $mechanic = User::factory()->create(['role' => UserAccountRoleEnum::Business]);
        $stranger = User::factory()->create();
        EmployeeBusiness::create([
            'user_id' => $owner->id,
            'businesses_id' => $business->id,
            'role' => EmployeeBusinessEnum::Owner,
        ]);
        EmployeeBusiness::create([
            'user_id' => $mechanic->id,
            'businesses_id' => $business->id,
            'role' => EmployeeBusinessEnum::Mechanic,
        ]);

        $this->withHeaders($this->bearer($owner))->getJson('/api/business/bengkit-own/wallet')
            ->assertStatus(200)
            ->assertJsonPath('data.owner', 'business');
        // Access lazily created the wallet exactly once.
        $this->assertSame(1, Wallet::query()->where('business_id', $business->id)->count());

        $this->withHeaders($this->bearer($mechanic))->getJson('/api/business/bengkit-own/wallet')
            ->assertStatus(403)
            ->assertJsonPath('message', __('wallet.not_owner'));
        $this->withHeaders($this->bearer($stranger))->getJson('/api/business/bengkit-own/wallet')
            ->assertStatus(403);
        $this->withHeaders($this->bearer($owner))->getJson('/api/business/bengkit-none/wallet')
            ->assertStatus(404)
            ->assertJsonPath('message', __('wallet.business_not_found'));
    }

    public function test_payment_methods_list_active_with_direction_filter(): void
    {
        $user = User::factory()->create();
        $this->topupMethod(['name' => 'Both']);
        $this->topupMethod(['name' => 'TopOnly', 'supports_withdrawal' => false]);
        $this->topupMethod(['name' => 'Inactive', 'is_active' => false]);

        $this->withHeaders($this->bearer($user))->getJson('/api/payment-methods')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->withHeaders($this->bearer($user))->getJson('/api/payment-methods?for=withdrawal')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Both');
    }

    public function test_wallet_transactions_paginate(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => '0.00']);
        for ($i = 0; $i < 25; $i++) {
            WalletTransaction::create([
                'uuid' => (string) \Illuminate\Support\Str::uuid7(),
                'wallet_id' => $wallet->id,
                'type' => WalletTransactionTypeEnum::Topup,
                'amount' => '10000.00',
                'balance_after' => '0.00',
            ]);
        }

        $this->withHeaders($this->bearer($user))->getJson('/api/wallet/transactions?per_page=10')
            ->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 25);
    }
}
