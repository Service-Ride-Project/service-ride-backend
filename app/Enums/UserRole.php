<?php

namespace App\Enums;

enum UserRole: string
{
    case User = 'User';
    case SuperAdmin = 'SuperAdmin';
    case MitraOwner = 'MitraOwner';
    case MitraOperation = 'MitraOperation';
    case MitraMechanic = 'MitraMechanic';
    case MitraWarehouse = 'MitraWarehouse';
    case MitraDriver = 'MitraDriver';

    /**
     * Determine whether the role belongs to a mitra account.
     */
    public function isMitra(): bool
    {
        return match ($this) {
            self::MitraOwner,
            self::MitraOperation,
            self::MitraMechanic,
            self::MitraWarehouse,
            self::MitraDriver => true,
            self::User,
            self::SuperAdmin => false,
        };
    }
}
