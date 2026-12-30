<?php

namespace Tests\Feature;

use App\Enums\PaymentProofStatus;
use App\Enums\WalletTransactionStatus;
use App\Enums\WalletTransactionType;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletCancelTest extends TestCase
{
    use RefreshDatabase;

    private function transaction(User $user, WalletTransactionType $type, bool $withProof = false): array
    {
        $wallet = app(WalletService::class)->individualWallet($user);
        $wallet->update(['balance' => 100000]);

        $transaction = $wallet->transactions()->create([
            'type' => $type,
            'status' => WalletTransactionStatus::Pending,
            'amount' => 50000,
            'fee' => 0,
            'description' => 'Test',
            'proof_file' => $withProof ? 'wallet/proofs/proof.jpg' : null,
            'proof_status' => $withProof ? PaymentProofStatus::Pending : null,
            'payment_method_id' => $type === WalletTransactionType::Topup ? PaymentMethod::forceCreate([
                'name' => 'BCA',
                'account_name' => 'PT Service Ride',
                'account_number' => '1234567890',
                'admin_fee_type' => 1,
                'admin_fee' => 0,
                'is_active' => true,
            ])->id : null,
            'snapshot_payment_method' => $type === WalletTransactionType::Topup ? ['name' => 'BCA', 'presentation' => 'code'] : null,
        ]);

        return [$wallet, $transaction];
    }

    public function test_top_up_without_proof_can_be_cancelled(): void
    {
        $user = User::factory()->create();
        [$wallet, $transaction] = $this->transaction($user, WalletTransactionType::Topup);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/wallets/{$wallet->id}/transactions/{$transaction->uuid}/cancel")
            ->assertOk();

        $this->assertSame(WalletTransactionStatus::Cancelled, $transaction->fresh()->status);
    }

    public function test_top_up_waiting_for_admin_cannot_be_cancelled(): void
    {
        $user = User::factory()->create();
        [$wallet, $transaction] = $this->transaction($user, WalletTransactionType::Topup, withProof: true);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/wallets/{$wallet->id}/transactions/{$transaction->uuid}/cancel")
            ->assertUnprocessable();

        $this->assertSame(WalletTransactionStatus::Pending, $transaction->fresh()->status);
    }

    public function test_withdrawal_cannot_be_cancelled_and_balance_is_untouched(): void
    {
        $user = User::factory()->create();
        [$wallet, $transaction] = $this->transaction($user, WalletTransactionType::Withdrawal);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/wallets/{$wallet->id}/transactions/{$transaction->uuid}/cancel")
            ->assertUnprocessable();

        $this->assertSame(WalletTransactionStatus::Pending, $transaction->fresh()->status);
        $this->assertSame(100000, $wallet->fresh()->balance);
    }

    public function test_resource_tells_the_frontend_when_cancel_is_allowed(): void
    {
        $user = User::factory()->create();
        [$wallet, $free] = $this->transaction($user, WalletTransactionType::Topup);
        [, $withProof] = $this->transaction($user, WalletTransactionType::Topup, withProof: true);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/wallets/{$wallet->id}/transactions/{$free->uuid}")
            ->assertJsonPath('data.can_cancel', true);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/wallets/{$wallet->id}/transactions/{$withProof->uuid}")
            ->assertJsonPath('data.can_cancel', false);
    }
}
