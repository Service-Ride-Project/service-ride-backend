<?php

namespace Tests\Feature;

use App\Enums\ProductStatusEnum;
use App\Models\Businesses;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Public buyer search over products, platform categories and shops, on sqlite
 * in-memory and without a token.
 */
class MarketplaceSearchTest extends TestCase
{
    use RefreshDatabase;

    private Businesses $shop;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shop = Businesses::create([
            'slug' => 'bengkel-maju',
            'name' => 'Bengkel Maju',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);

        $this->category = Category::create([
            'business_id' => null,
            'name' => 'Oli Mesin',
            'slug' => 'oli-mesin',
        ]);
    }

    private function product(string $name, ProductStatusEnum $status = ProductStatusEnum::Active): Product
    {
        return Product::create([
            'business_id' => $this->shop->id,
            'category_id' => $this->category->id,
            'name' => $name,
            'slug' => 'p-'.strtolower(str_replace(' ', '-', $name)),
            'price' => 100000,
            'stock' => 10,
            'status' => $status,
            'has_variant' => false,
        ]);
    }

    public function test_search_groups_matches_by_type(): void
    {
        $this->product('Oli Castrol 1L');

        $response = $this->getJson('/api/search?q=oli');

        $response->assertOk()
            ->assertJsonPath('message', __('marketplace.search.results'))
            ->assertJsonCount(1, 'data.products')
            ->assertJsonPath('data.products.0.name', 'Oli Castrol 1L')
            ->assertJsonCount(1, 'data.categories')
            ->assertJsonPath('data.categories.0.name', 'Oli Mesin')
            ->assertJsonCount(0, 'data.shops');
    }

    public function test_search_finds_shops_by_name(): void
    {
        $response = $this->getJson('/api/search?q=maju');

        $response->assertOk()
            ->assertJsonCount(1, 'data.shops')
            ->assertJsonPath('data.shops.0.slug', 'bengkel-maju')
            ->assertJsonCount(0, 'data.products');
    }

    public function test_search_hides_products_that_are_not_active(): void
    {
        $this->product('Oli Draft', ProductStatusEnum::Draft);
        $this->product('Oli Archived', ProductStatusEnum::Archived);

        $this->getJson('/api/search?q=oli')
            ->assertOk()
            ->assertJsonCount(0, 'data.products');
    }

    public function test_wildcards_in_the_term_match_literally(): void
    {
        $this->product('Oli Castrol');

        $this->getJson('/api/search?q=%25%25')
            ->assertOk()
            ->assertJsonCount(0, 'data.products')
            ->assertJsonCount(0, 'data.categories');
    }

    public function test_whitespace_only_term_is_rejected(): void
    {
        $this->getJson('/api/search?q=%20%20%20')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q']);
    }

    public function test_term_shorter_than_two_characters_is_rejected(): void
    {
        $this->getJson('/api/search?q=a')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q']);
    }

    public function test_missing_term_is_rejected(): void
    {
        $this->getJson('/api/search')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q']);
    }

    public function test_limit_out_of_range_is_rejected(): void
    {
        $this->getJson('/api/search?q=oli&limit=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['limit']);

        $this->getJson('/api/search?q=oli&limit=21')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['limit']);
    }

    public function test_limit_caps_rows_per_type(): void
    {
        $this->product('Oli Satu');
        $this->product('Oli Dua');
        $this->product('Oli Tiga');

        $this->getJson('/api/search?q=oli&limit=2')
            ->assertOk()
            ->assertJsonCount(2, 'data.products');
    }
}
