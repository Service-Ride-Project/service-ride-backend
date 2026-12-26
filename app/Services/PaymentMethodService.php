<?php

namespace App\Services;

use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Collection;

/**
 * Exclusive owner of payment_methods queries.
 */
class PaymentMethodService
{
    /**
     * Active channels, optionally narrowed to one wallet direction.
     *
     * @param string|null $for 'topup', 'withdrawal', or null for all active
     *        channels (unknown values are treated as null).
     * @return Collection<int, PaymentMethod> Ordered by name.
     */
    public function activeList(?string $for = null): Collection
    {
        return PaymentMethod::query()
            ->where('is_active', true)
            ->when($for === 'topup', fn ($q) => $q->where('supports_topup', true))
            ->when($for === 'withdrawal', fn ($q) => $q->where('supports_withdrawal', true))
            ->orderBy('name')
            ->get();
    }

    /**
     * One active channel by id.
     *
     * @param int $id Requested channel id.
     * @return PaymentMethod|null Null when missing or deactivated.
     */
    public function findActive(int $id): ?PaymentMethod
    {
        return PaymentMethod::query()->where('id', $id)->where('is_active', true)->first();
    }
}
