<?php

namespace App\Enums;

/**
 * Outcome of checking a submitted one-time code.
 */
enum OtpCheckResultEnum: int
{
    /** The code matches the active code for this user and purpose. */
    case Valid = 1;

    /** No active code exists, it expired, or the submitted digits are wrong. */
    case Invalid = 2;

    /** The active code has used up its allowed wrong attempts. */
    case Exhausted = 3;
}
