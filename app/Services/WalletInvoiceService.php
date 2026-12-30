<?php

namespace App\Services;

use App\Enums\WalletInvoiceStatus;
use App\Enums\WalletTransactionType;
use App\Jobs\GenerateWalletInvoice;
use App\Models\User;
use App\Models\WalletInvoice;
use App\Models\WalletTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class WalletInvoiceService
{
    /** Carbon locale for each API language, used for the invoice date. */
    private const CARBON_LOCALES = ['id' => 'id', 'en' => 'en'];

    /**
     * Returns the invoice for this transaction in the current language, queuing its generation when needed.
     */
    public function request(WalletTransaction $transaction, User $user): WalletInvoice
    {
        $invoice = WalletInvoice::firstOrCreate(
            ['wallet_transaction_id' => $transaction->id, 'locale' => app()->getLocale()],
            ['status' => WalletInvoiceStatus::Pending, 'requested_by' => $user->id],
        );

        if ($invoice->wasRecentlyCreated) {
            GenerateWalletInvoice::dispatch($invoice->id);
        } elseif ($invoice->status === WalletInvoiceStatus::Failed) {
            $invoice->update([
                'status' => WalletInvoiceStatus::Pending,
                'error' => null,
                'requested_by' => $user->id,
            ]);
            GenerateWalletInvoice::dispatch($invoice->id);
        }

        return $invoice;
    }

    /**
     * Renders the PDF, stores it on the private disk and records its path. Runs inside the queue worker.
     */
    public function generate(WalletInvoice $invoice): void
    {
        $transaction = WalletTransaction::with(['userWithdrawal.withdrawalBanks', 'reference'])
            ->findOrFail($invoice->wallet_transaction_id);

        $previousLocale = app()->getLocale();
        app()->setLocale($invoice->locale);

        try {
            $pdf = Pdf::loadView('invoices.wallet-transaction', $this->viewData($transaction, $invoice->requester))
                ->setPaper('a6', 'portrait')
                ->output();

            $path = 'invoices/'.$invoice->uuid.'.pdf';
            Storage::disk('local')->put($path, $pdf);

            $invoice->update([
                'status' => WalletInvoiceStatus::Ready,
                'file_path' => $path,
                'error' => null,
            ]);
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(WalletTransaction $transaction, ?User $user): array
    {
        $withdrawal = $transaction->userWithdrawal;
        $locale = app()->getLocale();

        return [
            'transaction' => $transaction,
            'type' => match ($transaction->type) {
                WalletTransactionType::Topup => 'topup',
                WalletTransactionType::Withdrawal => 'withdrawal',
                WalletTransactionType::Expense => 'expense',
            },
            'createdAt' => $transaction->created_at
                ->locale(self::CARBON_LOCALES[$locale] ?? 'id')
                ->translatedFormat('l, d F Y H:i:s'),
            'customerName' => $user?->name ?? '-',
            'customerEmail' => $user ? $this->maskEmail($user->email) : '-',
            'paymentMethod' => $transaction->snapshot_payment_method,
            'destination' => $withdrawal === null ? null : [
                'bank' => $withdrawal->withdrawalBanks?->name,
                'account_name' => $withdrawal->name,
                'account_number' => $this->maskAccountNumber($withdrawal->account_number),
            ],
            'order' => $transaction->reference,
            'logoPath' => resource_path('images/logo-horizontal.png'),
            'qrBase64' => base64_encode(QrCode::format('svg')->size(200)->margin(0)->generate($transaction->uuid)),
        ];
    }

    /** Shows the first two characters of the email and hides the rest of the local part. */
    private function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2) + [1 => ''];

        return mb_substr($local, 0, 2).str_repeat('*', max(3, mb_strlen($local) - 2)).'@'.$domain;
    }

    /** Shows only the last four digits of an account number. */
    private function maskAccountNumber(string $accountNumber): string
    {
        return str_repeat('*', max(0, strlen($accountNumber) - 4)).substr($accountNumber, -4);
    }
}
