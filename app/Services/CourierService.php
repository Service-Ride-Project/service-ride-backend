<?php

namespace App\Services;

use App\Models\Courier;

/**
 * Courier catalog reads; the exclusive owner of the couriers table.
 */
class CourierService
{
    /**
     * Every courier a buyer may choose at checkout.
     *
     * @return array<int, Courier> Active rows ordered by name.
     */
    public function active(): array
    {
        return Courier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->all();
    }

    /**
     * One active courier.
     *
     * @param int $id Courier id.
     * @return Courier|null The row, or null when it does not exist or is inactive.
     */
    public function findActive(int $id): ?Courier
    {
        return Courier::query()->whereKey($id)->where('is_active', true)->first();
    }
}
