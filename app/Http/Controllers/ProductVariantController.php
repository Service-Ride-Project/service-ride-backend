<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\ProductVariantStoreRequest;
use App\Http\Requests\ProductVariantUpdateRequest;
use App\Http\Resources\ProductVariantResource;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

/**
 * Single-variant edits so stock and price can change without resending the
 * whole product. Nested under the product, guarded like the product routes.
 */
class ProductVariantController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private ProductService $products,
    ) {
    }

    /**
     * Add one variant to a product.
     *
     * @param ProductVariantStoreRequest $request Validated variant columns.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param Product $product Route-bound product id.
     * @return JsonResponse 201 with the variant; 422 on validation, an option
     *         reference the product lacks, or a taken SKU; 404 unknown product.
     */
    #[OpenApiResponse(201, 'Variant added; the product now sells through its variants.', type: 'array{message: string, data: ProductVariantResource}')]
    #[OpenApiResponse(422, 'Validation failed, the referenced option value does not exist on this product, or that SKU is already used.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role for that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such product exists for this business, or the slug is unknown.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; the variant was not added. Safe to retry.', type: 'array{message: string}')]
    public function store(ProductVariantStoreRequest $request, string $slug, int $product): JsonResponse
    {
        $found = $this->products->findOwned($product, $this->business($request));

        if ($found === null) {
            return $this->errorResponse('catalog.product.not_found', Response::HTTP_NOT_FOUND);
        }

        try {
            $variant = $this->products->addVariant($found, $request->validated());
        } catch (InvalidArgumentException $e) {
            report($e);

            return $this->errorResponse('catalog.product.unknown_option');
        } catch (QueryException $e) {
            report($e);

            return $this->errorResponse('catalog.product.sku_taken');
        }

        return $this->itemResponse($request, 'catalog.variant.created', ProductVariantResource::make($variant), Response::HTTP_CREATED);
    }

    /**
     * Change one variant's price, stock, weight or availability.
     *
     * @param ProductVariantUpdateRequest $request Any subset of the variant fields.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param Product $product Route-bound product id.
     * @param ProductVariant $variant Route-bound variant id.
     * @return JsonResponse 200 with the variant; 422 on validation or a taken
     *         SKU; 404 unknown product or variant.
     */
    #[OpenApiResponse(200, 'Variant updated.', type: 'array{message: string, data: ProductVariantResource}')]
    #[OpenApiResponse(422, 'Validation failed, or that SKU is already used.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role for that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such product or variant exists for this business.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; the variant is unchanged. Safe to retry.', type: 'array{message: string}')]
    public function update(ProductVariantUpdateRequest $request, string $slug, int $product, int $variant): JsonResponse
    {
        $owned = $this->products->findOwned($product, $this->business($request));

        if ($owned === null) {
            return $this->errorResponse('catalog.product.not_found', Response::HTTP_NOT_FOUND);
        }

        $found = $this->products->findVariant($owned, $variant);

        if ($found === null) {
            return $this->errorResponse('catalog.variant.not_found', Response::HTTP_NOT_FOUND);
        }

        try {
            $saved = $this->products->updateVariant($found, $request->validated());
        } catch (QueryException $e) {
            report($e);

            return $this->errorResponse('catalog.product.sku_taken');
        }

        return $this->itemResponse($request, 'catalog.variant.updated', ProductVariantResource::make($saved));
    }

    /**
     * Remove one variant from a product.
     *
     * @param Request $request Authenticated, business resolved by the guard.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param Product $product Route-bound product id.
     * @param ProductVariant $variant Route-bound variant id.
     * @return JsonResponse 200 with a confirmation; 404 unknown product or variant.
     */
    #[OpenApiResponse(200, 'Variant removed; the product keeps its other variants.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role for that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such product or variant exists for this business.', type: 'array{message: string}')]
    public function destroy(Request $request, string $slug, int $product, int $variant): JsonResponse
    {
        $owned = $this->products->findOwned($product, $this->business($request));
        $found = $owned === null ? null : $this->products->findVariant($owned, $variant);

        if ($found === null) {
            return $this->errorResponse('catalog.variant.not_found', Response::HTTP_NOT_FOUND);
        }

        $this->products->deleteVariant($found);

        return $this->itemResponse($request, 'catalog.variant.deleted');
    }
}
