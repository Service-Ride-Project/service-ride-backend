<?php

namespace App\Services;

use App\Enums\CartActionResultEnum;
use App\Enums\ProductStatusEnum;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\QueryException;

/**
 * Cart reads and writes; the exclusive owner of the carts and cart_items tables.
 *
 * Performs no input validation and carries no message strings. A cart holds at
 * most one row per product and variant, so an identical repeat add increases the
 * existing quantity instead of creating a second line.
 */
class CartService
{
    public function __construct(
        private DiscountService $discounts,
    ) {
    }

    /**
     * The cart shaped for display: one block per shop with its own subtotal.
     *
     * @param User $user The shopper.
     * @return array{shops: array<int, array<string, mixed>>, goods_total: string,
     *         total_quantity: int, shop_count: int, ready: bool} Each shop block
     *         carries the discounts that business currently offers on its slice.
     */
    public function view(User $user): array
    {
        $cart = $this->cart($user);
        $groups = [];

        foreach ($cart->items as $item) {
            $product = $item->product;
            $businessId = (int) ($product?->business_id ?? 0);

            if (! isset($groups[$businessId])) {
                $groups[$businessId] = [
                    'business_id' => $businessId,
                    'business' => $product?->business,
                    'items' => [],
                    'goods_subtotal' => 0.0,
                    'total_quantity' => 0,
                    'total_weight' => 0,
                ];
            }

            $unit = (float) ($item->variant?->price ?? $product?->price ?? 0);
            $grams = (int) ($item->variant?->weight ?? $product?->weight ?? 0) * $item->quantity;

            $groups[$businessId]['items'][] = $item;
            $groups[$businessId]['goods_subtotal'] = round($groups[$businessId]['goods_subtotal'] + $unit * $item->quantity, 2);
            $groups[$businessId]['total_quantity'] += $item->quantity;
            $groups[$businessId]['total_weight'] += $grams;
        }

        $total = 0.0;
        $quantity = 0;
        $ready = true;

        foreach ($groups as $id => $group) {
            $business = $group['business'];

            $groups[$id]['goods_subtotal'] = number_format($group['goods_subtotal'], 2, '.', '');
            $groups[$id]['discounts'] = $business instanceof \App\Models\Businesses
                ? $this->discounts->redeemableFor($business, (float) $group['goods_subtotal'])
                : [];

            foreach ($group['items'] as $item) {
                $stock = (int) ($item->variant?->stock ?? $item->product?->stock ?? 0);
                $ready = $ready && $stock >= $item->quantity && $item->product !== null;
            }

            $total += (float) $groups[$id]['goods_subtotal'];
            $quantity += $group['total_quantity'];
        }

        return [
            'shops' => array_values($groups),
            'goods_total' => number_format($total, 2, '.', ''),
            'total_quantity' => $quantity,
            'shop_count' => count($groups),
            'ready' => $ready,
        ];
    }

    /**
     * The user's cart, opened when it does not exist yet.
     *
     * @param User $user The shopper.
     * @return Cart Cart row with its items and the relations needed for pricing.
     */
    public function cart(User $user): Cart
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);

        return $cart->load(['items.product.business', 'items.variant.values']);
    }

    /**
     * Add a product or variant line, or raise its quantity when already there.
     *
     * @param User $user The shopper.
     * @param int $productId Product to add.
     * @param int|null $variantId Variant chosen; required when the product sells by variant.
     * @param int $quantity Units to add.
     * @return array{status: CartActionResultEnum, item?: CartItem} Ok when a new line
     *         was created, Merged when an existing one grew, otherwise the
     *         reason nothing changed.
     * @throws QueryException When the insert violates a constraint.
     */
    public function add(User $user, int $productId, ?int $variantId, int $quantity): array
    {
        $product = Product::query()->whereKey($productId)->first();

        if ($product === null || $product->status !== ProductStatusEnum::Active) {
            return ['status' => CartActionResultEnum::ProductUnavailable];
        }

        if ($product->has_variant && $variantId === null) {
            return ['status' => CartActionResultEnum::VariantRequired];
        }

        $variant = null;

        if ($variantId !== null) {
            $variant = ProductVariant::query()
                ->whereKey($variantId)
                ->where('product_id', $product->id)
                ->first();

            if ($variant === null || ! $variant->is_active) {
                return ['status' => CartActionResultEnum::VariantUnavailable];
            }

            // Variant stock is authoritative: a sold-out variant never sells just
            // because the parent product still shows units.
            if ($variant->stock < $quantity) {
                return ['status' => CartActionResultEnum::InsufficientStock];
            }
        } elseif ($product->stock < $quantity) {
            return ['status' => CartActionResultEnum::InsufficientStock];
        }

        $cart = $this->cart($user);
        $existing = $cart->items
            ->first(fn (CartItem $item): bool => $item->product_id === $product->id && $item->product_variant_id === $variant?->id);

        if ($existing !== null) {
            $total = $existing->quantity + $quantity;

            if (($variant?->stock ?? $product->stock) < $total) {
                return ['status' => CartActionResultEnum::InsufficientStock];
            }

            $existing->increment('quantity', $quantity);

            return ['status' => CartActionResultEnum::Merged, 'item' => $existing->refresh()];
        }

        $item = CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'quantity' => $quantity,
        ]);

        return ['status' => CartActionResultEnum::Ok, 'item' => $item->load(['product.business', 'variant.values'])];
    }

    /**
     * Set the quantity of one cart line.
     *
     * @param User $user The shopper.
     * @param int $itemId Cart line id.
     * @param int $quantity New quantity, at least one.
     * @return array{status: CartActionResultEnum, item?: CartItem} Ok with the changed
     *         line, NotFound for another user's line, or InsufficientStock.
     */
    public function change(User $user, int $itemId, int $quantity): array
    {
        $item = $this->findItem($user, $itemId);

        if ($item === null) {
            return ['status' => CartActionResultEnum::NotFound];
        }

        $sellable = $item->variant?->stock ?? $item->product->stock;

        if ($sellable < $quantity) {
            return ['status' => CartActionResultEnum::InsufficientStock];
        }

        $item->update(['quantity' => $quantity]);

        return ['status' => CartActionResultEnum::Ok, 'item' => $item->refresh()->load(['product.business', 'variant.values'])];
    }

    /**
     * Remove one cart line.
     *
     * @param User $user The shopper.
     * @param int $itemId Cart line id.
     * @return bool True when a line was deleted, false when it was not theirs.
     */
    public function remove(User $user, int $itemId): bool
    {
        $item = $this->findItem($user, $itemId);

        return $item !== null && (bool) $item->delete();
    }

    /**
     * Empty the shopper's cart.
     *
     * @param User $user The shopper.
     * @return int Number of lines removed.
     */
    public function clear(User $user): int
    {
        $cart = $this->cart($user);

        return $cart->items()->delete();
    }

    /**
     * The shopper's own cart line.
     *
     * @param User $user The shopper.
     * @param int $itemId Cart line id.
     * @return CartItem|null The line with product and variant loaded, or null
     *         when it belongs to somebody else.
     */
    private function findItem(User $user, int $itemId): ?CartItem
    {
        $cart = Cart::query()->where('user_id', $user->id)->first();

        if ($cart === null) {
            return null;
        }

        return CartItem::query()
            ->with(['product.business', 'variant.values'])
            ->whereKey($itemId)
            ->where('cart_id', $cart->id)
            ->first();
    }
}
