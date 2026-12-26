<?php

namespace Tests\Feature;

use App\Enums\CourierHistoryStatusEnum;
use App\Enums\DiscountTypeEnum;
use App\Enums\FeeTypeEnum;
use App\Enums\WalletTransactionTypeEnum;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Courier;
use App\Models\CourierHistory;
use App\Models\Discount;
use App\Models\Businesses;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\ProductVariantValue;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Proves the marketplace schema (18 migrations) runs end to end and the
 * model graph reads back correctly on sqlite in-memory.
 */
class MarketplaceSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_marketplace_graph_persists_and_reads_back(): void
    {
        $user = User::factory()->create();
        $shopA = $this->makeBusiness('bengkit-a', 'Bengkit A');
        $shopB = $this->makeBusiness('bengkit-b', 'Bengkit B');

        // Wallets: user, business, platform escrow (both owners null).
        $platform = Wallet::create([]);
        $userWallet = Wallet::create(['user_id' => $user->id, 'balance' => '150000.00']);
        $shopWallet = Wallet::create(['business_id' => $shopA->id]);

        // Category hierarchy.
        $parent = Category::create(['name' => 'Spare Part', 'slug' => 'spare-part']);
        $child = Category::create(['name' => 'Rem', 'slug' => 'rem', 'parent_id' => $parent->id]);

        // Variant-backed listing (Shell-style family): parent sku is a
        // group/SPU code, the variant carries the sellable code + stock.
        $product = Product::create([
            'business_id' => $shopA->id,
            'category_id' => $child->id,
            'name' => 'Shell Helix',
            'slug' => 'shell-helix',
            'sku' => 'SHELL-HELIX',
            'has_variant' => true,
            'price' => '250000.00',
            'weight' => 800,
        ]);
        $product->images()->create(['path' => 'helix.jpg', 'is_primary' => true]);
        /** @var ProductOption $viscosity */
        $viscosity = $product->options()->create(['name' => 'Viskositas']);
        $thin = $viscosity->values()->create(['name' => '0W-20']);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'HELIX-ULTRA-0W20',
            'label' => 'Helix Ultra 0W-20',
            'price' => '260000.00',
            'stock' => 3,
        ]);
        ProductVariantValue::create([
            'product_variant_id' => $variant->id,
            'product_option_value_id' => $thin->id,
        ]);

        // Single-unit listing (no variants): sku + stock on the product.
        $plain = Product::create([
            'business_id' => $shopA->id,
            'category_id' => $child->id,
            'name' => 'Kampas Rem Depan Avanza',
            'slug' => 'kampas-rem-depan-avanza',
            'sku' => 'BRM-AVZ-F',
            'has_variant' => false,
            'price' => '150000.00',
            'stock' => 10,
            'weight' => 400,
        ]);

        // Cart spanning two shops.
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        // One order, two shops, courier + history + snapshots.
        $courier = Courier::create(['name' => 'RideSpeed', 'price_per_kg' => '5000.00', 'price_per_km' => '3000.00']);
        $order = Order::create([
            'number' => 'SR-261227-TEST01',
            'user_id' => $user->id,
            'address_snapshot' => ['recipient' => 'Rovino', 'phone' => '0812000000', 'full_address' => 'Jl. Merdeka 1', 'latitude' => -6.91, 'longitude' => 107.6],
            'subtotal' => '520000.00',
            'shipping_total' => '18500.00',
            'discount_total' => '0.00',
            'grand_total' => '538500.00',
        ]);
        $slice = $order->shops()->create([
            'business_id' => $shopA->id,
            'business_name' => $shopA->name,
            'business_location' => ['full_address' => $shopA->full_address, 'latitude' => -6.92, 'longitude' => 107.61],
            'courier_id' => $courier->id,
            'courier_snapshot' => ['name' => 'RideSpeed', 'price_per_kg' => '5000.00', 'price_per_km' => '3000.00'],
            'shipping_weight' => 1600,
            'shipping_distance' => '3.50',
            'shipping_cost' => '18500.00',
            'shipping_breakdown' => ['kg_part' => 8000, 'km_part' => 10500, 'weight_free' => false, 'distance_free' => false],
        ]);
        $slice->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'sku' => $variant->sku,
            'variant_label' => 'Helix Ultra 0W-20',
            'variant_attributes' => ['viskositas' => '0W-20'],
            'unit_price' => '260000.00',
            'quantity' => 2,
            'subtotal' => '520000.00',
        ]);
        $order->shops()->create([
            'business_id' => $shopB->id,
            'business_name' => $shopB->name,
            'business_location' => ['full_address' => $shopB->full_address, 'latitude' => -6.93, 'longitude' => 107.62],
            'shipping_cost' => '0.00',
        ]);
        CourierHistory::create([
            'order_shop_id' => $slice->id,
            'staff_name' => 'Budi',
            'staff_phone' => '0812333',
            'status' => CourierHistoryStatusEnum::PickedUp,
            'latitude' => -6.92,
            'longitude' => 107.61,
        ]);

        // Wallet ledger + payment method + discount.
        $method = PaymentMethod::create([
            'name' => 'Bank BCA',
            'supports_topup' => true,
            'supports_withdrawal' => true,
            'withdrawal_fee_type' => FeeTypeEnum::Flat,
            'withdrawal_fee_value' => '2500.00',
        ]);
        WalletTransaction::create([
            'uuid' => (string) Str::uuid7(),
            'wallet_id' => $userWallet->id,
            'type' => WalletTransactionTypeEnum::Purchase,
            'amount' => '50000.00',
            'balance_after' => '100000.00',
            'reference_type' => $order->getMorphClass(),
            'reference_id' => $order->id,
            'payment_method_id' => $method->id,
        ]);
        Discount::create([
            'name' => 'New User 10',
            'code' => 'NEW10',
            'type' => DiscountTypeEnum::Percent,
            'value' => '10.00',
            'min_purchase' => '100000.00',
            'max_uses' => 100,
        ]);

        // Read-back assertions.
        $this->assertNull($platform->fresh()->user_id);
        $this->assertNull($platform->fresh()->business_id);
        $this->assertSame('150000.00', $userWallet->fresh()->balance);
        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($product->fresh()->has_variant);
        $this->assertFalse($plain->fresh()->has_variant);
        $this->assertSame(10, $plain->fresh()->stock);
        $this->assertSame('0W-20', $variant->fresh()->values->first()->name);
        $this->assertSame(1, $viscosity->values()->count());
        $this->assertSame('260000.00', $variant->fresh()->price);

        $order = $order->fresh();
        $this->assertCount(2, $order->shops);
        $this->assertCount(1, $order->items); // hasManyThrough via order_shops
        $this->assertSame('Rovino', $order->address_snapshot['recipient']);
        $this->assertSame('18500.00', $slice->fresh()->shipping_cost);
        $this->assertSame('picked_up', $slice->courierHistories->first()->status->wire());

        $ledger = $userWallet->transactions()->first();
        $this->assertInstanceOf(Order::class, $ledger->reference);
        $this->assertSame('Bank BCA', $ledger->paymentMethod->name);
        $this->assertTrue((bool) $method->supports_withdrawal);
    }

    public function test_cart_rejects_duplicate_product_variant_line(): void
    {
        $user = User::factory()->create();
        $business = $this->makeBusiness('bengkit-x', 'Bengkit X');
        $category = Category::create(['name' => 'Oli', 'slug' => 'oli']);
        $product = Product::create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'name' => 'Oli 10W40',
            'slug' => 'oli-10w40',
            'sku' => 'OLI-1',
            'has_variant' => true,
            'price' => '45000.00',
        ]);
        $cart = Cart::create(['user_id' => $user->id]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'OLI-1-1L',
            'price' => '45000.00',
            'stock' => 5,
        ]);
        $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->expectException(QueryException::class);
        $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    private function makeBusiness(string $slug, string $name): Businesses
    {
        return Businesses::create([
            'slug' => $slug,
            'name' => $name,
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Test ' . $name,
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);
    }
}
