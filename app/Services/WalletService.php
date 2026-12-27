<?php

namespace App\Services;

use App\Enums\FeeTypeEnum;
use App\Enums\UserAccountRoleEnum;
use App\Enums\WalletActionResultEnum;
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
 * a WalletActionResultEnum (plus the created row on Ok); the controller
 * translates it - this service throws no validation errors and carries no
 * message strings.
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
     * @return Wallet|null Null for business accounts, which keep funds in
     *         ensureBusinessWallet(); super admin accounts do get one.
     */
    public function ensureUserWallet(User $user): ?Wallet
    {
        if ($user->role === UserAccountRoleEnum::Business) {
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
     * @param WalletTransactionTypeEnum $direction Topup or Withdrawal only.
     * @param float $amount Base amount.
     * @return float Fee rounded to 2 decimals (Flat: fixed value;
     *         Percent: amount x value / 100).
     * @throws \InvalidArgumentException When a direction other than
     *         Topup/Withdrawal is passed (fee rules exist only for those).
     */
    public function feeFor(PaymentMethod $method, WalletTransactionTypeEnum $direction, float $amount): float
    {
        if (!in_array($direction, [WalletTransactionTypeEnum::Topup, WalletTransactionTypeEnum::Withdrawal], true)) {
            throw new \InvalidArgumentException('Fee rules exist only for topup and withdrawal directions.');
        }

        $isTopup = $direction === WalletTransactionTypeEnum::Topup;
        $type = $isTopup ? $method->topup_fee_type : $method->withdrawal_fee_type;
        $value = (float) ($isTopup ? $method->topup_fee_value : $method->withdrawal_fee_value);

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
     * @return array{status: WalletActionResultEnum, transaction?: WalletTransaction} Ok with
     *         the created row, or Unavailable / BelowMin / AboveMax when the
     *         method rejects the request.
     */
    public function topup(Wallet $wallet, PaymentMethod $method, float $amount): array
    {
        if (!$method->is_active || !$method->supports_topup) {
            return ['status' => WalletActionResultEnum::Unavailable];
        }
        if ($method->min_topup !== null && $amount < (float) $method->min_topup) {
            return ['status' => WalletActionResultEnum::BelowMin];
        }
        if ($method->max_topup !== null && $amount > (float) $method->max_topup) {
            return ['status' => WalletActionResultEnum::AboveMax];
        }

        $tx = $this->record($wallet, WalletTransactionTypeEnum::Topup, $amount, $this->feeFor($method, WalletTransactionTypeEnum::Topup, $amount), $method, [
            'account_number' => null,
            'account_name' => null,
            'method_name' => $method->name,
            'fee_type' => $method->topup_fee_type->wire(),
            'fee_value' => $method->topup_fee_value,
        ], WalletTransactionStatusEnum::Pending);

        return ['status' => WalletActionResultEnum::Ok, 'transaction' => $tx];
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
     * @return array{status: WalletActionResultEnum, transaction?: WalletTransaction} Ok with
     *         the created row, or Unavailable / BelowMin / AboveMax /
     *         Insufficient.
     */
    public function withdraw(Wallet $wallet, PaymentMethod $method, float $amount, string $accountNumber, string $accountName): array
    {
        if (!$method->is_active || !$method->supports_withdrawal) {
            return ['status' => WalletActionResultEnum::Unavailable];
        }
        if ($method->min_withdrawal !== null && $amount < (float) $method->min_withdrawal) {
            return ['status' => WalletActionResultEnum::BelowMin];
        }
        if ($method->max_withdrawal !== null && $amount > (float) $method->max_withdrawal) {
            return ['status' => WalletActionResultEnum::AboveMax];
        }

        $fee = $this->feeFor($method, WalletTransactionTypeEnum::Withdrawal, $amount);
        $total = round($amount + $fee, 2);

        return DB::transaction(function () use ($wallet, $method, $amount, $fee, $total, $accountNumber, $accountName): array {
            $locked = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            if ((float) $locked->balance < $total) {
                return ['status' => WalletActionResultEnum::Insufficient];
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

            return ['status' => WalletActionResultEnum::Ok, 'transaction' => $tx];
        });
    }

    /**
     * Pay for an order: move the grand total from the buyer into escrow.
     *
     * Both ledger rows share one transaction under a row lock on the buyer
     * wallet, so concurrent checkouts can never overdraw it. The order is
     * paid the moment this returns Ok; settlement to businesses is a separate
     * later movement.
     *
     * @param Wallet $buyer Wallet being debited.
     * @param Wallet $escrow Platform wallet being credited.
     * @param float $amount Grand total to move.
     * @param \App\Models\Order $order Order the payment belongs to.
     * @param array<string, mixed> $meta Snapshot stored on both rows.
     * @return array{status: WalletActionResultEnum, order?: \App\Models\Order} Ok when the
     *         money moved, or Insufficient when the balance was too low
     *         (nothing is written in that case).
     */
    public function purchase(Wallet $buyer, Wallet $escrow, float $amount, \App\Models\Order $order, array $meta): array
    {
        return DB::transaction(function () use ($buyer, $escrow, $amount, $order, $meta): array {
            $locked = Wallet::query()->whereKey($buyer->id)->lockForUpdate()->firstOrFail();

            if ((float) $locked->balance < $amount) {
                return ['status' => WalletActionResultEnum::Insufficient];
            }

            $locked->decrement('balance', $amount);
            $escrow->increment('balance', $amount);
            $locked->refresh();
            $escrow->refresh();

            $this->record($locked, WalletTransactionTypeEnum::Purchase, $amount, 0.0, null, $meta, WalletTransactionStatusEnum::Success, $order);
            $this->record($escrow, WalletTransactionTypeEnum::Purchase, $amount, 0.0, null, $meta, WalletTransactionStatusEnum::Success, $order);

            return ['status' => WalletActionResultEnum::Ok];
        });
    }

    /**
     * Return escrowed funds to the buyer after a cancellation.
     *
     * @param Wallet $escrow Platform wallet being debited.
     * @param Wallet $buyer Wallet receiving the money back.
     * @param float $amount Amount originally paid.
     * @param \App\Models\Order $order Order being refunded.
     * @param array<string, mixed> $meta Snapshot stored on both rows.
     * @return void
     */
    public function refund(Wallet $escrow, Wallet $buyer, float $amount, \App\Models\Order $order, array $meta): void
    {
        DB::transaction(function () use ($escrow, $buyer, $amount, $order, $meta): void {
            $lockedEscrow = Wallet::query()->whereKey($escrow->id)->lockForUpdate()->firstOrFail();
            $lockedBuyer = Wallet::query()->whereKey($buyer->id)->lockForUpdate()->firstOrFail();

            $lockedEscrow->decrement('balance', $amount);
            $lockedBuyer->increment('balance', $amount);
            $lockedEscrow->refresh();
            $lockedBuyer->refresh();

            $this->record($lockedEscrow, WalletTransactionTypeEnum::Refund, $amount, 0.0, null, $meta, WalletTransactionStatusEnum::Success, $order);
            $this->record($lockedBuyer, WalletTransactionTypeEnum::Refund, $amount, 0.0, null, $meta, WalletTransactionStatusEnum::Success, $order);
        });
    }

    /**
     * Release escrowed money to a business wallet once its share of an order is
     * delivered. Both ledger rows are written in the same transaction.
     *
     * @param Wallet $escrow Platform wallet being debited; it must hold at least $amount.
     * @param Wallet $business Business wallet receiving the payout.
     * @param float $amount Positive payout amount.
     * @param \App\Models\Order $order Order the payout belongs to.
     * @param array<string, mixed> $meta Snapshot stored on both rows.
     * @return void
     * @throws \Illuminate\Database\QueryException When a write fails; nothing moves.
     */
    public function settle(Wallet $escrow, Wallet $business, float $amount, \App\Models\Order $order, array $meta): void
    {
        DB::transaction(function () use ($escrow, $business, $amount, $order, $meta): void {
            $lockedEscrow = Wallet::query()->whereKey($escrow->id)->lockForUpdate()->firstOrFail();
            $lockedBusiness = Wallet::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();

            $lockedEscrow->decrement('balance', $amount);
            $lockedBusiness->increment('balance', $amount);
            $lockedEscrow->refresh();
            $lockedBusiness->refresh();

            $this->record($lockedEscrow, WalletTransactionTypeEnum::Settlement, $amount, 0.0, null, $meta, WalletTransactionStatusEnum::Success, $order);
            $this->record($lockedBusiness, WalletTransactionTypeEnum::Settlement, $amount, 0.0, null, $meta, WalletTransactionStatusEnum::Success, $order);
        });
    }

    /**
     * Insert one ledger row capturing the wallet balance at write time.
     *
     * @param Wallet $wallet Wallet the row belongs to.
     * @param WalletTransactionTypeEnum $type Ledger type.
     * @param float $amount Positive magnitude.
     * @param float $fee Channel fee captured at request time.
     * @param PaymentMethod|null $method Channel used, null for wallet-internal moves.
     * @param array<string, mixed> $meta Snapshot of the operation.
     * @param WalletTransactionStatusEnum $status Row status (pending here; success on confirmation).
     * @param \App\Models\Order|null $order Marketplace order this row references.
     * @return WalletTransaction The persisted row.
     */
    private function record(
        Wallet $wallet,
        WalletTransactionTypeEnum $type,
        float $amount,
        float $fee,
        ?PaymentMethod $method,
        array $meta,
        WalletTransactionStatusEnum $status,
        ?\App\Models\Order $order = null,
    ): WalletTransaction {
        return WalletTransaction::create([
            'uuid' => (string) Str::uuid7(),
            'wallet_id' => $wallet->id,
            'type' => $type,
            'amount' => $amount,
            'fee' => $fee,
            'balance_after' => $wallet->balance,
            'status' => $status,
            'payment_method_id' => $method?->id,
            'meta' => $meta,
            'reference_type' => $order === null ? null : \App\Models\Order::class,
            'reference_id' => $order?->id,
        ]);
    }
}
