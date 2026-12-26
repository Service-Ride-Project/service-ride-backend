<?php

namespace App\Enums;

enum UserStatusEnum: int
{
    case Pending = 1;
    case Verified = 2;
    case Blocked = 3;

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('business.user_status.pending'),
            self::Verified => __('business.user_status.verified'),
            self::Blocked => __('business.user_status.blocked'),
        };
    }
}

