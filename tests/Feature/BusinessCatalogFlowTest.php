<?php

namespace Tests\Feature;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\ProductStatusEnum;
use App\Models\Businesses;
use App\Models\Category;
use App\Models\EmployeeBusiness;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Category, product and variant CRUD through the business catalog routes,
 * including the inline option/variant sync, on sqlite in-memory.
 */
class BusinessCatalogFlowTest extends TestCase
{
    use RefreshDatabase;

    private Businesses $business;

    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));

        $this->business = $this->makeBusiness('bengkit-catalog', 'Bengkit');
        $this->headers = $this->bearer($this->member(EmployeeBusinessEnum::Owner, $this->business->id));
    }

    private function makeBusiness(string $slug, string $name): Businesses
    {
        return Businesses::create([
            'slug' => $slug,
            'name' => $name,
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);
    }

    private function member(EmployeeBusinessEnum $role, int $businessId): User
    {
        $user = User::factory()->business()->create();
        EmployeeBusiness::create([
            'user_id' => $user->id,
            'businesses_id' => $businessId,
            'role' => $role,
        ]);

        return $user;
    }

    private function bearer(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('api')->accessToken];
    }

    private function category(string $name, ?int $businessId = null): Category
    {
        return Category::create([
            'business_id' => $businessId ?? $this->business->id,
            'name' => $name,
            'slug' => 'cat-'.Str::slug($name).'-'.strtolower(Str::random(4)),
        ]);
    }

    /**
     * A platform-wide category row (no owning business).
     */
    private function platformCategory(string $name): Category
    {
        return Category::create([
            'business_id' => null,
            'name' => $name,
            'slug' => 'cat-'.Str::slug($name).'-'.strtolower(Str::random(4)),
        ]);
    }

    public function test_category_create_generates_slug_and_lists_it(): void
    {
        // A created category is owned by the routed business and gets a slug.
        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-catalog/categories', [
                'name' => 'Suku Cadang Motor',
                'description' => 'Underbelly parts',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.business_id', $this->business->id)
            ->assertJsonPath('data.name', 'Suku Cadang Motor')
            ->assertJsonPath('data.slug', 'suku-cadang-motor')
            ->assertJsonPath('data.parent_id', null);

        $this->withHeaders($this->headers)
            ->getJson('/api/business/bengkit-catalog/categories')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_platform_categories_are_visible_to_every_business(): void
    {
        // Rows without an owner are readable everywhere but never listed for a
        // business that does not own them.
        $platform = $this->platformCategory('Ban');
        $other = $this->makeBusiness('toko-lain', 'Toko Lain');

        $this->withHeaders($this->headers)
            ->getJson('/api/business/bengkit-catalog/categories')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->headers = $this->bearer($this->member(EmployeeBusinessEnum::Owner, $other->id));
        $this->withHeaders($this->headers)
            ->getJson('/api/business/toko-lain/categories/'.$platform->id)
            ->assertStatus(200);
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        // Names are unique per business, regardless of case.
        $this->category('Oli', $this->business->id);

        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-catalog/categories', ['name' => 'oli'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('catalog.category.name_taken'));
    }

    public function test_category_parent_must_be_visible(): void
    {
        // A parent from another business cannot be used.
        $foreign = $this->category('Asing', $this->makeBusiness('asing-shop', 'Asing')->id);

        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-catalog/categories', [
                'name' => 'Anak',
                'parent_id' => $foreign->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', __('catalog.category.unknown_parent'));
    }

    public function test_category_update_renames_and_regenerates_slug(): void
    {
        // Renaming keeps the record but produces a fresh slug.
        $category = $this->category('Nama Lama', $this->business->id);

        $this->withHeaders($this->headers)
            ->patchJson("/api/business/bengkit-catalog/categories/{$category->id}", ['name' => 'Nama Baru'])
            ->assertStatus(200)
            ->assertJsonPath('data.slug', 'nama-baru');
    }

    public function test_category_cannot_be_nested_under_its_own_descendant(): void
    {
        // Moving a parent under its child would create a cycle.
        $parent = $this->category('Induk', $this->business->id);
        $child = $this->category('Anak', $this->business->id);
        $child->update(['parent_id' => $parent->id]);

        $this->withHeaders($this->headers)
            ->patchJson("/api/business/bengkit-catalog/categories/{$parent->id}", ['parent_id' => $child->id])
            ->assertStatus(422)
            ->assertJsonPath('message', __('catalog.category.unknown_parent'));
    }

    public function test_category_deletion_is_blocked_while_in_use(): void
    {
        // Children keep the parent alive; removing the child frees it.
        $parent = $this->category('Induk Dihapus', $this->business->id);
        $child = $this->category('Anak Dihapus', $this->business->id);
        $child->update(['parent_id' => $parent->id]);

        $this->withHeaders($this->headers)
            ->deleteJson("/api/business/bengkit-catalog/categories/{$parent->id}")
            ->assertStatus(422)
            ->assertJsonPath('message', __('catalog.category.in_use'));

        $this->withHeaders($this->headers)
            ->deleteJson("/api/business/bengkit-catalog/categories/{$child->id}")
            ->assertStatus(200);
    }

    public function test_product_create_with_inline_options_and_variants(): void
    {
        // One call builds the whole variant tree and labels come from values.
        $category = $this->category('Oli Motor', $this->business->id);

        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-catalog/products', [
                'name' => 'Shell Helix',
                'category_id' => $category->id,
                'price' => 150000,
                'stock' => 0,
                'condition' => 'new',
                'status' => 'active',
                'images' => ['products/shell-1.jpg', 'products/shell-2.jpg'],
                'options' => [
                    ['name' => 'Warna', 'values' => ['Merah', 'Hitam']],
                    ['name' => 'Ukuran', 'values' => ['1L', '2L']],
                ],
                'variants' => [
                    ['sku' => 'SH-R-1L', 'price' => 160000, 'stock' => 5, 'weight' => 1200,
                        'values' => [['option' => 'Warna', 'value' => 'Merah'], ['option' => 'Ukuran', 'value' => '1L']]],
                    ['sku' => 'SH-H-2L', 'price' => 300000, 'stock' => 2,
                        'values' => [['option' => 'Warna', 'value' => 'Hitam'], ['option' => 'Ukuran', 'value' => '2L']]],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.has_variant', true)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.condition', 'new')
            ->assertJsonPath('data.slug', 'shell-helix')
            ->assertJsonCount(2, 'data.options')
            ->assertJsonCount(2, 'data.variants')
            ->assertJsonPath('data.variants.0.sku', 'SH-R-1L')
            ->assertJsonPath('data.variants.0.label', 'Merah / 1L')
            ->assertJsonPath('data.variants.0.stock', 5)
            ->assertJsonCount(2, 'data.variants.0.values')
            ->assertJsonPath('data.images.0.is_primary', true)
            ->assertJsonPath('data.images.1.is_primary', false);
    }

    public function test_variant_option_reference_must_exist_on_the_product(): void
    {
        // A variant naming an option the payload never declares is refused and
        // nothing is left behind.
        $category = $this->category('Aksesoris', $this->business->id);

        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-catalog/products', [
                'name' => 'Kampas Rem',
                'category_id' => $category->id,
                'price' => 50000,
                'options' => [['name' => 'Warna', 'values' => ['Merah']]],
                'variants' => [
                    ['sku' => 'KR-1', 'price' => 50000, 'values' => [['option' => 'Ukuran', 'value' => 'L']]],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', __('catalog.product.unknown_option'));

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_variants', 0);
    }

    public function test_duplicate_variant_sku_in_one_payload_is_rejected(): void
    {
        // The distinct rule stops a self-colliding payload before the database.
        $category = $this->category('Ban', $this->business->id);

        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-catalog/products', [
                'name' => 'Ban Tubeless',
                'category_id' => $category->id,
                'price' => 200000,
                'variants' => [
                    ['sku' => 'BAN-13', 'price' => 200000],
                    ['sku' => 'BAN-13', 'price' => 210000],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['variants.0.sku', 'variants.1.sku']);
    }

    public function test_product_category_must_be_visible(): void
    {
        // Categories from another business are not selectable.
        $foreign = $this->category('Milik Tetangga', $this->makeBusiness('lainnya', 'Lainnya')->id);

        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-catalog/products', [
                'name' => 'Produk Salah Kategori',
                'category_id' => $foreign->id,
                'price' => 10000,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', __('catalog.product.unknown_category'));
    }

    public function test_plain_product_without_variants_keeps_its_own_stock(): void
    {
        // The seller-intent switch: no variants means product-level sku/stock.
        $category = $this->category(' kampas ', $this->business->id);

        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-catalog/products', [
                'name' => 'Kampas Rem Honda',
                'category_id' => $category->id,
                'sku' => 'KR-H1',
                'price' => 75000,
                'stock' => 12,
                'weight' => 400,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.has_variant', false)
            ->assertJsonPath('data.sku', 'KR-H1')
            ->assertJsonPath('data.stock', 12)
            ->assertJsonPath('data.price', '75000.00')
            ->assertJsonPath('data.status', 'draft');
    }

    public function test_product_update_replaces_variant_set(): void
    {
        // Sending variants replaces them wholesale, dropping the omitted row.
        $product = $this->variantProduct();

        $this->withHeaders($this->headers)
            ->patchJson("/api/business/bengkit-catalog/products/{$product->id}", [
                'options' => [
                    ['name' => 'Warna', 'values' => ['Merah', 'Hitam']],
                    ['name' => 'Ukuran', 'values' => ['1L', '2L']],
                ],
                'variants' => [
                    ['sku' => 'SH-R-1L', 'price' => 165000, 'stock' => 9,
                        'values' => [['option' => 'Warna', 'value' => 'Merah'], ['option' => 'Ukuran', 'value' => '1L']]],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.variants')
            ->assertJsonPath('data.variants.0.price', '165000.00');

        $this->assertDatabaseCount('product_variants', 1);
    }

    public function test_variant_endpoints_add_update_and_remove(): void
    {
        // The light path for stock and price edits on a plain product.
        $category = $this->category('Rodi', $this->business->id);
        $product = Product::create([
            'business_id' => $this->business->id,
            'category_id' => $category->id,
            'name' => 'Batang Roda',
            'slug' => 'batang-roda',
            'price' => 90000,
            'stock' => 4,
        ]);

        $created = $this->withHeaders($this->headers)
            ->postJson("/api/business/bengkit-catalog/products/{$product->id}/variants", [
                'sku' => 'BR-LEFT',
                'price' => 95000,
                'stock' => 2,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.sku', 'BR-LEFT')
            ->json('data.id');

        $this->assertNotNull($created);
        $this->withHeaders($this->headers)
            ->patchJson("/api/business/bengkit-catalog/products/{$product->id}/variants/{$created}", ['stock' => 0])
            ->assertStatus(200)
            ->assertJsonPath('data.stock', 0);

        $this->withHeaders($this->headers)
            ->deleteJson("/api/business/bengkit-catalog/products/{$product->id}/variants/{$created}")
            ->assertStatus(200);

        $this->assertDatabaseCount('product_variants', 0);
    }

    public function test_product_archive_is_a_soft_delete(): void
    {
        // Archived products vanish from the seller surface but keep their row.
        $product = $this->variantProduct();

        $this->withHeaders($this->headers)
            ->deleteJson("/api/business/bengkit-catalog/products/{$product->id}")
            ->assertStatus(200);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->withHeaders($this->headers)
            ->getJson("/api/business/bengkit-catalog/products/{$product->id}")
            ->assertStatus(404)
            ->assertJsonPath('message', __('catalog.product.not_found'));
    }

    public function test_products_are_isolated_between_businesses(): void
    {
        // Another shop's owner gets 404, never 403, so ids stay private.
        $product = $this->variantProduct();
        $other = $this->member(EmployeeBusinessEnum::Owner, $this->makeBusiness('pesaing', 'Pesaing')->id);

        $this->withHeaders($this->bearer($other))
            ->getJson("/api/business/pesaing/products/{$product->id}")
            ->assertStatus(404);

        $this->withHeaders($this->bearer($other))
            ->getJson('/api/business/pesaing/products')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0);
    }

    public function test_filters_narrow_the_seller_list(): void
    {
        // Status and search filters reach the query.
        $category = $this->category('Filter', $this->business->id);
        Product::create([
            'business_id' => $this->business->id,
            'category_id' => $category->id,
            'name' => 'Cairan Radiator',
            'slug' => 'cairan-radiator',
            'price' => 45000,
            'status' => ProductStatusEnum::Active,
        ]);
        $this->variantProduct();

        $this->withHeaders($this->headers)
            ->getJson('/api/business/bengkit-catalog/products?status=active')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Cairan Radiator');

        $this->withHeaders($this->headers)
            ->getJson('/api/business/bengkit-catalog/products?search=shell')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Shell Helix');
    }

    /**
     * A draft product carrying one variant, used to test wholesale replacement.
     */
    private function variantProduct(): Product
    {
        $category = $this->category('Oli', $this->business->id);

        $product = Product::create([
            'business_id' => $this->business->id,
            'category_id' => $category->id,
            'name' => 'Shell Helix',
            'slug' => 'shell-helix-legacy',
            'price' => 150000,
            'has_variant' => true,
            'status' => ProductStatusEnum::Draft,
        ]);

        $product->variants()->create(['sku' => 'SH-H-2L', 'price' => 300000, 'stock' => 2]);

        return $product;
    }
}
