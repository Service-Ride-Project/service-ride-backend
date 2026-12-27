<?php

namespace App\Http\Controllers;

use App\Enums\ProductConditionEnum;
use App\Enums\ProductStatusEnum;
use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\CategoryService;
use App\Services\ProductService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;
use Throwable;

/**
 * Product management for one business, addressed by its slug.
 *
 * Guarded by business.staff (owner or warehouse staff; Service Ride staff pass)
 * and, on create, account.business so listings always belong to a business.
 */
class ProductController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private ProductService $products,
        private CategoryService $categories,
    ) {
    }

    /**
     * List this business's products whatever their status.
     *
     * @param Request $request Authenticated; optional status, category_id,
     *        has_variant, search, per_page query parameters.
     * @return JsonResponse 200 with message, one product page and meta.
     */
    #[OpenApiResponse(200, 'One page of this business\'s products, newest first.', type: 'array{message: string, data: ProductResource[], meta: array{current_page: int, per_page: int, total: int, last_page: int}}')]
    #[OpenApiResponse(403, 'The caller is not owner or warehouse staff of that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business exists with that slug.', type: 'array{message: string}')]
    public function index(Request $request): JsonResponse
    {
        $page = $this->products->pageForBusiness(
            $this->business($request),
            array_filter([
                'status' => is_string($request->query('status')) ? $request->query('status') : null,
                'category_id' => $this->intOrNull($request->query('category_id')),
                'has_variant' => $this->boolOrNull($request->query('has_variant')),
                'search' => is_string($request->query('search')) ? $request->query('search') : null,
            ], fn (mixed $value): bool => $value !== null),
            $this->perPage($request),
        );

        return $this->pageResponse($request, 'catalog.product.retrieved', $page, ProductResource::class);
    }

    /**
     * Create a product with its optional images, options and variants.
     *
     * @param ProductStoreRequest $request Validated product payload.
     * @return JsonResponse 201 with the product and its loaded relations; 422 on
     *         validation, a category this business cannot use, a variant pointing
     *         at an option it never declared, or a taken SKU; 403/404 from guards.
     */
    #[OpenApiResponse(201, 'Product created, including any options and variants sent with it.', type: 'array{message: string, data: ProductResource}')]
    #[OpenApiResponse(422, 'Validation failed, the category is not available, a variant references an unknown option, or that SKU is already used.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The action needs a business account, or the caller lacks the staff role.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business exists with that slug.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; nothing was saved (the whole product write rolls back). Safe to retry.', type: 'array{message: string}')]
    public function store(ProductStoreRequest $request): JsonResponse
    {
        $business = $this->business($request);
        $data = $request->validated();

        if ($this->categories->findVisible((int) $data['category_id'], $business) === null) {
            return $this->errorResponse('catalog.product.unknown_category');
        }

        $payload = $this->withEnumTokens($data);

        try {
            $product = $this->products->create($business, $payload);
        } catch (InvalidArgumentException $e) {
            report($e);

            return $this->errorResponse('catalog.product.unknown_option');
        } catch (QueryException $e) {
            report($e);

            return $this->writeFailed($e);
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        return $this->itemResponse($request, 'catalog.product.created', ProductResource::make($product), Response::HTTP_CREATED);
    }

    /**
     * Show one of this business's products with full detail.
     *
     * @param Request $request Authenticated, business resolved by the guard.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param Product $product Route-bound product id.
     * @return JsonResponse 200 with images, options and variants; 404 when the
     *         product belongs to another business or does not exist.
     */
    #[OpenApiResponse(200, 'The product with its images, options and variants.', type: 'array{message: string, data: ProductResource}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role for that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such product exists for this business, or the slug is unknown.', type: 'array{message: string}')]
    public function show(Request $request, string $slug, int $product): JsonResponse
    {
        $found = $this->products->findOwned($product, $this->business($request));

        if ($found === null) {
            return $this->errorResponse('catalog.product.not_found', Response::HTTP_NOT_FOUND);
        }

        return $this->itemResponse($request, 'catalog.product.retrieved', ProductResource::make($found));
    }

    /**
     * Change a product, optionally replacing its option and variant sets.
     *
     * @param ProductUpdateRequest $request Any subset of the product payload.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param Product $product Route-bound product id.
     * @return JsonResponse 200 with the reloaded product; 422 on validation, an
     *         unavailable category, an unknown variant option reference, or a
     *         taken SKU; 404 unknown product.
     */
    #[OpenApiResponse(200, 'Product updated; options and variants are replaced when the payload sends them.', type: 'array{message: string, data: ProductResource}')]
    #[OpenApiResponse(422, 'Validation failed, the category is not available, a variant references an unknown option, or that SKU is already used.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role, or the product belongs to another business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such product exists for this business, or the slug is unknown.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; the product is unchanged (the whole write rolls back). Safe to retry.', type: 'array{message: string}')]
    public function update(ProductUpdateRequest $request, string $slug, int $product): JsonResponse
    {
        $business = $this->business($request);
        $found = $this->products->findOwned($product, $business);

        if ($found === null) {
            return $this->errorResponse('catalog.product.not_found', Response::HTTP_NOT_FOUND);
        }

        $data = $request->validated();

        if (isset($data['category_id']) && $this->categories->findVisible((int) $data['category_id'], $business) === null) {
            return $this->errorResponse('catalog.product.unknown_category');
        }

        try {
            $updated = $this->products->update($found, $this->withEnumTokens($data));
        } catch (InvalidArgumentException $e) {
            report($e);

            return $this->errorResponse('catalog.product.unknown_option');
        } catch (QueryException $e) {
            report($e);

            return $this->writeFailed($e);
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        return $this->itemResponse($request, 'catalog.product.updated', ProductResource::make($updated));
    }

    /**
     * Archive a product (soft delete).
     *
     * @param Request $request Authenticated, business resolved by the guard.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param Product $product Route-bound product id.
     * @return JsonResponse 200 with a confirmation; 404 unknown product.
     */
    #[OpenApiResponse(200, 'Product archived: no longer listed or buyable, but still referenced by past orders.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role, or the product belongs to another business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such product exists for this business, or the slug is unknown.', type: 'array{message: string}')]
    public function destroy(Request $request, string $slug, int $product): JsonResponse
    {
        $found = $this->products->findOwned($product, $this->business($request));

        if ($found === null) {
            return $this->errorResponse('catalog.product.not_found', Response::HTTP_NOT_FOUND);
        }

        $this->products->archive($found);

        return $this->itemResponse($request, 'catalog.product.deleted');
    }

    /**
     * Swap the condition and status tokens for their enum cases.
     *
     * @param array<string, mixed> $data Validated payload.
     * @return array<string, mixed> Payload ready for mass assignment.
     */
    private function withEnumTokens(array $data): array
    {
        if (isset($data['condition'])) {
            $data['condition'] = ProductConditionEnum::fromWire($data['condition']);
        }

        if (isset($data['status'])) {
            $data['status'] = ProductStatusEnum::fromWire($data['status']);
        }

        return $data;
    }

    /**
     * Map a constraint violation to the message naming what clashed.
     *
     * @param QueryException $e Failed write.
     * @return JsonResponse 422 when a SKU or slug collided, 500 otherwise.
     */
    private function writeFailed(QueryException $e): JsonResponse
    {
        $message = strtolower($e->getMessage());

        if (str_contains($message, 'unique') || str_contains($message, 'duplicate')) {
            return $this->errorResponse('catalog.product.sku_taken');
        }

        return $this->failedResponse();
    }
}
