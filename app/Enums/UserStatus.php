<?php

namespace App\Enums;

enum UserStatus: string
{
    case Pending = 'Pending';
    case Active = 'Active';
    case Rejected = 'Rejected';
    case Suspended = 'Suspended';

    /**
     * Determine whether the account can authenticate and use the API.
     */
    public function isActive(): bool
    {
        return $this === self::Active;
    }
}
