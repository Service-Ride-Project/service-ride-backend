<?php

namespace App\Enums;

/**
 * Roles a user can have, including the business roles used within a workshop.
 */
enum Role: string
{
    /**
     * Platform administrator.
     */
    case Admin = 'admin';

    /**
     * Regular user.
     */
    case User = 'user';

    /**
     * Owner of a business.
     */
    case BusinessOwner = 'business.owner';

    /**
     * Mechanic working in a business.
     */
    case BusinessMechanic = 'business.mechanic';

    /**
     * Operations staff in a business.
     */
    case BusinessOperations = 'business.operations';

    /**
     * Cashier in a business.
     */
    case BusinessCashier = 'business.cashier';

    /**
     * Warehouse staff in a business.
     */
    case BusinessWarehouse = 'business.warehouse';

    /**
     * Driver working for a business.
     */
    case BusinessDriver = 'business.driver';

    /**
     * Get the translated display label for the role.
     *
     * @return string Localized label from the `enums.role` translation group
     */
    public function label(): string
    {
        return __('enums.role.'.$this->name);
    }
}
