<?php

namespace App\Models;

use App\Enums\PaymentProofStatus;
use App\Enums\WalletTransactionStatus;
use App\Enums\WalletTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * A single entry in a wallet's history: a top up or a withdrawal.
 *
 * A top up requires a payment method and its snapshot. A proof of payment is optional and, once uploaded, needs a review status.
 *
 * @property-read Wallet|null $wallet
 * @property-read PaymentMethod|null $paymentMethod
 * @property-read WalletTransactionSnapshot[] $snapshots
 */
class WalletTransaction extends Model
{
    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * Register the model's event hooks.
     *
     * @throws InvalidArgumentException When the fields required by the transaction type or proof are missing
     */
    protected static function booted(): void
    {
        static::creating(function (WalletTransaction $transaction): void {
            $transaction->uuid ??= (string) Str::uuid();

            if ($transaction->type === WalletTransactionType::Topup && $transaction->payment_method_id === null) {
                throw new InvalidArgumentException('A top up requires a payment method.');
            }
        });

        static::saving(function (WalletTransaction $transaction): void {
            if ($transaction->type === WalletTransactionType::Topup && $transaction->snapshot_payment_method === null) {
                throw new InvalidArgumentException('A top up requires a payment method snapshot.');
            }

            if ($transaction->proof_file !== null && $transaction->proof_status === null) {
                throw new InvalidArgumentException('An uploaded proof of payment requires a review status.');
            }
        });
    }

    /**
     * Get the wallet this transaction belongs to.
     *
     * @return BelongsTo<Wallet, $this>
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Get the payment method used for a top up, when it still exists.
     *
     * @return BelongsTo<PaymentMethod, $this>
     */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function userWithdrawal(): BelongsTo
    {
        return $this->belongsTo(UserWithdrawals::class);
    }

    /**
     * Get the recorded status timeline of this transaction, oldest first.
     *
     * @return HasMany<WalletTransactionSnapshot, $this>
     */
    /**
     * What the transaction pays for (an Order now; a booking later). Nullable for top ups and withdrawals.
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Only a top up that has no payment proof yet can be cancelled. Once a proof is uploaded, or for any
     * withdrawal, the transaction waits for admin and cancelling it would be hard to reverse.
     */
    public function isCancellable(): bool
    {
        return $this->status === WalletTransactionStatus::Pending
            && $this->type === WalletTransactionType::Topup
            && $this->proof_file === null;
    }

    /**
     * PDF invoices generated for this transaction, one per language.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(WalletInvoice::class, 'wallet_transaction_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(WalletTransactionSnapshot::class)->oldest();
    }

    /**
     * Route binding uses the public uuid, never the numeric id.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => WalletTransactionType::class,
            'status' => WalletTransactionStatus::class,
            'snapshot_payment_method' => 'array',
            'proof_status' => PaymentProofStatus::class,
            'amount' => 'integer',
            'fee' => 'integer',
            'due_at' => 'datetime',
        ];
    }
}
