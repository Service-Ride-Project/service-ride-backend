<?php

namespace App\Enums;

/**
 * Purpose a one-time code was issued for. Stored in otp_codes.purpose as
 * unsignedTinyInteger: 1 = VerifyEmail, 2 = PasswordReset.
 */
enum OtpPurposeEnum: int
{
    case VerifyEmail = 1;
    case PasswordReset = 2;

    /**
     * Stable snake-case token used for translation keys.
     *
     * @return string verify_email or password_reset.
     */
    public function wire(): string
    {
        return match ($this) {
            self::VerifyEmail => 'verify_email',
            self::PasswordReset => 'password_reset',
        };
    }
}
