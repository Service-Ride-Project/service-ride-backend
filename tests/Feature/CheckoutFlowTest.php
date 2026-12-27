<?php

namespace Tests\Feature;

use App\Enums\UserRoleEnum;
use App\Enums\DiscountTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\ProductStatusEnum;
use App\Enums\WalletTransactionTypeEnum;
use App\Models\Businesses;
use App\Models\Category;
use App\Models\Courier;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Checkout economics and the order lifecycle: three-level snapshots, courier
 * pricing, discount redemption, the escrow ledger and cancellation refunds,
 * on sqlite in-memory.
 */
class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $shopper;

    private array $headers;

    private Category $category;

    private UserAddress $address;

    private Courier $courier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));

        $this->shopper = User::factory()->create();
        $this->headers = $this->bearer($this->shopper);
        $this->fund(1000000);

        $this->category = Category::create(['business_id' => null, 'name' => 'Suku Cadang', 'slug' => 'suku-cadang']);

        $this->address = UserAddress::create([
            'user_id' => $this->shopper->id,
            'name' => 'Rumah',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Tujuan 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);

        $this->courier = Courier::create([
            'name' => 'Kurir Kota',
            'price_per_kg' => 2000,
            'price_per_km' => 1000,
            'is_active' => true,
        ]);
    }

    private function bearer(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('api')->accessToken];
    }

    private function fund(float $amount): void
    {
        Wallet::firstOrCreate(['user_id' => $this->shopper->id], ['balance' => 0])->update(['balance' => $amount]);
    }

    private function balance(): float
    {
        return (float) Wallet::query()->where('user_id', $this->shopper->id)->value('balance');
    }

    private function escrowBalance(): float
    {
        return (float) Wallet::query()->whereNull('user_id')->whereNull('business_id')->value('balance');
    }

    /**
     * A business with one active product at the given coordinates.
     */
    private function shop(string $slug, float $lat, float $lng, int $price = 100000, int $weight = 2000): Businesses
    {
        $business = Businesses::create([
            'slug' => $slug,
            'name' => 'Toko '.$slug,
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Asal '.$slug,
            'latitude' => $lat,
            'longitude' => $lng,
            'postal_code' => '40111',
        ]);

        Product::create([
            'business_id' => $business->id,
            'category_id' => $this->category->id,
            'name' => 'Produk '.$slug,
            'slug' => 'produk-'.$slug,
            'sku' => 'SKU-'.strtoupper($slug),
            'price' => $price,
            'stock' => 10,
            'weight' => $weight,
            'status' => ProductStatusEnum::Active,
        ]);

        return $business;
    }

    private function cartProduct(Product $product, int $quantity = 1): void
    {
        $this->withHeaders($this->headers)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => $quantity])
            ->assertStatus(200);
    }

    private function productOf(Businesses $business): Product
    {
        return Product::query()->where('business_id', $business->id)->firstOrFail();
    }

    public function test_checkout_creates_the_three_level_order_and_moves_money_to_escrow(): void
    {
        // Two shops, one courier choice, one percent code: everything is
        // snapshotted and the buyer is debited into the platform wallet.
        $near = $this->shop('dekat', -6.9, 107.6);
        $far = $this->shop('jauh', -6.9, 108.6);
        $this->cartProduct($this->productOf($near));
        $this->cartProduct($this->productOf($far));

        $discount = Discount::create([
            'business_id' => $near->id,
            'name' => 'Potongan Toko',
            'code' => 'HEMAT',
            'type' => DiscountTypeEnum::Percent,
            'value' => 10,
            'min_purchase' => 50000,
            'max_uses' => 5,
            'is_active' => true,
        ]);

        $response = $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [
                    ['business_id' => $near->id, 'courier_id' => $this->courier->id],
                    ['business_id' => $far->id],
                ],
                'discount_codes' => ['hemat'],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.subtotal', '200000.00')
            ->assertJsonPath('data.discount_total', '10000.00')
            ->assertJsonPath('data.shop_count', 2)
            ->assertJsonPath('data.applied_discounts.0.code', 'HEMAT')
            ->assertJsonPath('data.applied_discounts.0.amount', '10000.00')
            ->assertJsonPath('data.shops.0.business_name', 'Toko dekat')
            ->assertJsonPath('data.shops.0.courier.name', 'Kurir Kota')
            ->assertJsonPath('data.shops.0.shipping_breakdown.weight_free', false)
            ->assertJsonPath('data.shops.1.courier', null)
            ->assertJsonPath('data.shops.1.shipping_cost', '0.00');

        $grandTotal = (float) $response->json('data.grand_total');
        $orderId = (int) $response->json('data.id');

        $this->assertSame(190000.0, $grandTotal - (float) $response->json('data.shops.0.shipping_cost'));
        $this->assertSame(1000000 - $grandTotal, $this->balance());
        $this->assertSame($grandTotal, $this->escrowBalance());

        $this->assertDatabaseCount('order_shops', 2);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(9, (int) $this->productOf($near)->fresh()->stock);
        $this->assertSame(1, (int) $discount->fresh()->used_count);

        $rows = WalletTransaction::query()->where('reference_id', $orderId)->get();
        $this->assertCount(2, $rows);
        $this->assertTrue($rows->every(fn (WalletTransaction $row): bool => $row->type === WalletTransactionTypeEnum::Purchase));
        // The buyer and the escrow wallet each carry one row of the paid amount.
        $this->assertSame([$grandTotal, $grandTotal], $rows->map(fn (WalletTransaction $row): float => (float) $row->amount)->all());
    }

    public function test_shipping_free_rules_apply_per_component(): void
    {
        // Half a kilogram over 100 km: weight is free, distance is charged.
        $shop = $this->shop('ringan', -6.9, 107.6, 50000, 500);
        $far = UserAddress::create([
            'user_id' => $this->shopper->id,
            'name' => 'Jauh',
            'province_id' => 1,
            'city_id' => 3,
            'full_address' => 'Jl. Sangat Jauh',
            'latitude' => -6.9,
            'longitude' => 108.6,
            'postal_code' => '40200',
        ]);
        $this->cartProduct($this->productOf($shop));

        $response = $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $far->id,
                'shipments' => [['business_id' => $shop->id, 'courier_id' => $this->courier->id]],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.shops.0.shipping_breakdown.weight_free', true)
            ->assertJsonPath('data.shops.0.shipping_breakdown.distance_free', false)
            ->assertJsonPath('data.shops.0.shipping_breakdown.kg_part', '0.00');

        $distance = (float) $response->json('data.shops.0.shipping_distance');
        $this->assertGreaterThan(1, $distance);
        $this->assertSame(
            number_format(round(1000 * $distance, 2), 2, '.', ''),
            $response->json('data.shops.0.shipping_cost'),
        );
    }

    public function test_checkout_is_refused_when_the_wallet_is_short_and_writes_nothing(): void
    {
        // A too-small balance stops the order entirely: no order, no ledger,
        // no stock movement, and the cart stays filled.
        $shop = $this->shop('mahal', -6.9, 107.6, 900000);
        $this->cartProduct($this->productOf($shop));
        $this->fund(1000);

        $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [['business_id' => $shop->id]],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.order.insufficient_balance'));

        $this->assertSame(1000.0, $this->balance());
        $this->assertSame(0.0, $this->escrowBalance());
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('wallet_transactions', 0);
        $this->assertSame(10, (int) $this->productOf($shop)->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_checkout_stops_when_stock_ran_out_after_adding(): void
    {
        // Stock is re-read under a row lock at checkout time.
        $shop = $this->shop('stok', -6.9, 107.6);
        $product = $this->productOf($shop);
        $this->cartProduct($product, 3);
        $product->update(['stock' => 1]);

        $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [['business_id' => $shop->id]],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.order.insufficient_stock'));

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, (int) $product->fresh()->stock);
    }

    public function test_checkout_stops_when_the_product_went_off_sale(): void
    {
        $shop = $this->shop('draft', -6.9, 107.6);
        $product = $this->productOf($shop);
        $this->cartProduct($product);
        $product->update(['status' => ProductStatusEnum::Draft]);

        $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [['business_id' => $shop->id]],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.order.unavailable_item'));
    }

    public function test_unusable_discount_codes_are_rejected(): void
    {
        // Three ways a code cannot be redeemed: unknown, quota spent, minimum not met.
        $shop = $this->shop('diskon', -6.9, 107.6);
        $this->cartProduct($this->productOf($shop));

        $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [['business_id' => $shop->id]],
                'discount_codes' => ['TIDAKADA'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.order.unusable_discount'));

        Discount::create([
            'business_id' => $shop->id,
            'name' => 'Kuota Penuh',
            'code' => 'PENUH',
            'type' => DiscountTypeEnum::Fixed,
            'value' => 5000,
            'max_uses' => 1,
            'used_count' => 1,
            'is_active' => true,
        ]);
        $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [['business_id' => $shop->id]],
                'discount_codes' => ['penuh'],
            ])
            ->assertStatus(422);

        Discount::create([
            'business_id' => $shop->id,
            'name' => 'Minimal Besar',
            'code' => 'KEMAHAL',
            'type' => DiscountTypeEnum::Percent,
            'value' => 10,
            'min_purchase' => 900000,
            'is_active' => true,
        ]);
        $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [['business_id' => $shop->id]],
                'discount_codes' => ['kemahal'],
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_unknown_courier_and_address_are_rejected(): void
    {
        // Chosen ids must exist and be usable.
        $shop = $this->shop('kurir', -6.9, 107.6);
        $this->cartProduct($this->productOf($shop));

        $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [['business_id' => $shop->id, 'courier_id' => 999]],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.order.unknown_courier'));

        $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => 555,
                'shipments' => [['business_id' => $shop->id]],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.order.unknown_address'));
    }

    public function test_empty_cart_cannot_check_out(): void
    {
        $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', ['address_id' => $this->address->id, 'shipments' => []])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.order.empty_cart'));
    }

    public function test_cancelling_refunds_restocks_and_returns_the_discount_use(): void
    {
        // A paid order that is cancelled returns every moved value.
        $shop = $this->shop('batal', -6.9, 107.6);
        $product = $this->productOf($shop);
        $this->cartProduct($product);

        Discount::create([
            'business_id' => $shop->id,
            'name' => 'Bonus',
            'code' => 'BONUS',
            'type' => DiscountTypeEnum::Fixed,
            'value' => 10000,
            'max_uses' => 2,
            'is_active' => true,
        ]);

        $order = $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [['business_id' => $shop->id]],
                'discount_codes' => ['BONUS'],
            ])
            ->assertStatus(201)
            ->json('data.id');

        $paid = (float) Order::query()->find($order)->grand_total;
        $this->assertSame(9, (int) $product->fresh()->stock);

        $this->withHeaders($this->headers)
            ->postJson("/api/orders/{$order}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'refunded');

        $this->assertSame(1000000.0, $this->balance());
        $this->assertSame(0.0, $this->escrowBalance());
        $this->assertSame(10, (int) $product->fresh()->stock);
        $this->assertSame(0, (int) Discount::query()->where('code', 'BONUS')->value('used_count'));
        $this->assertSame(4, WalletTransaction::query()->whereIn('type', [WalletTransactionTypeEnum::Purchase->value, WalletTransactionTypeEnum::Refund->value])->count());
        $this->assertNotNull(Order::query()->find($order)->cancelled_at);
        $this->assertGreaterThan(0, $paid);
    }

    public function test_completed_orders_can_no_longer_be_cancelled(): void
    {
        $shop = $this->shop('selesai', -6.9, 107.6);
        $this->cartProduct($this->productOf($shop));
        $id = $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [['business_id' => $shop->id]],
            ])->json('data.id');

        Order::query()->whereKey($id)->update(['status' => OrderStatusEnum::Completed->value]);

        $this->withHeaders($this->headers)
            ->postJson("/api/orders/{$id}/cancel")
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.order.not_cancellable'));
    }

    public function test_orders_are_private_to_their_buyer(): void
    {
        // Another shopper sees neither the list nor the detail.
        $shop = $this->shop('privat', -6.9, 107.6);
        $this->cartProduct($this->productOf($shop));
        $id = $this->withHeaders($this->headers)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => [['business_id' => $shop->id]],
            ])->json('data.id');

        $this->withHeaders($this->headers)
            ->getJson('/api/orders')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $other = $this->bearer(User::factory()->create());
        $this->withHeaders($other)->getJson('/api/orders')->assertJsonPath('meta.total', 0);
        $this->withHeaders($other)->getJson("/api/orders/{$id}")->assertStatus(404);

        $this->headers = $this->bearer($this->shopper);
        $this->withHeaders($this->headers)
            ->getJson("/api/orders/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.item_count', 1);
    }

    public function test_business_accounts_cannot_check_out(): void
    {
        $businessUser = $this->bearer(User::factory()->state(['role' => UserRoleEnum::BusinessOwner])->create());

        $this->withHeaders($businessUser)
            ->postJson('/api/orders/checkout', ['address_id' => $this->address->id, 'shipments' => []])
            ->assertStatus(403);
    }
}
