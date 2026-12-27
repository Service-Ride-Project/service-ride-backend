<?php

namespace App\Services;

use App\Enums\ProductStatusEnum;
use App\Enums\UploadKindEnum;
use App\Models\Businesses;
use App\Models\ProductImage;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Support\LikePattern;
use InvalidArgumentException;

/**
 * Product, option and variant writes; the exclusive owner of those tables.
 *
 * Performs no input validation and carries no message strings. Option and
 * variant collections are replaced wholesale when their key is present in the
 * payload, so a seller always sends the complete desired set.
 */
class ProductService
{
    public function __construct(
        private UploadService $uploads,
    ) {
    }

    /**
     * One page of a business's own products.
     *
     * @param Businesses $business Owning business.
     * @param array<string, mixed> $filters Optional status token, category_id,
     *        has_variant, search; unknown values are ignored.
     * @param int $perPage Rows per page.
     * @return LengthAwarePaginator Product page with category and variants.
     */
    public function pageForBusiness(Businesses $business, array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->queryForBusiness($business, $filters)
            ->with(['category', 'variants'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Public catalogue page: active products of every business.
     *
     * @param array<string, mixed> $filters Same keys as pageForBusiness(); only
     *        active products are ever returned.
     * @param int $perPage Rows per page.
     * @return LengthAwarePaginator Product page with category, business and variants.
     */
    public function pagePublic(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->queryPublic($filters)
            ->with(['category', 'business', 'variants'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Attach a picture to a product and register the file in the upload list.
     *
     * @param Product $product Product receiving the image.
     * @param UploadedFile $file Image already validated as jpg, png or webp.
     * @param bool $primary Make this the primary picture; the first image is primary by default.
     * @param int|null $uploaderId Account uploading the file.
     * @return ProductImage The stored image row with its public path.
     * @throws \Throwable When the file or its register row cannot be written; nothing is kept.
     */
    public function addImage(Product $product, UploadedFile $file, bool $primary, ?int $uploaderId): ProductImage
    {
        return DB::transaction(function () use ($product, $file, $primary, $uploaderId): ProductImage {
            $isFirst = ! $product->images()->exists();

            if ($primary || $isFirst) {
                $product->images()->update(['is_primary' => false]);
            }

            $extension = $file->extension() ?: 'bin';
            $image = $product->images()->create([
                'path' => "products/{$product->id}/".Str::uuid7().'.'.$extension,
                'sort_order' => (int) $product->images()->max('sort_order') + 1,
                'is_primary' => $primary || $isFirst,
            ]);

            $this->uploads->store(
                UploadKindEnum::ProductImage,
                'public',
                $image->path,
                $file->getContent(),
                (string) $file->getMimeType(),
                $file->getClientOriginalName(),
                $uploaderId,
                $image,
            );

            return $image->refresh();
        });
    }

    /**
     * One image of a product.
     *
     * @param Product $product Owning product.
     * @param int $imageId Image id from the path.
     * @return ProductImage|null The image, or null when it belongs to another product.
     */
    public function findImage(Product $product, int $imageId): ?ProductImage
    {
        return $product->images()->whereKey($imageId)->first();
    }

    /**
     * Delete an image: its file leaves the public disk and its upload row is dropped.
     *
     * @param ProductImage $image Image to remove.
     * @return bool True once the row is gone.
     * @throws \Throwable When the database delete fails.
     */
    public function removeImage(ProductImage $image): bool
    {
        return DB::transaction(function () use ($image): bool {
            $entry = $this->uploads->findFor(UploadKindEnum::ProductImage, $image);

            if ($entry !== null) {
                $this->uploads->delete($entry);
            } else {
                Storage::disk('public')->delete($image->path);
            }

            return (bool) $image->delete();
        });
    }

    /**
     * The product of one business, whatever its status.
     *
     * @param int $id Product id.
     * @param Businesses $business Claimed owner.
     * @return Product|null The product with full detail relations, or null
     *         when it belongs to another business.
     */
    public function findOwned(int $id, Businesses $business): ?Product
    {
        return Product::query()
            ->with(['images', 'options.values', 'variants.values', 'category'])
            ->whereKey($id)
            ->where('business_id', $business->id)
            ->first();
    }

    /**
     * A single purchasable product by its public slug.
     *
     * @param string $slug Product slug from the URL.
     * @return Product|null The active product with sellable variants loaded,
     *         or null when absent, inactive, or archived.
     */
    public function findBySlug(string $slug): ?Product
    {
        $product = Product::query()
            ->with(['images', 'options.values', 'category', 'business'])
            ->where('slug', $slug)
            ->where('status', ProductStatusEnum::Active)
            ->first();

        if ($product === null) {
            return null;
        }

        // Buyers only ever see variants that are still for sale.
        $product->setRelation(
            'variants',
            $product->variants()->with('values.option')->where('is_active', true)->orderBy('id')->get(),
        );

        return $product;
    }

    /**
     * Create a product together with its images, options and variants.
     *
     * Sending variants or options switches the product to the variant model,
     * where variant stock is the sellable amount.
     *
     * @param Businesses $business Owning business.
     * @param array<string, mixed> $data Core columns plus optional images[],
     *        options[] and variants[] as described in ProductStoreRequest.
     * @return Product The persisted product with relations loaded.
     * @throws InvalidArgumentException When a variant references an option value
     *         the payload does not define.
     * @throws QueryException When any insert fails (duplicate sku, missing
     *         category); the whole write is rolled back.
     */
    public function create(Businesses $business, array $data): Product
    {
        return DB::transaction(function () use ($business, $data): Product {
            $attributes = $this->coreAttributes($data);
            $attributes['business_id'] = $business->id;
            $attributes['slug'] = $this->uniqueSlug((string) $data['name']);

            // Declaring options or variants is the seller's intent to sell by variant.
            if (! isset($attributes['has_variant']) && (isset($data['options']) || isset($data['variants']))) {
                $attributes['has_variant'] = true;
            }

            $product = Product::create($attributes);
            $this->syncRelations($product, $data);

            return $product->refresh()->load(['images', 'options.values', 'variants.values', 'category']);
        });
    }

    /**
     * Replace the provided parts of a product.
     *
     * @param Product $product The product to change.
     * @param array<string, mixed> $data Any subset of core columns plus
     *        images[], options[] and variants[]; an absent key leaves that part
     *        untouched, an empty array clears it.
     * @return Product The saved product with relations reloaded.
     * @throws InvalidArgumentException On an unresolvable variant option reference.
     * @throws QueryException On a constraint violation; the write is rolled back.
     */
    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $attributes = $this->coreAttributes($data);

            if (isset($data['name']) && $data['name'] !== $product->name) {
                $attributes['slug'] = $this->uniqueSlug($data['name']);
            }

            if ($attributes !== []) {
                $product->fill($attributes)->save();
            }

            if (isset($data['options']) || isset($data['variants'])) {
                $product->update(['has_variant' => true]);
            }

            $this->syncRelations($product, $data);

            return $product->refresh()->load(['images', 'options.values', 'variants.values', 'category']);
        });
    }

    /**
     * Archive a product (soft delete) so order snapshots keep pointing at it.
     *
     * @param Product $product The product to remove from sale.
     * @return bool True when the row was flagged deleted.
     * @throws QueryException When the update fails.
     */
    public function archive(Product $product): bool
    {
        return (bool) $product->delete();
    }

    /**
     * Add one variant to an existing product.
     *
     * @param Product $product Target product; switched to the variant model.
     * @param array<string, mixed> $data sku/price/stock/weight/is_active plus
     *        optional values[] references.
     * @return ProductVariant The persisted variant with its values loaded.
     * @throws InvalidArgumentException On an unresolvable option reference.
     * @throws QueryException When the sku is already taken.
     */
    public function addVariant(Product $product, array $data): ProductVariant
    {
        return DB::transaction(function () use ($product, $data): ProductVariant {
            $product->update(['has_variant' => true]);

            return $this->createVariant($product, $data);
        });
    }

    /**
     * Change one variant's sellable fields.
     *
     * @param ProductVariant $variant The variant to change.
     * @param array<string, mixed> $data Any of sku/label/price/stock/weight/is_active.
     * @return ProductVariant The saved variant.
     * @throws QueryException When the new sku is already taken.
     */
    public function updateVariant(ProductVariant $variant, array $data): ProductVariant
    {
        $variant->fill($data)->save();

        return $variant->refresh()->load('values');
    }

    /**
     * Remove one variant; the parent keeps the others.
     *
     * @param ProductVariant $variant The variant to delete.
     * @return bool True when the row was removed.
     * @throws QueryException When the delete fails.
     */
    public function deleteVariant(ProductVariant $variant): bool
    {
        return (bool) $variant->delete();
    }

    /**
     * The variant of one product.
     *
     * @param Product $product Parent product.
     * @param int $variantId Variant id.
     * @return ProductVariant|null The variant with values loaded, or null when
     *         it belongs to another product.
     */
    public function findVariant(Product $product, int $variantId): ?ProductVariant
    {
        return $product->variants()
            ->with('values')
            ->whereKey($variantId)
            ->first();
    }

    /**
     * Base query for the seller's own products.
     *
     * @param Businesses $business Owning business.
     * @param array<string, mixed> $filters See pageForBusiness().
     * @return Builder<Product>
     */
    private function queryForBusiness(Businesses $business, array $filters): Builder
    {
        $status = $this->statusValue($filters['status'] ?? null);

        return Product::query()
            ->where('business_id', $business->id)
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->when(isset($filters['category_id']), fn (Builder $query) => $query->where('category_id', (int) $filters['category_id']))
            ->when(isset($filters['has_variant']), fn (Builder $query) => $query->where('has_variant', filter_var($filters['has_variant'], FILTER_VALIDATE_BOOLEAN)))
            ->when($this->like($filters['search'] ?? null), fn (Builder $query, $like) => $query->where('name', 'like', $like));
    }

    /**
     * Base query for the public catalogue (active rows only).
     *
     * @param array<string, mixed> $filters See pagePublic().
     * @return Builder<Product>
     */
    private function queryPublic(array $filters): Builder
    {
        return Product::query()
            ->where('status', ProductStatusEnum::Active)
            ->whereNull('deleted_at')
            ->when(isset($filters['category_id']), fn (Builder $query) => $query->where('category_id', (int) $filters['category_id']))
            ->when(isset($filters['business_id']), fn (Builder $query) => $query->where('business_id', (int) $filters['business_id']))
            ->when(isset($filters['has_variant']), fn (Builder $query) => $query->where('has_variant', filter_var($filters['has_variant'], FILTER_VALIDATE_BOOLEAN)))
            ->when($this->like($filters['search'] ?? null), function (Builder $query, string $like): void {
                $query->where(fn (Builder $scope) => $scope->where('name', 'like', $like)->orWhere('sku', 'like', $like));
            });
    }

    /**
     * Escaped LIKE pattern, or null when the term is unusable.
     *
     * @param mixed $search Raw search term.
     * @return string|null LIKE pattern.
     */
    private function like(mixed $search): ?string
    {
        if (! is_string($search) || $search === '') {
            return null;
        }

        return LikePattern::contains($search);
    }

    /**
     * Stored enum value behind a status token, null when unknown.
     *
     * @param mixed $token Consumer status token (draft | active | archived).
     * @return int|null Column value.
     */
    private function statusValue(mixed $token): ?int
    {
        return is_string($token) ? ProductStatusEnum::fromWire($token)?->value : null;
    }

    /**
     * Payload columns that are safe to mass assign.
     *
     * @param array<string, mixed> $data Validated payload.
     * @return array<string, mixed> Subset of core columns actually present.
     */
    private function coreAttributes(array $data): array
    {
        $allowed = [
            'category_id', 'name', 'sku', 'description', 'price', 'compare_at_price',
            'stock', 'weight', 'condition', 'status', 'has_variant',
        ];

        return array_intersect_key($data, array_flip($allowed));
    }

    /**
     * Persist the images, options and variants described by a payload.
     *
     * @param Product $product Target product.
     * @param array<string, mixed> $data Payload possibly holding images[],
     *        options[] and variants[] keys.
     * @return void
     * @throws InvalidArgumentException On an unresolvable variant option reference.
     */
    private function syncRelations(Product $product, array $data): void
    {
        if (array_key_exists('images', $data)) {
            $product->images()->delete();
            foreach (array_values($data['images']) as $position => $path) {
                $product->images()->create([
                    'path' => $path,
                    'sort_order' => $position,
                    'is_primary' => $position === 0,
                ]);
            }
        }

        $valueIndex = $this->syncOptions($product, $data);

        if (array_key_exists('variants', $data)) {
            $product->variants()->each(fn (ProductVariant $variant) => $variant->values()->detach());
            $product->variants()->delete();

            foreach (array_values($data['variants']) as $variant) {
                $this->createVariant($product, $variant, $valueIndex);
            }
        }
    }

    /**
     * Replace the option tree and index its values by "option:value" name.
     *
     * @param Product $product Target product.
     * @param array<string, mixed> $data Payload; options[] is read when present.
     * @return array<string, int> Map of "option:value" to option value id. When
     *         no options were sent it is built from what the product already has.
     */
    private function syncOptions(Product $product, array $data): array
    {
        if (! array_key_exists('options', $data)) {
            $product->load('options.values');

            return $this->optionValueIndex($product);
        }

        $product->options()->each(fn (ProductOption $option) => $option->values()->delete());
        $product->options()->delete();

        foreach (array_values($data['options']) as $position => $option) {
            $created = $product->options()->create([
                'name' => $option['name'],
                'position' => $option['position'] ?? ($position + 1),
            ]);

            foreach (array_values($option['values'] ?? []) as $valuePosition => $valueName) {
                $created->values()->create([
                    'name' => is_array($valueName) ? (string) ($valueName['name'] ?? '') : (string) $valueName,
                    'position' => $valuePosition + 1,
                ]);
            }
        }

        $product->unsetRelation('options')->load('options.values');

        return $this->optionValueIndex($product);
    }

    /**
     * "option:value" to id map for a loaded product.
     *
     * @param Product $product Product with options.values loaded.
     * @return array<string, int>
     */
    private function optionValueIndex(Product $product): array
    {
        $index = [];

        foreach ($product->options as $option) {
            foreach ($option->values as $value) {
                $index[$option->name.':'.$value->name] = $value->id;
            }
        }

        return $index;
    }

    /**
     * Insert one variant and link its option values.
     *
     * @param Product $product Parent product.
     * @param array<string, mixed> $data Variant columns plus optional values[]
     *        of {option, value} name pairs or option value ids.
     * @param array<string, int> $valueIndex Known "option:value" to id map;
     *        rebuilt from the product when empty.
     * @return ProductVariant The persisted variant with values loaded.
     * @throws InvalidArgumentException When a referenced option value name does
     *         not exist on this product.
     */
    private function createVariant(Product $product, array $data, array $valueIndex = []): ProductVariant
    {
        $variant = $product->variants()->create([
            'sku' => $data['sku'],
            'label' => $data['label'] ?? null,
            'price' => $data['price'],
            'stock' => $data['stock'] ?? 0,
            'weight' => $data['weight'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        if ($valueIndex === []) {
            $product->load('options.values');
            $valueIndex = $this->optionValueIndex($product);
        }

        $ids = [];
        foreach ($data['values'] ?? [] as $reference) {
            if (is_int($reference) || (is_string($reference) && ctype_digit($reference))) {
                $ids[] = (int) $reference;

                continue;
            }

            $key = ($reference['option'] ?? '').':'.($reference['value'] ?? '');
            if (! isset($valueIndex[$key])) {
                throw new InvalidArgumentException("Unknown option value reference [{$key}].");
            }

            $ids[] = $valueIndex[$key];
        }

        if ($ids !== []) {
            $variant->values()->sync($ids);
        }

        if ($variant->label === null) {
            $variant->update(['label' => $this->buildLabel($ids)]);
        }

        return $variant->load('values');
    }

    /**
     * Display label from option value ids in payload order, e.g. "Merah / L".
     *
     * @param array<int, int> $ids Option value ids.
     * @return string Slash-joined names, empty when no ids were given.
     */
    private function buildLabel(array $ids): string
    {
        if ($ids === []) {
            return '';
        }

        $names = ProductOptionValue::query()
            ->whereIn('id', $ids)
            ->pluck('name', 'id');

        return implode(' / ', array_map(fn (int $id): string => (string) $names[$id] ?? '', $ids));
    }

    /**
     * Slug for a product name, suffixed until globally unique.
     *
     * @param string $name Raw product name.
     * @return string URL-safe unused slug.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;

        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(6));
        }

        return $slug;
    }
}
