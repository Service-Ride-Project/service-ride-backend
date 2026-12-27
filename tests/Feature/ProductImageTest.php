<?php

namespace Tests\Feature;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\ProductStatusEnum;
use App\Enums\UploadKindEnum;
use App\Models\Businesses;
use App\Models\Category;
use App\Models\EmployeeBusiness;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\UploadList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Product picture upload and removal by the owning business, with every stored
 * file registered in the upload list, on sqlite in-memory and the fake public disk.
 */
class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    private Businesses $business;

    private Product $product;

    private array $ownerHeaders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));
        Storage::fake('public');

        $this->business = Businesses::create([
            'slug' => 'bengkel-foto',
            'name' => 'Bengkel Foto',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Kamera 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);

        $category = Category::create(['business_id' => null, 'name' => 'Oli', 'slug' => 'oli']);
        $this->product = Product::create([
            'business_id' => $this->business->id,
            'category_id' => $category->id,
            'name' => 'Oli Mesin',
            'slug' => 'oli-mesin',
            'price' => 100000,
            'stock' => 10,
            'status' => ProductStatusEnum::Active,
            'has_variant' => false,
        ]);

        $owner = User::factory()->business()->create();
        EmployeeBusiness::create(['user_id' => $owner->id, 'businesses_id' => $this->business->id, 'role' => EmployeeBusinessEnum::Owner]);

        $this->app['auth']->forgetGuards();
        $this->ownerHeaders = ['Authorization' => 'Bearer '.$owner->createToken('api')->accessToken];
    }

    private function upload(string $name = 'depan.jpg', ?string $mime = null, bool $primary = false)
    {
        $file = UploadedFile::fake()->image($name, 400, 400);

        return $this->withHeaders($this->ownerHeaders)->post(
            "/api/business/{$this->business->slug}/products/{$this->product->id}/images",
            array_filter(['image' => $file, 'is_primary' => $primary ? '1' : null]),
            ['Accept' => 'application/json'],
        );
    }

    public function test_first_upload_is_stored_registered_and_made_primary(): void
    {
        $response = $this->upload()->assertCreated()
            ->assertJsonPath('data.is_primary', true)
            ->assertJsonPath('data.sort_order', 1);

        $image = ProductImage::query()->findOrFail($response->json('data.id'));

        $this->assertStringStartsWith("products/{$this->product->id}/", $image->path);
        Storage::disk('public')->assertExists($image->path);

        $entry = UploadList::query()->where('uploadable_type', ProductImage::class)->where('uploadable_id', $image->id)->firstOrFail();
        $this->assertSame(UploadKindEnum::ProductImage, $entry->kind);
        $this->assertSame('public', $entry->disk);
        $this->assertSame('image/jpeg', $entry->mime_type);
        $this->assertSame('depan.jpg', $entry->original_name);
    }

    public function test_a_later_upload_is_not_primary_unless_asked(): void
    {
        $this->upload('satu.jpg')->assertCreated();
        $this->upload('dua.jpg')->assertCreated()->assertJsonPath('data.is_primary', false)->assertJsonPath('data.sort_order', 2);

        $this->upload('tiga.jpg', null, true)->assertCreated()->assertJsonPath('data.is_primary', true);

        $this->assertSame(1, ProductImage::query()->where('product_id', $this->product->id)->where('is_primary', true)->count());
    }

    public function test_a_non_image_file_is_rejected(): void
    {
        $this->withHeaders($this->ownerHeaders)->post(
            "/api/business/{$this->business->slug}/products/{$this->product->id}/images",
            ['image' => UploadedFile::fake()->create('katalog.pdf', 100, 'application/pdf')],
            ['Accept' => 'application/json'],
        )->assertUnprocessable()->assertJsonValidationErrors(['image']);

        $this->assertSame(0, ProductImage::query()->count());
        $this->assertSame(0, UploadList::query()->count());
    }

    public function test_an_oversized_image_is_rejected(): void
    {
        $this->withHeaders($this->ownerHeaders)->post(
            "/api/business/{$this->business->slug}/products/{$this->product->id}/images",
            ['image' => UploadedFile::fake()->image('besar.jpg')->size(3000)],
            ['Accept' => 'application/json'],
        )->assertUnprocessable()->assertJsonValidationErrors(['image']);
    }

    public function test_deleting_an_image_removes_the_file_and_its_register_row(): void
    {
        $imageId = $this->upload()->json('data.id');
        $image = ProductImage::query()->findOrFail($imageId);
        Storage::disk('public')->assertExists($image->path);

        $this->withHeaders($this->ownerHeaders)
            ->deleteJson("/api/business/{$this->business->slug}/products/{$this->product->id}/images/{$image->id}")
            ->assertOk()
            ->assertJsonPath('message', __('catalog.product.image_deleted'));

        Storage::disk('public')->assertMissing($image->path);
        $this->assertNull(ProductImage::query()->find($image->id));
        $this->assertSame(0, UploadList::query()->count());
    }

    public function test_an_image_of_another_product_cannot_be_deleted_through_this_product(): void
    {
        $imageId = $this->upload()->json('data.id');

        $other = Product::create([
            'business_id' => $this->business->id,
            'category_id' => $this->product->category_id,
            'name' => 'Produk Lain',
            'slug' => 'produk-lain',
            'price' => 1000,
            'stock' => 1,
            'status' => ProductStatusEnum::Active,
            'has_variant' => false,
        ]);

        $this->withHeaders($this->ownerHeaders)
            ->deleteJson("/api/business/{$this->business->slug}/products/{$other->id}/images/{$imageId}")
            ->assertNotFound();

        $this->assertNotNull(ProductImage::query()->find($imageId));
    }
}
