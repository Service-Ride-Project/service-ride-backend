<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Enums\WalletTransactionStatus;
use App\Enums\WalletTransactionType;
use App\Models\Order;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function withdrawal(User $user, WalletTransactionStatus $status): array
    {
        $wallet = app(WalletService::class)->individualWallet($user);
        $transaction = $wallet->transactions()->create([
            'type' => WalletTransactionType::Withdrawal,
            'status' => $status,
            'amount' => 50000,
            'fee' => 6500,
            'description' => 'Tarik saldo',
        ]);

        return [$wallet, $transaction];
    }

    public function test_owner_downloads_invoice_of_a_completed_transaction_as_pdf(): void
    {
        $user = User::factory()->create();
        [$wallet, $transaction] = $this->withdrawal($user, WalletTransactionStatus::Completed);

        $this->actingAs($user, 'sanctum')
            ->get("/api/wallets/{$wallet->id}/transactions/{$transaction->uuid}/invoice")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_invoice_is_not_available_before_the_transaction_completes(): void
    {
        $user = User::factory()->create();
        [$wallet, $transaction] = $this->withdrawal($user, WalletTransactionStatus::Pending);

        $this->actingAs($user, 'sanctum')
            ->get("/api/wallets/{$wallet->id}/transactions/{$transaction->uuid}/invoice")
            ->assertNotFound();
    }

    public function test_other_users_cannot_download_the_invoice(): void
    {
        $owner = User::factory()->create();
        [$wallet, $transaction] = $this->withdrawal($owner, WalletTransactionStatus::Completed);
        $stranger = User::factory()->create();

        $this->actingAs($stranger, 'sanctum')
            ->get("/api/wallets/{$wallet->id}/transactions/{$transaction->uuid}/invoice")
            ->assertForbidden();
    }

    public function test_order_payment_is_recorded_on_the_wallet_and_linked_to_the_order(): void
    {
        $user = User::factory()->create(['email' => 'budi.santoso@example.com']);
        $wallet = app(WalletService::class)->individualWallet($user);
        $wallet->update(['balance' => 200000]);
        $order = Order::forceCreate([
            'type' => OrderType::Offline,
            'customer_name' => 'Walk-in',
            'customer_phone' => '08123456789',
            'status' => 2,
            'total_amount' => 80000,
        ]);

        $transaction = app(WalletService::class)->payOrder($wallet, $order);

        $this->assertSame(120000, $wallet->fresh()->balance);
        $this->assertSame(Order::class, $transaction->reference_type);
        $this->assertSame($order->id, $transaction->reference_id);

        $this->actingAs($user, 'sanctum')
            ->get("/api/wallets/{$wallet->id}/transactions/{$transaction->uuid}/invoice")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
