<?php

namespace App\Enums;

use App\Models\EmailVerificationOtp;
use App\Models\PasswordResetOtp;
use Illuminate\Database\Eloquent\Model;

enum OtpPurpose: string
{
    case EmailVerification = 'EmailVerification';
    case PasswordReset = 'PasswordReset';

    /**
     * Get the model that stores OTP codes for this purpose.
     *
     * @return class-string<Model>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::EmailVerification => EmailVerificationOtp::class,
            self::PasswordReset => PasswordResetOtp::class,
        };
    }
}
