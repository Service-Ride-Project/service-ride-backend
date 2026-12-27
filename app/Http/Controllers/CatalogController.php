<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\CourierResource;
use App\Http\Resources\DiscountResource;
use App\Http\Resources\ProductResource;
use App\Models\Businesses;
use App\Services\CategoryService;
use App\Services\CourierService;
use App\Services\DiscountService;
use App\Services\ProductService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Public marketplace browse: what a visitor may see before signing in.
 *
 * These routes carry no credential requirement on purpose, so a catalog can be
 * browsed anonymously; only active, non-archived rows appear here.
 */
class CatalogController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private CategoryService $categories,
        private ProductService $products,
        private CourierService $couriers,
        private DiscountService $discounts,
    ) {
    }

    /**
     * List categories shown in the shop.
     *
     * @param Request $request Optional business_id, parent_id, search, per_page.
     * @return JsonResponse 200 with a page of platform categories, plus the
     *         chosen business's own categories when business_id is sent.
     */
    #[OpenApiResponse(200, 'A page of browsable categories; business_id null marks a platform-wide category.', type: 'array{message: string, data: CategoryResource[], meta: array{current_page: int, per_page: int, total: int, last_page: int}}')]
    public function categories(Request $request): JsonResponse
    {
        $page = $this->categories->pagePublic(
            $this->intOrNull($request->query('business_id')),
            $this->intOrNull($request->query('parent_id')),
            is_string($request->query('search')) ? $request->query('search') : null,
            $this->perPage($request),
        );

        return $this->pageResponse($request, 'marketplace.browse.categories', $page, CategoryResource::class);
    }

    /**
     * Search the active catalogue.
     *
     * @param Request $request Optional category_id, business_id, has_variant,
     *        search, per_page query parameters.
     * @return JsonResponse 200 with a page of products that are currently on sale.
     */
    #[OpenApiResponse(200, 'A page of active products, newest first.', type: 'array{message: string, data: ProductResource[], meta: array{current_page: int, per_page: int, total: int, last_page: int}}')]
    public function products(Request $request): JsonResponse
    {
        $page = $this->products->pagePublic(
            array_filter([
                'category_id' => $this->intOrNull($request->query('category_id')),
                'business_id' => $this->intOrNull($request->query('business_id')),
                'has_variant' => $this->boolOrNull($request->query('has_variant')),
                'search' => is_string($request->query('search')) ? $request->query('search') : null,
            ], fn (mixed $value): bool => $value !== null),
            $this->perPage($request),
        );

        return $this->pageResponse($request, 'marketplace.browse.products', $page, ProductResource::class);
    }

    /**
     * Show one product with its buyable variants and the shop's live offers.
     *
     * @param Request $request Incoming request.
     * @param string $slug Product slug from the path.
     * @return JsonResponse 200 with the product plus discounts the buyer can use
     *         at that shop right now; 404 when no active product carries the slug.
     */
    #[OpenApiResponse(200, 'Product detail: images, options, active variants, and the offers the shop currently gives.', type: 'array{message: string, data: array{product: ProductResource, discounts: DiscountResource[]}}')]
    #[OpenApiResponse(404, 'No active product has that slug.', type: 'array{message: string}')]
    public function product(Request $request, string $slug): JsonResponse
    {
        $product = $this->products->findBySlug($slug);

        if ($product === null) {
            return $this->errorResponse('marketplace.browse.not_found', Response::HTTP_NOT_FOUND);
        }

        $offers = $product->business instanceof Businesses
            ? $this->discounts->redeemableFor($product->business, (float) $product->price)
            : [];

        return $this->itemResponse($request, 'marketplace.browse.product', [
            'product' => ProductResource::make($product)->resolve($request),
            'discounts' => DiscountResource::collection($offers)->resolve($request),
        ]);
    }

    /**
     * List the shipping channels a buyer can choose per shop.
     *
     * @param Request $request Incoming request.
     * @return JsonResponse 200 with every active courier and its rates.
     */
    #[OpenApiResponse(200, 'Active couriers with their per-kilogram and per-kilometre rates.', type: 'array{message: string, data: CourierResource[]}')]
    public function couriers(Request $request): JsonResponse
    {
        return $this->itemResponse($request, 'marketplace.browse.couriers', CourierResource::collection($this->couriers->active())->resolve($request));
    }
}
