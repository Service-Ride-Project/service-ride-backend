<?php

namespace App\Enums;

enum VerificationCodeForEnum: string
{
    /** Initial signup confirmation; sent to the address being registered. */
    case VERIFY_MAIL = 'verify_email';

    /** Password reset flow. */
    case FORGOT_PASSWORD = 'forgot_password';

    /** Email change flow; sent to the new address, not the current one. */
    case CHANGE_EMAIL = 'change_email';
}
