<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * An order placed online through the marketplace or offline at a business counter.
 *
 * Online orders require a user and an address. Offline orders require a customer name and phone number.
 *
 * @property-read User|null $user
 * @property-read Address|null $address
 * @property-read OrderBusiness[] $orderBusinesses
 */
class Order extends Model
{
    /**
     * Register the model's event hooks.
     *
     * @throws InvalidArgumentException When the fields required by the order type are missing
     */
    protected static function booted(): void
    {
        static::saving(function (Order $order): void {
            if ($order->type === OrderType::Online) {
                if ($order->user_id === null) {
                    throw new InvalidArgumentException('An online order requires a user.');
                }

                if ($order->address_id === null) {
                    throw new InvalidArgumentException('An online order requires an address.');
                }
            }

            if ($order->type === OrderType::Offline && (blank($order->customer_name) || blank($order->customer_phone))) {
                throw new InvalidArgumentException('An offline order requires a customer name and phone number.');
            }
        });
    }

    /**
     * Get the user who placed the order, when there is one.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the delivery address recorded for an online order.
     *
     * @return BelongsTo<Address, $this>
     */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * Get the part of the order handled by each business.
     *
     * @return HasMany<OrderBusiness, $this>
     */
    public function orderBusinesses(): HasMany
    {
        return $this->hasMany(OrderBusiness::class);
    }

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OrderType::class,
            'status' => OrderStatus::class,
            'total_amount' => 'integer',
        ];
    }
}
