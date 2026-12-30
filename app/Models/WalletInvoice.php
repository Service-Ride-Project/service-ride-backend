<?php

namespace App\Models;

use App\Enums\WalletInvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A generated PDF invoice of one wallet transaction, in one language.
 */
class WalletInvoice extends Model
{
    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected static function booted(): void
    {
        static::creating(function (WalletInvoice $invoice): void {
            $invoice->uuid ??= (string) Str::uuid();
        });
    }

    /**
     * Public identifier used in URLs. The bigint id stays internal.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'wallet_transaction_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    protected function casts(): array
    {
        return [
            'status' => WalletInvoiceStatus::class,
        ];
    }
}
