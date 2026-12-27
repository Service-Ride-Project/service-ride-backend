<?php

namespace Tests\Feature;

use App\Enums\CheckoutResultEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\UserAccountRoleEnum;
use App\Models\Order;
use App\Models\Product;
use App\Models\UploadList;
use App\Models\UserAddress;
use App\Models\User;
use App\Services\CartService;
use Database\Seeders\DemoMarketplaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * The demo seeder's scenarios behave the way the API promises: every account
 * state logs in or is refused as designed, every order state exists, and each
 * order has its invoice filed.
 */
class SeededScenariosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));
        Storage::fake('invoices');
        $this->seed(DemoMarketplaceSeeder::class);
    }

    /**
     * Log in with a demo account and return the response.
     *
     * @param string $key Local part of the demo email.
     * @return \Illuminate\Testing\TestResponse The login response.
     */
    private function login(string $key)
    {
        // Each demo login is a separate client; clear the login rate limit between them.
        Cache::flush();

        return $this->postJson('/api/login', ['email' => $key.'@demo.test', 'password' => 'password']);
    }

    /**
     * Bearer headers for a demo account.
     *
     * @param string $key Local part of the demo email.
     * @return array<string, string> Authorization header for the account.
     */
    private function headersFor(string $key): array
    {
        $token = $this->login($key)->json('data.access_token');

        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_every_account_state_logs_in_or_is_refused_as_designed(): void
    {
        $this->login('buyer')->assertOk()->assertJsonPath('data.not_verified_email', false)->assertJsonPath('data.businesses', []);
        $this->login('buyer2')->assertOk();
        $this->login('noaddress')->assertOk();

        $this->login('unverified')->assertOk()->assertJsonPath('data.not_verified_email', true);
        $this->login('blocked')->assertForbidden();

        $this->login('superadmin')->assertOk()->assertJsonPath('data.user.role', 'super_admin');
        $this->assertSame(UserAccountRoleEnum::SuperAdmin, User::query()->where('email', 'superadmin@demo.test')->firstOrFail()->role);
    }

    public function test_unverified_account_is_gated_from_feature_routes(): void
    {
        $this->withHeaders($this->headersFor('unverified'))
            ->getJson('/api/payment-methods')
            ->assertForbidden();
    }

    public function test_multi_business_owner_sees_each_membership_at_login(): void
    {
        $response = $this->login('multi-owner')->assertOk();

        $this->assertCount(2, $response->json('data.businesses'));
        $this->assertEqualsCanonicalizing(
            ['bengkel-maju-jaya', 'ban-sejahtera'],
            array_column($response->json('data.businesses'), 'slug'),
        );
    }

    public function test_business_owner_with_no_products_still_logs_in_but_is_unverified(): void
    {
        $this->login('owner-unverified')->assertOk()->assertJsonPath('data.not_verified_email', true);
        $this->login('owner-blocked')->assertForbidden();
    }

    public function test_every_order_state_is_seeded_and_each_order_has_its_invoice(): void
    {
        $states = Order::query()->pluck('status')->map(fn ($status) => $status->value)->all();

        foreach ([OrderStatusEnum::Paid, OrderStatusEnum::Processing, OrderStatusEnum::Delivered, OrderStatusEnum::Completed, OrderStatusEnum::Refunded] as $state) {
            $this->assertContains($state->value, $states, 'missing order state '.$state->name);
        }

        $invoices = UploadList::query()->where('uploadable_type', Order::class)->count();
        $this->assertSame(Order::query()->count(), $invoices, 'every order should have a filed invoice');
    }

    public function test_seeded_stock_reflects_the_orders_placed(): void
    {
        $oil = Product::query()->where('slug', 'oli-5w30')->firstOrFail();

        $this->assertLessThan(40, $oil->stock, 'orders consumed oil stock');
        $this->assertSame(0, Product::query()->where('slug', 'busi-iridium')->firstOrFail()->stock);
    }

    public function test_shopper_without_balance_is_refused_at_checkout(): void
    {
        $headers = $this->headersFor('buyer2');
        $product = Product::query()->where('slug', 'oli-5w30')->firstOrFail();
        $this->app->make(CartService::class)->add(User::query()->where('email', 'buyer2@demo.test')->firstOrFail(), $product->id, null, 1);

        $this->withHeaders($headers)
            ->postJson('/api/orders/checkout', ['address_id' => $this->addressIdFor('buyer2'), 'shipments' => [], 'codes' => []])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.order.insufficient_balance'));
    }

    public function test_shopper_without_address_is_refused_at_checkout(): void
    {
        $headers = $this->headersFor('noaddress');
        $product = Product::query()->where('slug', 'oli-5w30')->firstOrFail();
        $this->app->make(CartService::class)->add(User::query()->where('email', 'noaddress@demo.test')->firstOrFail(), $product->id, null, 1);

        $this->withHeaders($headers)
            ->postJson('/api/orders/checkout', ['address_id' => 999999, 'shipments' => [], 'codes' => []])
            ->assertStatus(422);
    }

    /**
     * Address id of a demo shopper.
     *
     * @param string $key Local part of the demo email.
     * @return int Id of the account's first address, or 0 when it has none.
     */
    private function addressIdFor(string $key): int
    {
        $userId = User::query()->where('email', $key.'@demo.test')->value('id');

        return (int) UserAddress::query()->where('user_id', $userId)->value('id');
    }
}
