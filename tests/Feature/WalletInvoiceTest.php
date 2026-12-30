<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Enums\WalletInvoiceStatus;
use App\Enums\WalletTransactionStatus;
use App\Enums\WalletTransactionType;
use App\Jobs\GenerateWalletInvoice;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletInvoice;
use App\Models\WalletTransaction;
use App\Services\WalletInvoiceService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class WalletInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /**
     * @return array{0: Wallet, 1: WalletTransaction}
     */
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

    private function invoiceUrl(Wallet $wallet, WalletTransaction $transaction, string $suffix = ''): string
    {
        return "/api/wallets/{$wallet->id}/transactions/{$transaction->uuid}/invoice{$suffix}";
    }

    /**
     * Runs the queued job the way the worker would.
     */
    private function runQueuedInvoice(WalletTransaction $transaction): void
    {
        $invoice = WalletInvoice::where('wallet_transaction_id', $transaction->id)->firstOrFail();

        (new GenerateWalletInvoice($invoice->id))->handle(app(WalletInvoiceService::class));
    }

    public function test_request_queues_the_invoice_and_returns_accepted(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        [$wallet, $transaction] = $this->withdrawal($user, WalletTransactionStatus::Completed);

        $this->actingAs($user, 'sanctum')
            ->postJson($this->invoiceUrl($wallet, $transaction))
            ->assertAccepted()
            ->assertJsonPath('data.status', 'pending');

        Queue::assertPushed(GenerateWalletInvoice::class, 1);
    }

    public function test_queued_invoice_becomes_ready_and_downloads_as_pdf(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        [$wallet, $transaction] = $this->withdrawal($user, WalletTransactionStatus::Completed);

        $this->actingAs($user, 'sanctum')->postJson($this->invoiceUrl($wallet, $transaction))->assertAccepted();
        $this->actingAs($user, 'sanctum')
            ->getJson($this->invoiceUrl($wallet, $transaction))
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');
        $this->actingAs($user, 'sanctum')->get($this->invoiceUrl($wallet, $transaction, '/file'))->assertNotFound();

        $this->runQueuedInvoice($transaction);

        $this->actingAs($user, 'sanctum')
            ->getJson($this->invoiceUrl($wallet, $transaction))
            ->assertJsonPath('data.status', 'ready');

        $invoice = WalletInvoice::where('wallet_transaction_id', $transaction->id)->firstOrFail();
        Storage::disk('local')->assertExists($invoice->file_path);

        $this->actingAs($user, 'sanctum')
            ->get($this->invoiceUrl($wallet, $transaction, '/file'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_invoice_cannot_be_requested_before_the_transaction_completes(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        [$wallet, $transaction] = $this->withdrawal($user, WalletTransactionStatus::Pending);

        $this->actingAs($user, 'sanctum')
            ->postJson($this->invoiceUrl($wallet, $transaction))
            ->assertNotFound();

        Queue::assertNothingPushed();
    }

    public function test_other_users_cannot_request_the_invoice(): void
    {
        Queue::fake();
        $owner = User::factory()->create();
        [$wallet, $transaction] = $this->withdrawal($owner, WalletTransactionStatus::Completed);
        $stranger = User::factory()->create();

        $this->actingAs($stranger, 'sanctum')
            ->postJson($this->invoiceUrl($wallet, $transaction))
            ->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_failed_invoice_can_be_requested_again(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        [$wallet, $transaction] = $this->withdrawal($user, WalletTransactionStatus::Completed);

        $this->actingAs($user, 'sanctum')->postJson($this->invoiceUrl($wallet, $transaction))->assertAccepted();
        $invoice = WalletInvoice::where('wallet_transaction_id', $transaction->id)->firstOrFail();

        (new GenerateWalletInvoice($invoice->id))->failed(new RuntimeException('render failed'));
        $invoice->refresh();
        $this->assertSame(WalletInvoiceStatus::Failed, $invoice->status);

        $this->actingAs($user, 'sanctum')
            ->postJson($this->invoiceUrl($wallet, $transaction))
            ->assertAccepted()
            ->assertJsonPath('data.status', 'pending');

        Queue::assertPushed(GenerateWalletInvoice::class, 2);
        $this->assertSame(WalletInvoiceStatus::Pending, $invoice->fresh()->status);
    }

    public function test_order_payment_is_recorded_on_the_wallet_and_linked_to_the_order(): void
    {
        Queue::fake();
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
            ->postJson($this->invoiceUrl($wallet, $transaction))
            ->assertAccepted();
    }
}
