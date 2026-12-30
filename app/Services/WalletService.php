<?php

namespace App\Services;

use App\Enums\AdminFeeType;
use App\Enums\PaymentProofStatus;
use App\Enums\Role;
use App\Enums\WalletTransactionStatus;
use App\Enums\WalletTransactionType;
use App\Enums\WalletType;
use App\Models\Business;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\UserWithdrawals;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WalletService
{
    private const PROOF_DISK = 'local';

    private const PROOF_DIRECTORY = 'wallet/proofs';

    private const PROCESSING_DAYS = 7;

    public function wallets(User $user): Collection
    {
        $wallets = collect([$this->individualWallet($user)]);

        if ($user->role === Role::BusinessOwner) {
            foreach (Business::where('owner_id', $user->id)->get() as $business) {
                $wallets->push($this->businessWallet($business));
            }
        }

        return $wallets;
    }

    public function individualWallet(User $user): Wallet
    {
        return Wallet::createOrFirst(
            ['user_id' => $user->id],
            ['type' => WalletType::Individual],
        );
    }

    public function businessWallet(Business $business): Wallet
    {
        return Wallet::createOrFirst(
            ['business_id' => $business->id],
            ['type' => WalletType::Business],
        );
    }

    public function topup(Wallet $wallet, PaymentMethod $method, int $amount, ?UploadedFile $proof, ?string $proofMessage): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $method, $amount, $proof, $proofMessage) {
            $transaction = $wallet->transactions()->create([
                'type' => WalletTransactionType::Topup,
                'status' => WalletTransactionStatus::Pending,
                'payment_method_id' => $method->id,
                'snapshot_payment_method' => [
                    'name' => $method->name,
                    'category' => $method->category?->name,
                    'account_name' => $method->account_name,
                    'account_number' => $method->account_number,
                    'admin_fee_type' => $method->admin_fee_type->value,
                    'admin_fee' => $method->admin_fee,
                    'instructions' => $method->instructions,
                    'presentation' => $method->presentation,
                ],
                'amount' => $amount,
                'fee' => $this->adminFee($method, $amount),
            ]);

            if ($proof !== null) {
                $this->storeProof($transaction, $proof, $proofMessage);
            }

            $this->recordSnapshot($transaction);

            return $transaction;
        });
    }

    public function attachProof(WalletTransaction $transaction, UploadedFile $proof, ?string $proofMessage): WalletTransaction
    {
        return DB::transaction(function () use ($transaction, $proof, $proofMessage) {
            $locked = $this->lockTransaction($transaction);

            if ($locked->type !== WalletTransactionType::Topup || $locked->status !== WalletTransactionStatus::Pending) {
                throw ValidationException::withMessages([
                    'proof' => [__('wallet.proof_not_allowed')],
                ]);
            }

            $previous = $locked->proof_file;

            $this->storeProof($locked, $proof, $proofMessage);

            if ($previous !== null) {
                Storage::disk(self::PROOF_DISK)->delete($previous);
            }

            return $locked;
        });
    }

    public function withdraw(Wallet $wallet, UserWithdrawals $account, int $amount): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $account, $amount) {
            $locked = $this->lockWallet($wallet->id);
            $bank = $account->withdrawalBanks;

            if ($bank === null) {
                throw ValidationException::withMessages([
                    'user_withdrawal_id' => [__('wallet.account_unavailable')],
                ]);
            }

            $total = $amount + $bank->fee;
            $this->ensureBalance($locked, $total);

            $locked->decrement('balance', $total);

            $transaction = $locked->transactions()->create([
                'type' => WalletTransactionType::Withdrawal,
                'status' => WalletTransactionStatus::Pending,
                'user_withdrawal_id' => $account->id,
                'amount' => $amount,
                'fee' => $bank->fee,
                'due_at' => now()->addDays(self::PROCESSING_DAYS),
            ]);

            $this->recordSnapshot($transaction);

            return $transaction;
        });
    }

    /**
     * Pays a marketplace order from the wallet. Called by the system only (never from a request).
     */
    public function payOrder(Wallet $wallet, Order $order): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $order) {
            $locked = $this->lockWallet($wallet->id);
            $amount = (int) $order->total_amount;

            $this->ensureBalance($locked, $amount);

            $locked->decrement('balance', $amount);

            $transaction = $locked->transactions()->create([
                'type' => WalletTransactionType::Expense,
                'status' => WalletTransactionStatus::Completed,
                'amount' => $amount,
                'fee' => 0,
                'description' => 'Order #'.$order->id,
                'reference_type' => Order::class,
                'reference_id' => $order->id,
            ]);

            $this->recordSnapshot($transaction);

            return $transaction;
        });
    }

    public function cancel(WalletTransaction $transaction): WalletTransaction
    {
        return DB::transaction(function () use ($transaction) {
            $locked = $this->lockTransaction($transaction);

            $this->ensurePending($locked);

            if ($locked->type === WalletTransactionType::Withdrawal) {
                $this->lockWallet($locked->wallet_id)->increment('balance', $locked->amount + $locked->fee);
            }

            $locked->status = WalletTransactionStatus::Cancelled;
            $locked->save();

            $this->recordSnapshot($locked);

            return $locked;
        });
    }

    public function review(WalletTransaction $transaction, string $action, ?string $note): WalletTransaction
    {
        return DB::transaction(function () use ($transaction, $action, $note) {
            $locked = $this->lockTransaction($transaction);

            $this->ensurePending($locked);

            $wallet = $this->lockWallet($locked->wallet_id);
            $approve = $action === 'approve';

            if ($locked->type === WalletTransactionType::Topup && $approve) {
                $wallet->increment('balance', $locked->amount);
            }

            if ($locked->type === WalletTransactionType::Withdrawal && ! $approve) {
                $wallet->increment('balance', $locked->amount + $locked->fee);
            }

            if ($locked->type === WalletTransactionType::Topup && $locked->proof_file !== null) {
                $locked->proof_status = $approve ? PaymentProofStatus::Approved : PaymentProofStatus::Rejected;
            }

            $locked->status = match ($action) {
                'approve' => WalletTransactionStatus::Completed,
                'reject' => WalletTransactionStatus::Cancelled,
                'fail' => WalletTransactionStatus::Failed,
            };
            $locked->save();

            $this->recordSnapshot($locked, $note);

            return $locked;
        });
    }

    public function filterTransactions(Builder $query, ?string $type, ?string $status, bool $overdue): Builder
    {
        if ($type !== null) {
            $query->where('type', $this->enumCase(WalletTransactionType::class, $type)->value);
        }

        if ($status !== null) {
            $query->where('status', $this->enumCase(WalletTransactionStatus::class, $status)->value);
        }

        if ($overdue) {
            $query->where('type', WalletTransactionType::Withdrawal->value)
                ->where('status', WalletTransactionStatus::Pending->value)
                ->where('due_at', '<', now());
        }

        return $query;
    }

    public function enumCase(string $enumClass, string $slug): BackedEnum
    {
        return collect($enumClass::cases())->firstWhere(
            fn ($case) => Str::snake($case->name) === $slug
        );
    }

    private function storeProof(WalletTransaction $transaction, UploadedFile $proof, ?string $proofMessage): void
    {
        $transaction->update([
            'proof_file' => $proof->store(self::PROOF_DIRECTORY, self::PROOF_DISK),
            'proof_message' => $proofMessage,
            'proof_status' => PaymentProofStatus::Pending,
        ]);
    }

    private function lockTransaction(WalletTransaction $transaction): WalletTransaction
    {
        return WalletTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
    }

    private function lockWallet(int $walletId): Wallet
    {
        return Wallet::query()->lockForUpdate()->findOrFail($walletId);
    }

    private function ensurePending(WalletTransaction $transaction): void
    {
        if ($transaction->status !== WalletTransactionStatus::Pending) {
            throw ValidationException::withMessages([
                'action' => [__('wallet.not_pending')],
            ]);
        }
    }

    private function ensureBalance(Wallet $wallet, int $required): void
    {
        if ($wallet->balance < $required) {
            throw ValidationException::withMessages([
                'amount' => [__('wallet.insufficient_balance')],
            ]);
        }
    }

    private function adminFee(PaymentMethod $method, int $amount): int
    {
        if ($method->admin_fee_type === AdminFeeType::Percentage) {
            return (int) round($amount * $method->admin_fee / 100);
        }

        return $method->admin_fee;
    }

    private function recordSnapshot(WalletTransaction $transaction, ?string $note = null): void
    {
        $transaction->snapshots()->create([
            'status' => $transaction->status,
            'note' => $note,
        ]);
    }
}
