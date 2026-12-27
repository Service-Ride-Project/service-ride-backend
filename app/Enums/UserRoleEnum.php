<?php

namespace App\Enums;

/**
 * The single role of an account: platform user, Service Ride staff, or a
 * member of one business. Business members carry their staff role here and
 * point at their business through users.business_id.
 */
enum UserRoleEnum: int
{
    case User = 1;
    case SuperAdmin = 2;
    case BusinessOwner = 3;
    case BusinessOperations = 4;
    case BusinessMechanic = 5;
    case BusinessDriver = 6;
    case BusinessWarehouse = 7;

    /**
     * @return string Consumer-facing token, e.g. "super_admin" or "business.owner".
     */
    public function wire(): string
    {
        return match ($this) {
            self::User => 'user',
            self::SuperAdmin => 'super_admin',
            self::BusinessOwner => 'business.owner',
            self::BusinessOperations => 'business.operations',
            self::BusinessMechanic => 'business.mechanic',
            self::BusinessDriver => 'business.driver',
            self::BusinessWarehouse => 'business.warehouse',
        };
    }

    /**
     * Whether the account is a member of a business, in any staff role.
     *
     * @return bool True for every business.* role, false for user and super admin.
     */
    public function isBusinessAccount(): bool
    {
        return match ($this) {
            self::BusinessOwner, self::BusinessOperations, self::BusinessMechanic,
            self::BusinessDriver, self::BusinessWarehouse => true,
            self::User, self::SuperAdmin => false,
        };
    }
}
