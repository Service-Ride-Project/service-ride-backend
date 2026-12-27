<?php

namespace App\Models;

use App\Enums\OtpPurposeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtpCode extends Model
{
    protected $table = 'otp_codes';

    protected $guarded = ['id'];

    protected $hidden = ['code_hash'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'purpose' => OtpPurposeEnum::class,
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'used' => 'boolean',
        ];
    }
}
