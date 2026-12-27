<?php

namespace Tests\Feature;

use App\Enums\UserRoleEnum;
use App\Enums\ProductStatusEnum;
use App\Models\Businesses;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Cart behaviour: opening a cart, merging identical lines, the variant rules
 * and the stock ceiling, on sqlite in-memory.
 */
class CartFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $shopper;

    private array $headers;

    private Businesses $business;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));

        $this->shopper = User::factory()->create();
        $this->headers = $this->bearer($this->shopper);

        $this->business = Businesses::create([
            'slug' => 'bengkit-keranjang',
            'name' => 'Bengkit',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);

        $this->category = Category::create(['business_id' => null, 'name' => 'Oli', 'slug' => 'oli']);
    }

    private function bearer(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('api')->accessToken];
    }

    private function product(string $name, int $price = 100000, int $stock = 10, bool $hasVariant = false): Product
    {
        return Product::create([
            'business_id' => $this->business->id,
            'category_id' => $this->category->id,
            'name' => $name,
            'slug' => 'k-'.$name,
            'price' => $price,
            'stock' => $stock,
            'weight' => 500,
            'status' => ProductStatusEnum::Active,
            'has_variant' => $hasVariant,
        ]);
    }

    public function test_read_an_empty_cart_first_creates_it(): void
    {
        // The cart row is opened lazily on first contact.
        $this->withHeaders($this->headers)
            ->getJson('/api/cart')
            ->assertStatus(200)
            ->assertJsonPath('data.goods_total', '0.00')
            ->assertJsonPath('data.shop_count', 0)
            ->assertJsonPath('data.ready', true);

        $this->assertDatabaseHas('carts', ['user_id' => $this->shopper->id]);
    }

    public function test_adding_a_plain_product_prices_the_line(): void
    {
        $product = $this->product('Kampas', 75000, 8);

        $this->withHeaders($this->headers)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertStatus(200)
            ->assertJsonPath('message', __('marketplace.cart.added'))
            ->assertJsonPath('data.shop_count', 1)
            ->assertJsonPath('data.goods_total', '150000.00')
            ->assertJsonPath('data.shops.0.total_quantity', 2)
            ->assertJsonPath('data.shops.0.total_weight', 1000)
            ->assertJsonPath('data.shops.0.items.0.unit_price', '75000.00')
            ->assertJsonPath('data.shops.0.items.0.in_stock', true);
    }

    public function test_adding_the_same_product_merges_the_line(): void
    {
        // One row per product, so the cart stays readable and stock maths is simple.
        $product = $this->product('Oli Mesin', 50000, 10);

        $this->withHeaders($this->headers)->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 3]);
        $this->withHeaders($this->headers)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertStatus(200)
            ->assertJsonPath('message', __('marketplace.cart.merged'))
            ->assertJsonPath('data.total_quantity', 5)
            ->assertJsonPath('data.goods_total', '250000.00');

        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_variant_product_requires_a_variant_choice(): void
    {
        $product = $this->product('Shell', 150000, 0, true);
        $product->variants()->create(['sku' => 'SH-1', 'price' => 160000, 'stock' => 3]);

        $this->withHeaders($this->headers)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 1])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.cart.variant_required'));
    }

    public function test_variant_stock_is_authoritative_over_the_parent(): void
    {
        // The parent shows zero stock while the variant has three: adding two works.
        $product = $this->product('Ban', 200000, 0, true);
        $variant = $product->variants()->create(['sku' => 'BAN-13', 'price' => 250000, 'stock' => 3, 'weight' => 1200]);

        $this->withHeaders($this->headers)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 2])
            ->assertStatus(200)
            ->assertJsonPath('data.goods_total', '500000.00')
            ->assertJsonPath('data.shops.0.total_weight', 2400);

        $this->withHeaders($this->headers)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 2])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.cart.insufficient_stock'));
    }

    public function test_inactive_variant_cannot_be_added(): void
    {
        $product = $this->product('Aki', 300000, 0, true);
        $variant = $product->variants()->create(['sku' => 'AKI-K', 'price' => 320000, 'stock' => 5, 'is_active' => false]);

        $this->withHeaders($this->headers)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.cart.variant_unavailable'));
    }

    public function test_draft_product_cannot_be_added(): void
    {
        $product = $this->product('Belum Rilis');
        $product->update(['status' => ProductStatusEnum::Draft]);

        $this->withHeaders($this->headers)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 1])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.cart.product_unavailable'));
    }

    public function test_quantity_can_be_changed_and_is_capped_by_stock(): void
    {
        $product = $this->product('Filter', 40000, 6);
        $itemId = $this->withHeaders($this->headers)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 1])
            ->json('data.shops.0.items.0.id');

        $this->withHeaders($this->headers)
            ->patchJson("/api/cart/items/{$itemId}", ['quantity' => 5])
            ->assertStatus(200)
            ->assertJsonPath('data.goods_total', '200000.00');

        $this->withHeaders($this->headers)
            ->patchJson("/api/cart/items/{$itemId}", ['quantity' => 9])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.cart.insufficient_stock'));
    }

    public function test_line_of_another_shopper_cannot_be_touched(): void
    {
        $product = $this->product('Busi');
        $itemId = $this->withHeaders($this->headers)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 1])
            ->json('data.shops.0.items.0.id');

        $other = $this->bearer(User::factory()->create());

        $this->withHeaders($other)
            ->patchJson("/api/cart/items/{$itemId}", ['quantity' => 3])
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.cart.not_found'));

        $this->withHeaders($other)
            ->deleteJson("/api/cart/items/{$itemId}")
            ->assertStatus(422)
            ->assertJsonPath('message', __('marketplace.cart.not_found'));

        // Guards are reused inside one test process, so the owner's session has
        // to be re-established after requests made as another user.
        $this->headers = $this->bearer($this->shopper);

        $this->withHeaders($this->headers)
            ->deleteJson("/api/cart/items/{$itemId}")
            ->assertStatus(200)
            ->assertJsonPath('data.total_quantity', 0);
    }

    public function test_clearing_the_cart_empties_it(): void
    {
        $product = $this->product('Cairan');
        $this->withHeaders($this->headers)->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 2]);

        $this->withHeaders($this->headers)
            ->deleteJson('/api/cart')
            ->assertStatus(200)
            ->assertJsonPath('message', __('marketplace.cart.cleared'))
            ->assertJsonPath('data.goods_total', '0.00');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_business_accounts_cannot_use_the_cart(): void
    {
        $businessUser = $this->bearer(User::factory()->state(['role' => UserRoleEnum::BusinessOwner])->create());
        $product = $this->product('Barang');

        $this->withHeaders($businessUser)->getJson('/api/cart')->assertStatus(403);
        $this->withHeaders($businessUser)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 1])
            ->assertStatus(403)
            ->assertJsonPath('message', __('business.access.requires_user_account'));
    }

    public function test_cart_requires_a_token(): void
    {
        $this->getJson('/api/cart')->assertStatus(401);
    }
}
