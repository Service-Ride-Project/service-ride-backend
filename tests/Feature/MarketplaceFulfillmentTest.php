<?php

namespace Tests\Feature;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\ProductStatusEnum;
use App\Enums\UploadKindEnum;
use App\Enums\UserStatusEnum;
use App\Enums\UserAccountRoleEnum;
use App\Models\Businesses;
use App\Models\Category;
use App\Models\EmployeeBusiness;
use App\Models\Order;
use App\Models\OrderShop;
use App\Models\Product;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\UploadList;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Seller fulfilment from packing to delivery: stage transitions, completion
 * once every shop is delivered, escrow payouts, the invoice register and the
 * cancellation boundary, on sqlite in-memory.
 */
class MarketplaceFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    private User $shopper;

    private array $shopperHeaders;

    private Category $category;

    private UserAddress $address;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));
        Storage::fake('invoices');

        $this->shopper = User::factory()->create();
        $this->shopperHeaders = $this->bearer($this->shopper);
        Wallet::firstOrCreate(['user_id' => $this->shopper->id], ['balance' => 0])->update(['balance' => 1000000]);

        $this->category = Category::create(['business_id' => null, 'name' => 'Oli', 'slug' => 'oli']);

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
    }

    /**
     * Send the next request as the given credentials. Passport caches the
     * resolved user per guard, so the guard is reset before switching accounts.
     *
     * @param array<string, string> $headers Authorization header from bearer().
     * @return static
     */
    private function asHeaders(array $headers): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders($headers);
    }

    private function bearer(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('api')->accessToken];
    }

    private function shop(string $slug, int $price, int $quantity): array
    {
        $business = Businesses::create([
            'slug' => $slug,
            'name' => 'Toko '.$slug,
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Asal '.$slug,
            'latitude' => -6.95,
            'longitude' => 107.61,
            'postal_code' => '40111',
        ]);

        $product = Product::create([
            'business_id' => $business->id,
            'category_id' => $this->category->id,
            'name' => 'Produk '.$slug,
            'slug' => 'produk-'.$slug,
            'sku' => 'SKU-'.strtoupper($slug),
            'price' => $price,
            'stock' => 50,
            'weight' => 1000,
            'status' => ProductStatusEnum::Active,
        ]);

        $owner = User::factory()->business()->create();
        EmployeeBusiness::create(['user_id' => $owner->id, 'businesses_id' => $business->id, 'role' => EmployeeBusinessEnum::Owner]);

        $this->asHeaders($this->shopperHeaders)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => $quantity])
            ->assertOk();

        return [$business, $this->bearer($owner)];
    }

    /**
     * Checkout the current cart across the given shops, with no courier so shipping is free.
     *
     * @param array<int, Businesses> $businesses
     */
    private function checkout(array $businesses): Order
    {
        $this->asHeaders($this->shopperHeaders)
            ->postJson('/api/orders/checkout', [
                'address_id' => $this->address->id,
                'shipments' => array_map(fn (Businesses $b): array => ['business_id' => $b->id], $businesses),
            ])
            ->assertStatus(201);

        return Order::query()->latest('id')->firstOrFail();
    }

    private function shopSlice(Order $order, Businesses $business): OrderShop
    {
        return OrderShop::query()->where('order_id', $order->id)->where('business_id', $business->id)->firstOrFail();
    }

    private function advance(array $headers, Businesses $business, OrderShop $slice, string $status)
    {
        return $this->asHeaders($headers)
            ->patchJson("/api/business/{$business->slug}/orders/{$slice->id}/status", ['status' => $status]);
    }

    private function balanceOf(Businesses $business): float
    {
        return (float) Wallet::query()->where('business_id', $business->id)->value('balance');
    }

    private function escrowBalance(): float
    {
        return (float) Wallet::query()->whereNull('user_id')->whereNull('business_id')->value('balance');
    }

    public function test_seller_sees_only_their_own_slices(): void
    {
        [$shopA, $ownerA] = $this->shop('alpha', 100000, 1);
        [$shopB] = $this->shop('beta', 50000, 2);
        $this->checkout([$shopA, $shopB]);

        $this->asHeaders($ownerA)->getJson("/api/business/{$shopA->slug}/orders")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.delivery_address.full_address', 'Jl. Tujuan 1');

        $this->asHeaders($ownerA)->getJson("/api/business/{$shopB->slug}/orders")
            ->assertForbidden();
    }

    public function test_stages_must_be_reached_in_order(): void
    {
        [$shop, $owner] = $this->shop('gamma', 100000, 1);
        $order = $this->checkout([$shop]);
        $slice = $this->shopSlice($order, $shop);

        $this->advance($owner, $shop, $slice, 'shipped')
            ->assertUnprocessable()
            ->assertJsonPath('message', __('marketplace.fulfilment.invalid_transition'));

        $this->advance($owner, $shop, $slice, 'packed')
            ->assertOk()
            ->assertJsonPath('data.status', 'packed');

        $this->advance($owner, $shop, $slice, 'packed')
            ->assertUnprocessable();

        $this->assertSame(OrderStatusEnum::Processing, $order->refresh()->status);
    }

    public function test_pending_is_not_a_status_a_seller_can_request(): void
    {
        [$shop, $owner] = $this->shop('delta', 100000, 1);
        $slice = $this->shopSlice($this->checkout([$shop]), $shop);

        $this->advance($owner, $shop, $slice, 'pending')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_buyer_may_cancel_while_packed_but_not_once_shipped(): void
    {
        [$shop, $owner] = $this->shop('epsilon', 100000, 1);
        $order = $this->checkout([$shop]);
        $slice = $this->shopSlice($order, $shop);

        $this->advance($owner, $shop, $slice, 'packed')->assertOk();
        $this->advance($owner, $shop, $slice, 'shipped')->assertOk();

        $this->asHeaders($this->shopperHeaders)->postJson("/api/orders/{$order->id}/cancel")
            ->assertUnprocessable()
            ->assertJsonPath('message', __('marketplace.order.not_cancellable'));

        $this->assertSame(OrderStatusEnum::Processing, $order->refresh()->status);
        $this->assertSame(900000.0, (float) Wallet::query()->where('user_id', $this->shopper->id)->value('balance'));
    }

    public function test_order_completes_only_after_every_shop_delivers_and_pays_each_business(): void
    {
        [$shopA, $ownerA] = $this->shop('alpha2', 100000, 1);
        [$shopB, $ownerB] = $this->shop('beta2', 50000, 2);
        $order = $this->checkout([$shopA, $shopB]);

        $this->assertSame(200000.0, (float) $order->grand_total);
        $this->assertSame(200000.0, $this->escrowBalance());

        $sliceA = $this->shopSlice($order, $shopA);
        $sliceB = $this->shopSlice($order, $shopB);

        foreach (['packed', 'shipped', 'delivered'] as $stage) {
            $this->advance($ownerA, $shopA, $sliceA, $stage)->assertOk();
        }

        $order->refresh();
        $this->assertSame(OrderStatusEnum::Processing, $order->status);
        $this->assertNull($order->completed_at);
        $this->assertSame(0.0, $this->balanceOf($shopA), 'nothing is paid before the order completes');
        $this->assertSame(200000.0, $this->escrowBalance());

        $this->advance($ownerB, $shopB, $sliceB, 'packed')->assertOk();
        $this->advance($ownerB, $shopB, $sliceB, 'shipped')->assertOk();
        $this->advance($ownerB, $shopB, $sliceB, 'delivered')->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatusEnum::Delivered, $order->status);
        $this->assertNull($order->completed_at);
        $this->assertSame(0.0, $this->balanceOf($shopB), 'delivery alone does not pay the businesses');
        $this->assertSame(200000.0, $this->escrowBalance());

        $this->asHeaders($this->shopperHeaders)
            ->postJson("/api/orders/{$order->id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $order->refresh();
        $this->assertSame(OrderStatusEnum::Completed, $order->status);
        $this->assertNotNull($order->completed_at);

        $this->assertSame(100000.0, $this->balanceOf($shopA));
        $this->assertSame(100000.0, $this->balanceOf($shopB));
        $this->assertSame(0.0, $this->escrowBalance());
    }

    public function test_confirmation_is_refused_before_delivery_and_only_works_once(): void
    {
        [$shop, $owner] = $this->shop('theta', 100000, 1);
        $order = $this->checkout([$shop]);
        $slice = $this->shopSlice($order, $shop);

        $this->asHeaders($this->shopperHeaders)
            ->postJson("/api/orders/{$order->id}/confirm")
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.order.not_confirmable'));

        foreach (['packed', 'shipped', 'delivered'] as $stage) {
            $this->advance($owner, $shop, $slice, $stage)->assertOk();
        }

        $this->asHeaders($this->shopperHeaders)->postJson("/api/orders/{$order->id}/confirm")->assertOk();
        $this->asHeaders($this->shopperHeaders)
            ->postJson("/api/orders/{$order->id}/confirm")
            ->assertStatus(422);

        $this->assertSame(100000.0, $this->balanceOf($shop));
        $this->assertSame(OrderStatusEnum::Completed, $order->refresh()->status);
    }

    public function test_another_shopper_cannot_confirm_an_order(): void
    {
        [$shop, $owner] = $this->shop('iota', 100000, 1);
        $order = $this->checkout([$shop]);
        $slice = $this->shopSlice($order, $shop);
        foreach (['packed', 'shipped', 'delivered'] as $stage) {
            $this->advance($owner, $shop, $slice, $stage)->assertOk();
        }

        $this->asHeaders($this->bearer(User::factory()->create()))
            ->postJson("/api/orders/{$order->id}/confirm")
            ->assertStatus(404);
        $this->assertSame(OrderStatusEnum::Delivered, $order->refresh()->status);
    }

    public function test_platform_staff_can_complete_a_delivered_order_for_a_dispute(): void
    {
        [$shop, $owner] = $this->shop('kappa', 100000, 1);
        $order = $this->checkout([$shop]);
        $slice = $this->shopSlice($order, $shop);
        foreach (['packed', 'shipped', 'delivered'] as $stage) {
            $this->advance($owner, $shop, $slice, $stage)->assertOk();
        }

        $staff = User::factory()->create(['role' => UserAccountRoleEnum::SuperAdmin]);
        $this->asHeaders($this->bearer($staff))
            ->postJson("/api/super-admin/orders/{$order->id}/confirm")
            ->assertOk();

        $this->assertSame(OrderStatusEnum::Completed, $order->refresh()->status);
        $this->assertSame(100000.0, $this->balanceOf($shop));

        $this->asHeaders($this->shopperHeaders)
            ->postJson("/api/super-admin/orders/{$order->id}/confirm")
            ->assertStatus(403);
    }

    public function test_completed_order_files_an_invoice_in_the_upload_register(): void
    {
        [$shop, $owner] = $this->shop('zeta', 100000, 1);
        $order = $this->checkout([$shop]);
        $slice = $this->shopSlice($order, $shop);

        foreach (['packed', 'shipped', 'delivered'] as $stage) {
            $this->advance($owner, $shop, $slice, $stage)->assertOk();
        }

        $entry = UploadList::query()->where('uploadable_id', $order->id)->where('uploadable_type', Order::class)->firstOrFail();

        $this->assertSame(UploadKindEnum::OrderInvoice, $entry->kind);
        $this->assertSame('invoices', $entry->disk);
        $this->assertSame('application/pdf', $entry->mime_type);
        $this->assertGreaterThan(0, $entry->size_bytes);
        Storage::disk('invoices')->assertExists($entry->path);
        $this->assertStringStartsWith('%PDF', Storage::disk('invoices')->get($entry->path));
    }

    public function test_delivery_records_courier_movements(): void
    {
        [$shop, $owner] = $this->shop('eta', 100000, 1);
        $slice = $this->shopSlice($this->checkout([$shop]), $shop);

        $this->advance($owner, $shop, $slice, 'packed')->assertOk();
        $this->advance($owner, $shop, $slice, 'shipped')->assertOk();

        $this->asHeaders($owner)->getJson("/api/business/{$shop->slug}/orders/{$slice->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'shipped')
            ->assertJsonPath('data.tracking.0.status', 'picked_up');
    }

    public function test_slice_of_another_business_is_not_found_through_a_different_slug(): void
    {
        [$shopA, $ownerA] = $this->shop('theta', 100000, 1);
        [$shopB] = $this->shop('iota', 50000, 1);
        $sliceB = $this->shopSlice($this->checkout([$shopA, $shopB]), $shopB);

        $this->asHeaders($ownerA)->getJson("/api/business/{$shopA->slug}/orders/{$sliceB->id}")
            ->assertNotFound();
    }

    public function test_user_account_role_cannot_use_seller_routes(): void
    {
        [$shop] = $this->shop('kappa', 100000, 1);

        $this->asHeaders($this->shopperHeaders)->getJson("/api/business/{$shop->slug}/orders")
            ->assertForbidden();

        $this->assertSame(UserAccountRoleEnum::User, $this->shopper->fresh()->role);
    }

    public function test_checkout_files_the_order_invoice_before_completion(): void
    {
        [$shop] = $this->shop('gamma', 100000, 1);
        $order = $this->checkout([$shop]);

        $this->assertSame(OrderStatusEnum::Paid, $order->status);
        $entry = UploadList::query()->where('uploadable_id', $order->id)->where('uploadable_type', Order::class)->firstOrFail();
        $this->assertSame(UploadKindEnum::OrderInvoice, $entry->kind);
    }

    public function test_buyer_downloads_their_order_invoice_as_a_pdf(): void
    {
        [$shop] = $this->shop('delta', 100000, 1);
        $order = $this->checkout([$shop]);

        $response = $this->asHeaders($this->shopperHeaders)->get("/api/orders/{$order->id}/invoice");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->streamedContent());
    }

    public function test_another_shopper_cannot_download_an_order_invoice(): void
    {
        [$shop] = $this->shop('epsilon', 100000, 1);
        $order = $this->checkout([$shop]);
        $stranger = User::factory()->create();

        $this->asHeaders($this->bearer($stranger))
            ->get("/api/orders/{$order->id}/invoice")
            ->assertStatus(404);
    }

    public function test_seller_downloads_only_their_own_shop_invoice(): void
    {
        [$shopA, $ownerA] = $this->shop('zeta-a', 100000, 1);
        [$shopB] = $this->shop('zeta-b', 50000, 1);
        $order = $this->checkout([$shopA, $shopB]);
        $sliceA = $this->shopSlice($order, $shopA);

        $response = $this->asHeaders($ownerA)
            ->get("/api/business/{$shopA->slug}/orders/{$sliceA->id}/invoice");

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->streamedContent());
        $entry = UploadList::query()->where('kind', UploadKindEnum::ShopInvoice->value)->firstOrFail();
        $this->assertSame($sliceA->id, $entry->uploadable_id);

        $this->asHeaders($ownerA)
            ->get("/api/business/{$shopB->slug}/orders/{$sliceA->id}/invoice")
            ->assertStatus(403);
    }

    public function test_platform_staff_downloads_any_order_invoice_and_shoppers_cannot(): void
    {
        [$shop] = $this->shop('eta', 100000, 1);
        $order = $this->checkout([$shop]);

        $staff = User::factory()->create(['role' => UserAccountRoleEnum::SuperAdmin]);
        $this->asHeaders($this->bearer($staff))
            ->get("/api/super-admin/orders/{$order->id}/invoice")
            ->assertOk();

        $this->asHeaders($this->shopperHeaders)
            ->get("/api/super-admin/orders/{$order->id}/invoice")
            ->assertStatus(403);
    }
}
