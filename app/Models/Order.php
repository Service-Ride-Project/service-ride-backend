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
 * Online orders require a user and an address, and their snapshots. Offline orders require a customer name and phone number.
 * The snapshots keep the order readable after the user or address is deleted.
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
        static::creating(function (Order $order): void {
            if ($order->type === OrderType::Online) {
                if ($order->user_id === null) {
                    throw new InvalidArgumentException('An online order requires a user.');
                }

                if ($order->address_id === null) {
                    throw new InvalidArgumentException('An online order requires an address.');
                }
            }
        });

        static::saving(function (Order $order): void {
            if ($order->type === OrderType::Online) {
                if ($order->snapshot_user === null) {
                    throw new InvalidArgumentException('An online order requires a user snapshot.');
                }

                if ($order->snapshot_address === null) {
                    throw new InvalidArgumentException('An online order requires an address snapshot.');
                }
            }

            if ($order->type === OrderType::Offline && (blank($order->customer_name) || blank($order->customer_phone))) {
                throw new InvalidArgumentException('An offline order requires a customer name and phone number.');
            }
        });
    }

    /**
     * Get the user who placed the order, when that user still exists.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the delivery address, when it still exists.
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
            'snapshot_user' => 'array',
            'snapshot_address' => 'array',
            'total_amount' => 'integer',
        ];
    }
}
