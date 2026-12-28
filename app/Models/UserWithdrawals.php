<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserWithdrawals extends Model
{
    use SoftDeletes;

    public function withdrawalBanks(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'withdrawal_banks_id');
    }
}
