<?php

namespace App\Services;

use App\Enums\CheckoutResultEnum;
use App\Enums\CourierHistoryStatusEnum;
use App\Enums\DiscountTypeEnum;
use App\Enums\OrderConfirmResultEnum;
use App\Enums\OrderShopAdvanceResultEnum;
use App\Enums\OrderShopStatusEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\ProductStatusEnum;
use App\Models\Businesses;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Courier;
use App\Models\CourierHistory;
use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderShop;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Wallet;
use App\Jobs\GenerateOrderInvoiceJob;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Marketplace order creation, pricing and cancellation; the exclusive owner of
 * the orders, order_shops and order_items tables.
 *
 * Money movement is delegated to WalletService so the ledger stays its only
 * writer. Everything checkout writes shares one transaction: a rejected
 * checkout leaves no order, no ledger row and no stock change behind.
 */
class OrderService
{
    public function __construct(
        private WalletService $wallets,
        private DiscountService $discounts,
    ) {
    }

    /**
     * Create and pay for an order from the shopper's cart.
     *
     * @param User $user The shopper.
     * @param int $addressId One of the shopper's saved addresses.
     * @param array<int, array{business_id: int, courier_id?: int|null}> $shipments
     *        Courier choice per shop; a shop left out ships for free.
     * @param array<int, string> $codes Discount codes to redeem.
     * @return array{status: CheckoutResultEnum, order?: Order} Ok with the persisted
     *         order (shops and items loaded), otherwise the blocking reason.
     * @throws \Illuminate\Database\QueryException When a write fails; the whole
     *         transaction is rolled back.
     */
    public function checkout(User $user, int $addressId, array $shipments, array $codes): array
    {
        return DB::transaction(function () use ($user, $addressId, $shipments, $codes): array {
            $address = UserAddress::query()
                ->whereKey($addressId)
                ->where('user_id', $user->id)
                ->first();

            if ($address === null) {
                return ['status' => CheckoutResultEnum::UnknownAddress];
            }

            $cart = Cart::query()->where('user_id', $user->id)->first();
            $items = $cart === null
                ? collect()
                : CartItem::query()
                    ->with(['product.business', 'variant'])
                    ->where('cart_id', $cart->id)
                    ->orderBy('id')
                    ->get();

            if ($items->isEmpty()) {
                return ['status' => CheckoutResultEnum::EmptyCart];
            }

            $couriers = $this->courierChoices($shipments);
            if ($couriers === null) {
                return ['status' => CheckoutResultEnum::UnknownCourier];
            }

            [$groups, $failure] = $this->priceGroups($items, $address, $couriers);

            if ($failure !== null) {
                return ['status' => $failure];
            }

            $subtotal = round(array_sum(array_column($groups, 'goods')), 2);
            $shippingTotal = round(array_sum(array_column($groups, 'shipping')), 2);

            [$applied, $discountTotal, $discountFailure] = $this->applyDiscounts($groups, $subtotal, $codes);

            if ($discountFailure !== null) {
                return ['status' => $discountFailure];
            }

            $grandTotal = round(max(0, $subtotal + $shippingTotal - $discountTotal), 2);

            $buyer = Wallet::query()->where('user_id', $user->id)->lockForUpdate()->first();

            if ($buyer === null || (float) $buyer->balance < $grandTotal) {
                return ['status' => CheckoutResultEnum::InsufficientBalance];
            }

            $order = Order::create([
                'number' => $this->uniqueNumber(),
                'user_id' => $user->id,
                'address_snapshot' => $this->addressSnapshot($address),
                'subtotal' => $subtotal,
                'shipping_total' => $shippingTotal,
                'discount_total' => $discountTotal,
                'grand_total' => $grandTotal,
                'applied_discounts' => $applied,
                'status' => OrderStatusEnum::Paid,
                'paid_at' => now(),
            ]);

            $paid = $this->wallets->purchase($buyer, $this->wallets->escrowWallet(), $grandTotal, $order, [
                'order_number' => $order->number,
                'shops' => count($groups),
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'shipping_total' => number_format($shippingTotal, 2, '.', ''),
                'discount_total' => number_format($discountTotal, 2, '.', ''),
            ]);

            if ($paid['status'] !== \App\Enums\WalletActionResultEnum::Ok) {
                return ['status' => CheckoutResultEnum::InsufficientBalance];
            }

            $this->writeShopSlices($order, $groups, $applied);
            $this->consumeStock($groups);
            $this->consumeQuota($applied);

            GenerateOrderInvoiceJob::dispatch($order->id)->afterCommit();

            $cart?->items()->delete();

            return [
                'status' => CheckoutResultEnum::Ok,
                'order' => $order->refresh()->load(['shops.items', 'shops.courier']),
            ];
        });
    }

    /**
     * One page of the shopper's own orders.
     *
     * @param User $user The shopper.
     * @param string|null $status Order status token filter.
     * @param int $perPage Rows per page.
     * @return LengthAwarePaginator Orders with their shop slices.
     */
    public function pageForUser(User $user, ?string $status, int $perPage): LengthAwarePaginator
    {
        return Order::query()
            ->with(['shops.items', 'shops.courier'])
            ->where('user_id', $user->id)
            ->when($status !== null, fn (Builder $query) => $query->where('status', OrderStatusEnum::fromWire($status)?->value ?? 0))
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * One order owned by the shopper.
     *
     * @param User $user The shopper.
     * @param int $orderId Order id.
     * @return Order|null The order with shops, items and histories, or null
     *         when it belongs to somebody else.
     */
    public function findOwned(User $user, int $orderId): ?Order
    {
        return Order::query()
            ->with(['shops.items', 'shops.courier', 'shops.courierHistories'])
            ->whereKey($orderId)
            ->where('user_id', $user->id)
            ->first();
    }

    /**
     * Whether an order may still be cancelled by its buyer.
     *
     * @param Order $order The order to test.
     * @return bool True while no shop has handed its goods to a courier.
     */
    public function cancellable(Order $order): bool
    {
        if (! in_array($order->status, [
            OrderStatusEnum::PendingPayment,
            OrderStatusEnum::Paid,
            OrderStatusEnum::Processing,
        ], true)) {
            return false;
        }

        return $order->shops->every(
            fn (OrderShop $shop): bool => in_array($shop->status, [OrderShopStatusEnum::Pending, OrderShopStatusEnum::Packed], true),
        );
    }

    /**
     * Cancel an order: restock, release quota and refund the buyer.
     *
     * @param Order $order The already-owned order.
     * @return Order The saved order with relations reloaded.
     * @throws \Illuminate\Database\QueryException When a write fails; the whole
     *         transaction rolls back.
     */
    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            foreach ($order->shops as $shop) {
                foreach ($shop->items as $item) {
                    $this->restoreStock($item);
                }
            }

            foreach ((array) $order->applied_discounts as $applied) {
                Discount::query()->whereKey($applied['discount_id'] ?? 0)->where('used_count', '>', 0)->decrement('used_count');
            }

            $lockedEscrow = Wallet::query()
                ->whereNull('user_id')
                ->whereNull('business_id')
                ->lockForUpdate()
                ->first();
            $buyer = Wallet::query()->where('user_id', $order->user_id)->lockForUpdate()->first();

            if ($lockedEscrow !== null && $buyer !== null) {
                $this->wallets->refund($lockedEscrow, $buyer, (float) $order->grand_total, $order, [
                    'order_number' => $order->number,
                    'reason' => 'buyer_cancelled',
                ]);
            }

            $order->update([
                'status' => OrderStatusEnum::Refunded,
                'cancelled_at' => now(),
            ]);

            return $order->refresh()->load(['shops.items', 'shops.courier']);
        });
    }

    /**
     * One page of the shop slices a business has to fulfil.
     *
     * @param Businesses $business The seller whose slices are listed.
     * @param OrderShopStatusEnum|null $status Only slices in this stage, or null for all.
     * @param int $perPage Rows per page.
     * @return LengthAwarePaginator Shop slices, newest first, with items loaded.
     */
    public function pageForBusiness(Businesses $business, ?OrderShopStatusEnum $status, int $perPage): LengthAwarePaginator
    {
        return OrderShop::query()
            ->where('business_id', $business->id)
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->with(['items', 'order'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * One shop slice of an order, only when it belongs to the given business.
     *
     * @param Businesses $business The seller asking.
     * @param int $shopId OrderShop id from the path.
     * @return OrderShop|null The slice with items, order and courier history, or null
     *         when no slice with that id belongs to the business.
     */
    public function findForBusiness(Businesses $business, int $shopId): ?OrderShop
    {
        return OrderShop::query()
            ->whereKey($shopId)
            ->where('business_id', $business->id)
            ->with(['items', 'order', 'courierHistories'])
            ->first();
    }

    /**
     * Move one shop slice to the next fulfilment stage. Packing moves a paid order
     * into processing; delivering the last slice completes the order, pays each
     * business its share from escrow and queues the invoice PDF.
     *
     * @param OrderShop $shop The slice to advance (as returned by findForBusiness).
     * @param OrderShopStatusEnum $target The stage requested; must be the next stage.
     * @param User $staff The staff member performing the step, recorded on courier movements.
     * @return array{status: OrderShopAdvanceResultEnum, shop?: OrderShop}
     *         Ok with the refreshed slice, or InvalidTransition when the slice is not one
     *         step before $target or the order was already cancelled or refunded.
     * @throws \Illuminate\Database\QueryException When a write fails; the whole
     *         transaction rolls back and no payout is made.
     */
    public function advanceShop(OrderShop $shop, OrderShopStatusEnum $target, User $staff): array
    {
        return DB::transaction(function () use ($shop, $target, $staff): array {
            $locked = OrderShop::query()->whereKey($shop->id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->whereKey($locked->order_id)->lockForUpdate()->firstOrFail();

            if ($locked->status->next() !== $target || in_array($order->status, [OrderStatusEnum::Cancelled, OrderStatusEnum::Refunded], true)) {
                return ['status' => OrderShopAdvanceResultEnum::InvalidTransition];
            }

            $locked->update([
                'status' => $target,
                $this->stageTimestamp($target) => now(),
            ]);

            if ($target === OrderShopStatusEnum::Packed && $order->status === OrderStatusEnum::Paid) {
                $order->update(['status' => OrderStatusEnum::Processing]);
            }

            if (in_array($target, [OrderShopStatusEnum::Shipped, OrderShopStatusEnum::Delivered], true)) {
                $this->recordCourierMovement($locked, $staff, $target, $order);
            }

            if ($target === OrderShopStatusEnum::Delivered && $this->everyShopDelivered($order)) {
                $order->update(['status' => OrderStatusEnum::Delivered]);
            }

            return [
                'status' => OrderShopAdvanceResultEnum::Ok,
                'shop' => $locked->refresh()->load(['items', 'courierHistories']),
            ];
        });
    }

    /**
     * Confirm that a delivered order was received: completes it and releases
     * the escrow to the businesses.
     *
     * @param Order $order Order to confirm; its status is re-read under a row lock.
     * @return OrderConfirmResultEnum Ok when the order was delivered and is now completed;
     *         InvalidTransition when it is not in the delivered state (not yet delivered,
     *         already completed, or cancelled or refunded).
     * @throws \Throwable When a payout or write fails; the transaction rolls back and
     *         the order stays delivered.
     */
    public function confirmReceipt(Order $order): OrderConfirmResultEnum
    {
        return DB::transaction(function () use ($order): OrderConfirmResultEnum {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatusEnum::Delivered) {
                return OrderConfirmResultEnum::InvalidTransition;
            }

            $this->completeOrder($locked);

            return OrderConfirmResultEnum::Ok;
        });
    }

    /**
     * Column that records when a stage was reached.
     *
     * @param OrderShopStatusEnum $stage The stage being entered.
     * @return string Timestamp column name on order_shops.
     */
    private function stageTimestamp(OrderShopStatusEnum $stage): string
    {
        return match ($stage) {
            OrderShopStatusEnum::Packed => 'packed_at',
            OrderShopStatusEnum::Shipped => 'shipped_at',
            OrderShopStatusEnum::Delivered => 'delivered_at',
            OrderShopStatusEnum::Pending => 'created_at',
        };
    }

    /**
     * Whether every shop slice of the order has been delivered.
     *
     * @param Order $order The order whose slices are checked.
     * @return bool True when no slice is still on its way.
     */
    private function everyShopDelivered(Order $order): bool
    {
        return ! $order->shops()
            ->where('status', '!=', OrderShopStatusEnum::Delivered)
            ->exists();
    }

    /**
     * Append a courier movement for a shipped or delivered slice. Coordinates
     * are the pickup point when shipping and the buyer's address when delivering.
     *
     * @param OrderShop $shop The slice that moved.
     * @param User $staff Staff member recorded as the handler.
     * @param OrderShopStatusEnum $stage Shipped or Delivered.
     * @param Order $order Order the slice belongs to, for the buyer's coordinates.
     * @return void
     */
    private function recordCourierMovement(OrderShop $shop, User $staff, OrderShopStatusEnum $stage, Order $order): void
    {
        $point = $stage === OrderShopStatusEnum::Shipped
            ? $shop->business_location
            : $order->address_snapshot;

        CourierHistory::create([
            'order_shop_id' => $shop->id,
            'staff_name' => $staff->name,
            'status' => $stage === OrderShopStatusEnum::Shipped
                ? CourierHistoryStatusEnum::PickedUp
                : CourierHistoryStatusEnum::Delivered,
            'latitude' => (float) ($point['latitude'] ?? 0),
            'longitude' => (float) ($point['longitude'] ?? 0),
        ]);
    }

    /**
     * Mark the order completed and pay every business its share from escrow.
     * Runs inside the caller's transaction.
     *
     * @param Order $order The order whose last slice was just delivered.
     * @return void
     */
    private function completeOrder(Order $order): void
    {
        $order->update([
            'status' => OrderStatusEnum::Completed,
            'completed_at' => now(),
        ]);

        $escrow = $this->wallets->escrowWallet();

        foreach ($order->shops()->with(['items', 'business'])->get() as $shop) {
            $payout = $this->shopPayout($shop);

            if ($payout <= 0 || $shop->business === null) {
                continue;
            }

            $this->wallets->settle(
                $escrow,
                $this->wallets->ensureBusinessWallet($shop->business),
                $payout,
                $order,
                ['order_number' => $order->number, 'business_id' => $shop->business_id],
            );
        }

    }

    /**
     * What one business earns from its slice: goods subtotal less the discounts
     * applied to that shop. Shipping and platform-wide discounts stay with the platform.
     *
     * @param OrderShop $shop Slice with items loaded.
     * @return float Payout rounded to two decimals; 0 when discounts exceed the goods.
     */
    private function shopPayout(OrderShop $shop): float
    {
        $goods = $shop->items->sum(fn (OrderItem $item): float => (float) $item->subtotal);
        $discounts = collect($shop->shipping_breakdown['discounts'] ?? [])
            ->sum(fn (array $row): float => (float) ($row['amount'] ?? 0));

        return round(max(0, $goods - $discounts), 2);
    }

    /**
     * Straight-line distance between two coordinates.
     *
     * @param float $fromLat Origin latitude in degrees.
     * @param float $fromLng Origin longitude in degrees.
     * @param float $toLat Destination latitude in degrees.
     * @param float $toLng Destination longitude in degrees.
     * @return float Kilometres, rounded to two decimals.
     */
    public function distanceKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($toLat - $fromLat);
        $dLng = deg2rad($toLng - $fromLng);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($dLng / 2) ** 2;

        return round($earthRadiusKm * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }

    /**
     * Courier price for one shop slice.
     *
     * @param Courier|null $courier Chosen channel, null when the shop ships free.
     * @param int $grams Total weight of the slice.
     * @param float $km Straight-line distance to the delivery address.
     * @return array{weight_kg: string, distance_km: string, kg_part: string, km_part: string,
     *         cost: string, weight_free: bool, distance_free: bool}
     *         Components below one kilogram or one kilometre are free on their
     *         own, independently of each other.
     */
    public function shipping(?Courier $courier, int $grams, float $km): array
    {
        $kg = round($grams / 1000, 3);
        $weightFree = $kg < 1;
        $distanceFree = $km < 1;

        $kgPart = $weightFree || $courier === null ? 0.0 : round((float) $courier->price_per_kg * $kg, 2);
        $kmPart = $distanceFree || $courier === null ? 0.0 : round((float) $courier->price_per_km * $km, 2);

        return [
            'weight_kg' => number_format($kg, 3, '.', ''),
            'distance_km' => number_format($km, 2, '.', ''),
            'kg_part' => number_format($kgPart, 2, '.', ''),
            'km_part' => number_format($kmPart, 2, '.', ''),
            'cost' => number_format(round($kgPart + $kmPart, 2), 2, '.', ''),
            'weight_free' => $weightFree,
            'distance_free' => $distanceFree,
        ];
    }

    /**
     * Courier rows chosen per business, or null when one choice is unusable.
     *
     * @param array<int, array{business_id: int, courier_id?: int|null}> $shipments Raw payload.
     * @return array<int, Courier>|null Map of business id to courier.
     */
    private function courierChoices(array $shipments): ?array
    {
        $chosen = [];

        foreach ($shipments as $shipment) {
            $businessId = (int) ($shipment['business_id'] ?? 0);
            $courierId = $shipment['courier_id'] ?? null;

            if ($courierId === null || $courierId === '') {
                $chosen[$businessId] = null;

                continue;
            }

            $courier = Courier::query()->whereKey((int) $courierId)->where('is_active', true)->first();

            if ($courier === null) {
                return null;
            }

            $chosen[$businessId] = $courier;
        }

        return $chosen;
    }

    /**
     * Per-shop goods totals, weights, distances and shipping costs.
     *
     * @param \Illuminate\Support\Collection<int, CartItem> $items Cart lines loaded with product and variant.
     * @param UserAddress $address Delivery destination.
     * @param array<int, Courier> $couriers Courier per business (null for free shipping).
     * @return array{0: array<int, array<string, mixed>>, 1: CheckoutResultEnum|null}
     *         The priced groups, or the failure reason when an item can no longer
     *         be sold in the requested amount.
     */
    private function priceGroups($items, UserAddress $address, array $couriers): array
    {
        $groups = [];

        foreach ($items as $item) {
            // Re-read under a row lock: stock seen at cart time may have moved.
            $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->with('business')->first();
            $variant = $item->product_variant_id === null
                ? null
                : ProductVariant::query()
                    ->whereKey($item->product_variant_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->with('values.option')
                    ->first();

            if ($product === null || $product->status !== ProductStatusEnum::Active) {
                return [[], CheckoutResultEnum::UnavailableItem];
            }

            if ($product->has_variant && $variant === null) {
                return [[], CheckoutResultEnum::UnavailableItem];
            }

            if ($variant !== null && ! $variant->is_active) {
                return [[], CheckoutResultEnum::UnavailableItem];
            }

            $stock = $variant?->stock ?? $product->stock;

            if ($stock < $item->quantity) {
                return [[], CheckoutResultEnum::InsufficientStock];
            }

            $unit = (float) ($variant?->price ?? $product->price);
            $grams = (int) ($variant?->weight ?? $product->weight ?? 0) * $item->quantity;
            $businessId = (int) $product->business_id;

            if (! isset($groups[$businessId])) {
                $groups[$businessId] = [
                    'business' => $product->business,
                    'goods' => 0.0,
                    'grams' => 0,
                    'lines' => [],
                    'courier' => $couriers[$businessId] ?? null,
                ];
            }

            $groups[$businessId]['goods'] = round($groups[$businessId]['goods'] + $unit * $item->quantity, 2);
            $groups[$businessId]['grams'] += $grams;
            $groups[$businessId]['lines'][] = [
                'product_id' => (int) $product->id,
                'product_variant_id' => $variant?->id === null ? null : (int) $variant->id,
                'product_name' => $product->name,
                'sku' => (string) ($variant?->sku ?? $product->sku ?? ''),
                'variant_label' => $variant?->label,
                'variant_attributes' => $variant === null ? null : $variant->values
                    ->map(fn ($value): array => [
                        'option' => $value->option?->name ?? '',
                        'value' => $value->name,
                    ])
                    ->all(),
                'unit_price' => number_format($unit, 2, '.', ''),
                'quantity' => (int) $item->quantity,
                'subtotal' => number_format(round($unit * $item->quantity, 2), 2, '.', ''),
            ];
        }

        foreach ($groups as $businessId => $group) {
            $business = $group['business'];
            $km = $business instanceof Businesses
                ? $this->distanceKm((float) $business->latitude, (float) $business->longitude, (float) $address->latitude, (float) $address->longitude)
                : 0.0;

            $groups[$businessId]['distance'] = $km;
            $groups[$businessId]['breakdown'] = $this->shipping($group['courier'], $group['grams'], $km);
            $groups[$businessId]['shipping'] = (float) $groups[$businessId]['breakdown']['cost'];
        }

        return [$groups, null];
    }

    /**
     * Resolve and apply the requested discount codes.
     *
     * @param array<int, array<string, mixed>> $groups Priced shop slices keyed by business id.
     * @param float $subtotal Goods total before any discount.
     * @param array<int, string> $codes Codes sent by the client.
     * @return array{0: array<int, array<string, mixed>>, 1: float, 2: CheckoutResultEnum|null}
     *         Frozen applied list, discount total, and the reason for rejection.
     */
    private function applyDiscounts(array $groups, float $subtotal, array $codes): array
    {
        $applied = [];
        $total = 0.0;

        foreach ($codes as $code) {
            $discount = Discount::query()->where('code', Str::upper(trim((string) $code)))->first();

            if ($discount === null || ! $this->discounts->hasQuota($discount)) {
                return [[], 0.0, CheckoutResultEnum::UnusableDiscount];
            }

            $now = now();
            if (! $discount->is_active
                || ($discount->valid_from !== null && $discount->valid_from->gt($now))
                || ($discount->valid_until !== null && $discount->valid_until->lt($now))) {
                return [[], 0.0, CheckoutResultEnum::UnusableDiscount];
            }

            $base = $discount->business_id === null ? $subtotal : (float) ($groups[(int) $discount->business_id]['goods'] ?? 0.0);
            $shopId = $discount->business_id === null ? null : (int) $discount->business_id;

            if ($base <= 0 || $base < (float) $discount->min_purchase) {
                return [[], 0.0, CheckoutResultEnum::UnusableDiscount];
            }

            $amount = $discount->type === DiscountTypeEnum::Percent
                ? round($base * (float) $discount->value / 100, 2)
                : round(min((float) $discount->value, $base), 2);

            $applied[] = [
                'discount_id' => (int) $discount->id,
                'name' => $discount->name,
                'code' => $discount->code,
                'type' => $discount->type->wire(),
                'value' => (string) $discount->value,
                'amount' => number_format($amount, 2, '.', ''),
                'scope_business_id' => $shopId,
            ];

            $total = round($total + $amount, 2);
        }

        return [$applied, $total, null];
    }

    /**
     * Insert the shop slices and their frozen item rows.
     *
     * @param Order $order Parent order.
     * @param array<int, array<string, mixed>> $groups Priced groups keyed by business id.
     * @param array<int, array<string, mixed>> $applied Frozen discount list for scoping.
     * @return void
     */
    private function writeShopSlices(Order $order, array $groups, array $applied): void
    {
        foreach ($groups as $businessId => $group) {
            $business = $group['business'];
            $courier = $group['courier'];

            $shopDiscount = array_values(array_filter(
                $applied,
                fn (array $row): bool => ($row['scope_business_id'] ?? null) === (int) $businessId,
            ));

            $shop = OrderShop::create([
                'order_id' => $order->id,
                'business_id' => (int) $businessId,
                'business_name' => $business?->name ?? '',
                'business_location' => [
                    'full_address' => $business?->full_address,
                    'latitude' => $business === null ? null : (float) $business->latitude,
                    'longitude' => $business === null ? null : (float) $business->longitude,
                    'postal_code' => $business?->postal_code,
                ],
                'courier_id' => $courier?->id,
                'courier_snapshot' => $courier === null ? null : [
                    'name' => $courier->name,
                    'logo' => $courier->logo,
                    'price_per_kg' => (string) $courier->price_per_kg,
                    'price_per_km' => (string) $courier->price_per_km,
                ],
                'shipping_weight' => $group['grams'],
                'shipping_distance' => $group['distance'],
                'shipping_cost' => $group['shipping'],
                'shipping_breakdown' => $group['breakdown'] + ['discounts' => $shopDiscount],
                'status' => OrderShopStatusEnum::Pending,
            ]);

            foreach ($group['lines'] as $line) {
                OrderItem::create([
                    'order_shop_id' => $shop->id,
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['product_variant_id'],
                    'product_name' => $line['product_name'],
                    'sku' => $line['sku'],
                    'variant_label' => $line['variant_label'],
                    'variant_attributes' => $line['variant_attributes'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['subtotal'],
                ]);
            }
        }
    }

    /**
     * Lower the sold stock under a row lock.
     *
     * @param array<int, array<string, mixed>> $groups Priced groups.
     * @return void
     */
    private function consumeStock(array $groups): void
    {
        foreach ($groups as $group) {
            foreach ($group['lines'] as $line) {
                if ($line['product_variant_id'] !== null) {
                    DB::table('product_variants')
                        ->where('id', $line['product_variant_id'])
                        ->where('stock', '>=', $line['quantity'])
                        ->decrement('stock', $line['quantity']);

                    continue;
                }

                DB::table('products')
                    ->where('id', $line['product_id'])
                    ->where('stock', '>=', $line['quantity'])
                    ->decrement('stock', $line['quantity']);
            }
        }
    }

    /**
     * Return the units of one frozen order line to stock.
     *
     * @param OrderItem $item The line being cancelled.
     * @return void
     */
    private function restoreStock(OrderItem $item): void
    {
        if ($item->product_variant_id !== null) {
            DB::table('product_variants')->where('id', $item->product_variant_id)->increment('stock', $item->quantity);

            return;
        }

        if ($item->product_id !== null) {
            DB::table('products')->where('id', $item->product_id)->increment('stock', $item->quantity);
        }
    }

    /**
     * Record one redemption per applied discount.
     *
     * @param array<int, array<string, mixed>> $applied Frozen discount list.
     * @return void
     */
    private function consumeQuota(array $applied): void
    {
        foreach ($applied as $row) {
            Discount::query()->whereKey($row['discount_id'])->increment('used_count');
        }
    }

    /**
     * Frozen delivery address as stored on the order.
     *
     * @param UserAddress $address The address used at checkout.
     * @return array<string, mixed> Snapshot payload.
     */
    private function addressSnapshot(UserAddress $address): array
    {
        return [
            'name' => $address->name,
            'province_id' => (int) $address->province_id,
            'city_id' => (int) $address->city_id,
            'full_address' => $address->full_address,
            'latitude' => (float) $address->latitude,
            'longitude' => (float) $address->longitude,
            'postal_code' => $address->postal_code,
        ];
    }

    /**
     * Human-readable order number, suffixed until unique.
     *
     * @return string Number like SR-261227-X7K2P9.
     */
    private function uniqueNumber(): string
    {
        $base = 'SR-'.now()->format('ymd');
        $number = $base.'-'.Str::upper(Str::random(6));

        while (Order::query()->where('number', $number)->exists()) {
            $number = $base.'-'.Str::upper(Str::random(6));
        }

        return $number;
    }
}
