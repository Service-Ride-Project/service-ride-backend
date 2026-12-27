<?php

namespace App\Services;

use App\Enums\FeeTypeEnum;
use App\Models\PaymentMethod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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

    /**
     * Every payment method, active or not, for the platform admin.
     *
     * @param int $perPage Rows per page.
     * @return LengthAwarePaginator Methods ordered by name.
     */
    public function adminPage(int $perPage): LengthAwarePaginator
    {
        return PaymentMethod::query()->orderBy('name')->paginate($perPage);
    }

    /**
     * One payment method by id, active or not.
     *
     * @param int $id Payment method id.
     * @return PaymentMethod|null The method, or null when the id is unknown.
     */
    public function find(int $id): ?PaymentMethod
    {
        return PaymentMethod::query()->whereKey($id)->first();
    }

    /**
     * Create a payment method. Fee type tokens are resolved to their enum here.
     *
     * @param array<string, mixed> $data Validated attributes.
     * @return PaymentMethod The created method.
     * @throws \Illuminate\Database\QueryException When a write fails.
     */
    public function create(array $data): PaymentMethod
    {
        return PaymentMethod::create($this->resolveFeeTypes($data));
    }

    /**
     * Change a payment method's attributes.
     *
     * @param PaymentMethod $method Method to change.
     * @param array<string, mixed> $data Any subset of the validated attributes.
     * @return PaymentMethod The refreshed method.
     * @throws \Illuminate\Database\QueryException When a write fails.
     */
    public function update(PaymentMethod $method, array $data): PaymentMethod
    {
        $method->update($this->resolveFeeTypes($data));

        return $method->refresh();
    }

    /**
     * Replace fee type tokens with their enum cases.
     *
     * @param array<string, mixed> $data Attributes that may contain fee type tokens.
     * @return array<string, mixed> The same attributes with enums in place of tokens.
     */
    private function resolveFeeTypes(array $data): array
    {
        foreach (['topup_fee_type', 'withdrawal_fee_type'] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = FeeTypeEnum::fromWire($data[$key]);
            }
        }

        return $data;
    }
}
