<?php

namespace App\Services;

use App\Enums\FeeTypeEnum;
use App\Enums\WalletTransactionStatusEnum;
use App\Enums\WalletTransactionTypeEnum;
use App\Models\Businesses;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Exclusive owner of the wallets and wallet_transactions tables.
 *
 * Ledger rows are written here and nowhere else. topup()/withdraw() return
 * machine status codes ('ok', 'unavailable', 'below_min', 'above_max',
 * 'insufficient') for the caller to translate - this service throws no
 * validation errors and carries no message strings.
 *
 * Money model per owner policy: every regular user has a personal wallet;
 * business accounts never do - their funds live in the business wallet,
 * operated only by the OWNER employee.
 */
class WalletService
{
    /**
     * The personal wallet of a regular user, created on first call.
     *
     * @param User $user The account.
     * @return Wallet|null Null when the account is a business account, which
     *         uses ensureBusinessWallet() instead of a personal wallet.
     */
    public function ensureUserWallet(User $user): ?Wallet
    {
        if ($user->is_business_account) {
            return null;
        }

        return Wallet::firstOrCreate(['user_id' => $user->id], ['balance' => 0]);
    }

    /**
     * The wallet of a business, created on first call.
     *
     * @param Businesses $business The business record.
     * @return Wallet The existing or freshly opened business wallet.
     */
    public function ensureBusinessWallet(Businesses $business): Wallet
    {
        return Wallet::firstOrCreate(['business_id' => $business->id], ['balance' => 0]);
    }

    /**
     * The single platform escrow wallet, created on first call.
     *
     * @return Wallet The wallet whose user_id and business_id are both null,
     *         holding paid-but-not-yet-settled order funds.
     */
    public function escrowWallet(): Wallet
    {
        return Wallet::firstOrCreate(['user_id' => null, 'business_id' => null], ['balance' => 0]);
    }

    /**
     * Newest-first ledger page for one wallet, payment method attached.
     *
     * @param Wallet $wallet The target wallet.
     * @param int $perPage Rows per page.
     * @return LengthAwarePaginator WalletTransaction pages ordered by id desc.
     */
    public function transactions(Wallet $wallet, int $perPage = 20): LengthAwarePaginator
    {
        return $wallet->transactions()
            ->with('paymentMethod')
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Compute a channel fee for an amount in one direction.
     *
     * @param PaymentMethod $method The channel row.
     * @param string $direction 'topup' or 'withdrawal'.
     * @param float $amount Base amount.
     * @return float Fee rounded to 2 decimals (flat: fixed value;
     *         percent: amount x value / 100).
     */
    public function feeFor(PaymentMethod $method, string $direction, float $amount): float
    {
        $type = $direction === 'topup' ? $method->topup_fee_type : $method->withdrawal_fee_type;
        $value = (float) ($direction === 'topup' ? $method->topup_fee_value : $method->withdrawal_fee_value);

        return round($type === FeeTypeEnum::Percent ? $amount * $value / 100 : $value, 2);
    }

    /**
     * Register a pending top-up ledger row.
     *
     * No balance moves here: funds credit only when an external party
     * (payment gateway or admin) marks the row 'success', so a top-up can
     * never mint money before payment proof exists.
     *
     * @param Wallet $wallet Target wallet.
     * @param PaymentMethod $method Channel to top up through.
     * @param float $amount Requested deposit amount.
     * @return array{status: string, transaction?: WalletTransaction} 'ok' with
     *         the created row, or 'unavailable' / 'below_min' / 'above_max'
     *         when the method rejects the request.
     */
    public function topup(Wallet $wallet, PaymentMethod $method, float $amount): array
    {
        if (!$method->is_active || !$method->supports_topup) {
            return ['status' => 'unavailable'];
        }
        if ($method->min_topup !== null && $amount < (float) $method->min_topup) {
            return ['status' => 'below_min'];
        }
        if ($method->max_topup !== null && $amount > (float) $method->max_topup) {
            return ['status' => 'above_max'];
        }

        $tx = $this->record($wallet, WalletTransactionTypeEnum::Topup, $amount, $this->feeFor($method, 'topup', $amount), $method, [
            'account_number' => null,
            'account_name' => null,
            'method_name' => $method->name,
            'fee_type' => $method->topup_fee_type->wire(),
            'fee_value' => $method->topup_fee_value,
        ], WalletTransactionStatusEnum::Pending);

        return ['status' => 'ok', 'transaction' => $tx];
    }

    /**
     * Request a withdrawal: debit now, payout stays pending.
     *
     * The sender bears the fee ON TOP of the amount (total debit = amount +
     * fee; the receiving account is credited the full amount). Debit and
     * ledger row share one transaction under a row lock, so concurrent
     * withdrawals can never overdraw the wallet.
     *
     * @param Wallet $wallet Source wallet.
     * @param PaymentMethod $method Payout channel.
     * @param float $amount Net amount to pay out to the destination.
     * @param string $accountNumber Destination bank/e-money account number.
     * @param string $accountName Holder name at the destination.
     * @return array{status: string, transaction?: WalletTransaction} 'ok' with
     *         the created row, or 'unavailable' / 'below_min' / 'above_max' /
     *         'insufficient'.
     */
    public function withdraw(Wallet $wallet, PaymentMethod $method, float $amount, string $accountNumber, string $accountName): array
    {
        if (!$method->is_active || !$method->supports_withdrawal) {
            return ['status' => 'unavailable'];
        }
        if ($method->min_withdrawal !== null && $amount < (float) $method->min_withdrawal) {
            return ['status' => 'below_min'];
        }
        if ($method->max_withdrawal !== null && $amount > (float) $method->max_withdrawal) {
            return ['status' => 'above_max'];
        }

        $fee = $this->feeFor($method, 'withdrawal', $amount);
        $total = round($amount + $fee, 2);

        return DB::transaction(function () use ($wallet, $method, $amount, $fee, $total, $accountNumber, $accountName): array {
            $locked = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            if ((float) $locked->balance < $total) {
                return ['status' => 'insufficient'];
            }

            $locked->decrement('balance', $total);
            $locked->refresh();

            $tx = $this->record($locked, WalletTransactionTypeEnum::Withdrawal, $amount, $fee, $method, [
                'account_number' => $accountNumber,
                'account_name' => $accountName,
                'method_name' => $method->name,
                'fee_type' => $method->withdrawal_fee_type->wire(),
                'fee_value' => $method->withdrawal_fee_value,
            ], WalletTransactionStatusEnum::Pending);

            return ['status' => 'ok', 'transaction' => $tx];
        });
    }

    /**
     * Insert one ledger row capturing the wallet balance at write time.
     *
     * @param Wallet $wallet Wallet the row belongs to.
     * @param WalletTransactionTypeEnum $type Ledger type.
     * @param float $amount Positive magnitude.
     * @param float $fee Channel fee captured at request time.
     * @param PaymentMethod $method Channel used.
     * @param array<string, mixed> $meta Destination and fee snapshot.
     * @param WalletTransactionStatusEnum $status Row status (pending here; success on confirmation).
     * @return WalletTransaction The persisted row.
     */
    private function record(
        Wallet $wallet,
        WalletTransactionTypeEnum $type,
        float $amount,
        float $fee,
        PaymentMethod $method,
        array $meta,
        WalletTransactionStatusEnum $status,
    ): WalletTransaction {
        return WalletTransaction::create([
            'uuid' => (string) Str::uuid7(),
            'wallet_id' => $wallet->id,
            'type' => $type,
            'amount' => $amount,
            'fee' => $fee,
            'balance_after' => $wallet->balance,
            'status' => $status,
            'payment_method_id' => $method->id,
            'meta' => $meta,
        ]);
    }
}
