<?php

namespace App\Enums;

enum MitraStatus: string
{
    case Pending = 'Pending';
    case Approved = 'Approved';
    case Rejected = 'Rejected';
    case Suspended = 'Suspended';

    /**
     * Determine whether the mitra has been approved.
     */
    public function isApproved(): bool
    {
        return $this === self::Approved;
    }
}
