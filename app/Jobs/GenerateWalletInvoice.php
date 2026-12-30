<?php

namespace App\Jobs;

use App\Enums\WalletInvoiceStatus;
use App\Models\WalletInvoice;
use App\Services\WalletInvoiceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

/**
 * Renders a wallet invoice PDF in the background so web requests stay light.
 */
class GenerateWalletInvoice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public int $backoff = 10;

    public function __construct(public int $walletInvoiceId) {}

    public function handle(WalletInvoiceService $service): void
    {
        $service->generate(WalletInvoice::findOrFail($this->walletInvoiceId));
    }

    /**
     * Marks the invoice as failed so the user can request it again.
     */
    public function failed(Throwable $exception): void
    {
        WalletInvoice::find($this->walletInvoiceId)?->update([
            'status' => WalletInvoiceStatus::Failed,
            'error' => Str::limit($exception->getMessage(), 500),
        ]);
    }
}
