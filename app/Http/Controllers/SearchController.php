<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\SearchRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ShopResource;
use App\Services\SearchService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Public search over products, categories and shops. Anonymous callers may
 * search; results carry only what the public catalogue already shows.
 */
class SearchController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private SearchService $results,
    ) {
    }

    /**
     * Search products, categories and shops by name.
     *
     * @param SearchRequest $request Validated term (q) and optional per-type limit.
     * @return JsonResponse 200 with the matches grouped by type.
     */
    #[OpenApiResponse(200, 'Matches grouped by type; each list is empty when nothing matches.', type: 'array{message: string, data: array{products: ProductResource[], categories: CategoryResource[], shops: ShopResource[]}}')]
    #[OpenApiResponse(422, 'The search term is missing or too short or long, or the limit is out of range.', type: 'array{message: string, errors: array<string, string[]>}')]
    public function search(SearchRequest $request): JsonResponse
    {
        $matches = $this->results->search(
            $request->string('q')->toString(),
            (int) $request->validated('limit', SearchRequest::DEFAULT_LIMIT),
        );

        return $this->itemResponse($request, 'marketplace.search.results', [
            'products' => ProductResource::collection($matches['products'])->resolve($request),
            'categories' => CategoryResource::collection($matches['categories'])->resolve($request),
            'shops' => ShopResource::collection($matches['shops'])->resolve($request),
        ]);
    }
}
