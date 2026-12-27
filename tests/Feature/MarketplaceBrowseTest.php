<?php

namespace Tests\Feature;

use App\Enums\DiscountTypeEnum;
use App\Enums\ProductStatusEnum;
use App\Models\Businesses;
use App\Models\Category;
use App\Models\Courier;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Public marketplace browse: what an anonymous visitor may see, with no token
 * required, on sqlite in-memory.
 */
class MarketplaceBrowseTest extends TestCase
{
    use RefreshDatabase;

    private Businesses $business;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Businesses::create([
            'slug' => 'bengkit-toko',
            'name' => 'Bengkit',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);

        $this->category = Category::create([
            'business_id' => null,
            'name' => 'Oli',
            'slug' => 'oli',
        ]);
    }

    private function product(string $name, ProductStatusEnum $status, bool $hasVariant = false): Product
    {
        return Product::create([
            'business_id' => $this->business->id,
            'category_id' => $this->category->id,
            'name' => $name,
            'slug' => 'p-'.strtolower(str_replace(' ', '-', $name)),
            'price' => 100000,
            'stock' => 10,
            'status' => $status,
            'has_variant' => $hasVariant,
        ]);
    }

    public function test_browsing_needs_no_credentials(): void
    {
        // Anonymous visitors can read the shop window.
        $this->product('Oli Mesin', ProductStatusEnum::Active);

        $this->getJson('/api/products')->assertStatus(200)->assertJsonPath('meta.total', 1);
        $this->getJson('/api/categories')->assertStatus(200);
        $this->getJson('/api/couriers')->assertStatus(200);
    }

    public function test_only_active_products_are_listed(): void
    {
        // Draft and archived rows stay invisible to buyers.
        $this->product('Aktif', ProductStatusEnum::Active);
        $this->product('Draf', ProductStatusEnum::Draft);
        $this->product('Arsip', ProductStatusEnum::Archived);

        $this->getJson('/api/products')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Aktif');
    }

    public function test_product_detail_hides_inactive_variants_and_shows_live_offers(): void
    {
        // The detail page is the buyer's single source for what can be bought now.
        $product = $this->product('Ban Tubeless', ProductStatusEnum::Active, true);
        $product->options()->create(['name' => 'Ukuran'])->values()->create(['name' => '13']);
        $product->variants()->create(['sku' => 'BAN-13', 'price' => 250000, 'stock' => 4, 'is_active' => true]);
        $product->variants()->create(['sku' => 'BAN-14', 'price' => 260000, 'stock' => 1, 'is_active' => false]);

        Discount::create([
            'business_id' => $this->business->id,
            'name' => 'Lunas',
            'code' => 'LUNAS',
            'type' => DiscountTypeEnum::Percent,
            'value' => 10,
            'min_purchase' => 50000,
            'is_active' => true,
        ]);
        Discount::create([
            'business_id' => $this->business->id,
            'name' => 'Kedaluwarsa',
            'code' => 'MATI',
            'type' => DiscountTypeEnum::Fixed,
            'value' => 5000,
            'is_active' => true,
            'valid_until' => now()->subDay(),
        ]);

        $this->getJson('/api/products/'.$product->slug)
            ->assertStatus(200)
            ->assertJsonPath('data.product.name', 'Ban Tubeless')
            ->assertJsonCount(1, 'data.product.variants')
            ->assertJsonPath('data.product.variants.0.sku', 'BAN-13')
            ->assertJsonCount(1, 'data.discounts')
            ->assertJsonPath('data.discounts.0.code', 'LUNAS');
    }

    public function test_inactive_product_detail_is_not_found(): void
    {
        // Draft rows answer 404 rather than leaking their existence as a stub.
        $product = $this->product('Rahasia', ProductStatusEnum::Draft);

        $this->getJson('/api/products/'.$product->slug)
            ->assertStatus(404)
            ->assertJsonPath('message', __('marketplace.browse.not_found'));
    }

    public function test_public_categories_default_to_platform_wide_rows(): void
    {
        // A shop's private categories appear only when that shop is asked for.
        Category::create(['business_id' => $this->business->id, 'name' => 'Spesial Bengkit', 'slug' => 'spesial']);

        $this->getJson('/api/categories')->assertStatus(200)->assertJsonPath('meta.total', 1);
        $this->getJson('/api/categories?business_id='.$this->business->id)
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_search_and_filters_narrow_the_list(): void
    {
        // Name search, sku search and the category filter all reach the query.
        $this->product('Cairan Radiator', ProductStatusEnum::Active);
        $other = $this->product('Kampas Rem', ProductStatusEnum::Active);
        $other->update(['sku' => 'KR-001']);
        $shop = Businesses::create([
            'slug' => 'toko-lain',
            'name' => 'Toko Lain',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Lain',
            'latitude' => -6.1,
            'longitude' => 106.8,
            'postal_code' => '40111',
        ]);
        Product::create([
            'business_id' => $shop->id,
            'category_id' => $this->category->id,
            'name' => 'Antena',
            'slug' => 'antena',
            'price' => 20000,
            'status' => ProductStatusEnum::Active,
        ]);

        $this->getJson('/api/products?search=kampas')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/products?search=KR-001')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/products?business_id='.$shop->id)->assertJsonPath('meta.total', 1);
        $this->getJson('/api/products?category_id='.$this->category->id)->assertJsonPath('meta.total', 3);
    }

    public function test_couriers_list_skips_inactive_channels(): void
    {
        // Only bookable channels are offered at checkout.
        Courier::create(['name' => 'Kurir Kota', 'price_per_kg' => 2000, 'price_per_km' => 1500, 'is_active' => true]);
        Courier::create(['name' => 'Kurir Tidur', 'price_per_kg' => 1000, 'price_per_km' => 1000, 'is_active' => false]);

        $this->getJson('/api/couriers')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kurir Kota')
            ->assertJsonPath('data.0.price_per_km', '1500.00');
    }

    public function test_browse_is_rate_limited(): void
    {
        // 30 requests per minute per IP on the public group.
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/api/couriers')->assertStatus(200);
        }

        $this->getJson('/api/couriers')->assertStatus(429);
    }
}
