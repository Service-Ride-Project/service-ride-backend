<?php

namespace App\Services;

use App\Enums\DiscountTypeEnum;
use App\Models\Businesses;
use App\Models\Discount;
use App\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Discount queries and writes; the exclusive owner of the discounts table.
 *
 * Performs no input validation and carries no message strings. A discount with
 * a null business is platform-wide and is only ever read here, never created
 * through the business routes.
 */
class DiscountService
{
    /**
     * One page of a business's own discounts.
     *
     * @param Businesses $business Owning business.
     * @param array<string, mixed> $filters Optional is_active and search term.
     * @param int $perPage Rows per page.
     * @return LengthAwarePaginator Discount page, newest first.
     */
    public function pageOwned(Businesses $business, array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->queryOwned($business, $filters)
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Discounts a buyer can currently use at one business.
     *
     * @param Businesses $business The shop the items came from.
     * @param float $goodsAmount Pre-discount value of that shop's items.
     * @return array<int, Discount> Active rows whose window, minimum purchase
     *         and usage quota still allow a redemption.
     */
    public function redeemableFor(Businesses $business, float $goodsAmount): array
    {
        return $this->scopeUsable(
            Discount::query()->whereIn('business_id', [$business->id, null])
        )->where('min_purchase', '<=', $goodsAmount)->get()->all();
    }

    /**
     * The discount of one business (platform rows are included for moderation).
     *
     * @param int $id Discount id.
     * @param Businesses $business Claimed owner.
     * @return Discount|null The row, or null when it belongs to another business.
     */
    public function findOwned(int $id, Businesses $business): ?Discount
    {
        return Discount::query()
            ->whereKey($id)
            ->where(fn (Builder $scope) => $scope->where('business_id', $business->id)->orWhereNull('business_id'))
            ->first();
    }

    /**
     * Register a discount owned by one business.
     *
     * @param int $businessId Owning business.
     * @param array<string, mixed> $data name, type token, value, optional code,
     *        min_purchase, max_uses, valid_from, valid_until, is_active.
     * @return Discount The persisted row.
     * @throws QueryException When the unique code collides with an existing one.
     */
    public function create(int $businessId, array $data): Discount
    {
        return Discount::create([
            ...$this->attributes($data),
            'business_id' => $businessId,
            'code' => $this->normalizeCode($data['code'] ?? null),
        ])->refresh();
    }

    /**
     * Apply validated changes to a discount.
     *
     * @param Discount $discount The row to change.
     * @param array<string, mixed> $data Any subset of the writable columns; a
     *        provided code is normalized and may be set to null to clear it.
     * @return Discount The saved row.
     * @throws QueryException When a new code collides with an existing one.
     */
    public function update(Discount $discount, array $data): Discount
    {
        $attributes = $this->attributes($data);

        if (array_key_exists('code', $data)) {
            $attributes['code'] = $this->normalizeCode($data['code']);
        }

        $discount->fill($attributes)->save();

        return $discount->refresh();
    }

    /**
     * Remove a discount.
     *
     * @param Discount $discount The row to delete.
     * @return bool True when it was removed.
     * @throws QueryException When the delete fails.
     */
    public function delete(Discount $discount): bool
    {
        return (bool) $discount->delete();
    }

    /**
     * Count one discount's usage against its quota.
     *
     * @param Discount $discount The row to test.
     * @return bool True when max_uses is null (unlimited) or still has room.
     */
    public function hasQuota(Discount $discount): bool
    {
        return $discount->max_uses === null || $discount->used_count < $discount->max_uses;
    }

    /**
     * Columns shared by create and update, with the type token resolved.
     *
     * @param array<string, mixed> $data Validated payload.
     * @return array<string, mixed> Attribute map (code excluded; it needs
     *         normalization and may legitimately be null).
     */
    private function attributes(array $data): array
    {
        $attributes = array_intersect_key($data, array_flip([
            'name', 'type', 'value', 'min_purchase', 'max_uses',
            'valid_from', 'valid_until', 'is_active',
        ]));

        if (isset($attributes['type']) && ! $attributes['type'] instanceof DiscountTypeEnum) {
            $type = DiscountTypeEnum::fromWire((string) $attributes['type']);

            if ($type === null) {
                throw new InvalidArgumentException('Unknown discount type token.');
            }

            $attributes['type'] = $type;
        }

        return $attributes;
    }

    /**
     * Uppercase trimmed code, or null when the caller left it unset.
     *
     * @param string|null $code Raw code.
     * @return string|null Stored code.
     */
    private function normalizeCode(?string $code): ?string
    {
        $code = $code === null ? '' : trim($code);

        return $code === '' ? null : Str::upper($code);
    }

    /**
     * Narrow a discount query to rows the seller may manage.
     *
     * @param Businesses $business Owning business.
     * @param array<string, mixed> $filters Optional is_active and search.
     * @return Builder<Discount>
     */
    private function queryOwned(Businesses $business, array $filters): Builder
    {
        $like = $this->like($filters['search'] ?? null);

        return Discount::query()
            ->where('business_id', $business->id)
            ->when(array_key_exists('is_active', $filters), fn (Builder $query) => $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN)))
            ->when($like, fn (Builder $query, string $pattern) => $query->where('name', 'like', $pattern));
    }

    /**
     * Restrict a query to rows inside their active window.
     *
     * @param Builder<Discount> $query Base query.
     * @return Builder<Discount>
     */
    private function scopeUsable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $scope) => $scope->whereNull('valid_from')->orWhere('valid_from', '<=', now()))
            ->where(fn (Builder $scope) => $scope->whereNull('valid_until')->orWhere('valid_until', '>=', now()));
    }

    /**
     * Escaped LIKE pattern, or null when the term is unusable.
     *
     * @param mixed $search Raw search term.
     * @return string|null LIKE pattern.
     */
    private function like(mixed $search): ?string
    {
        if (! is_string($search) || $search === '') {
            return null;
        }

        return LikePattern::contains($search);
    }
}
