<?php

namespace App\Services;

use App\Models\Businesses;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Buyer-facing search across the public catalogue: products, platform
 * categories and shops in one call.
 *
 * Owns no table. Each result type is delegated to the service that owns its
 * table, so the visibility rules (active products, platform-wide categories)
 * stay in one place.
 */
class SearchService
{
    public function __construct(
        private ProductService $products,
        private CategoryService $categories,
        private BusinessService $businesses,
    ) {
    }

    /**
     * Search every public result type for one term.
     *
     * @param string $term Trimmed search text, already validated as non-empty.
     * @param int $limit Maximum rows per result type, at least 1.
     * @return array{products: Collection<int, Product>, categories: Collection<int, Category>, shops: Collection<int, Businesses>}
     *         Matches per type; each list is empty when nothing matches.
     */
    public function search(string $term, int $limit): array
    {
        return [
            'products' => $this->products->pagePublic(['search' => $term], $limit)->getCollection(),
            'categories' => $this->categories->pagePublic(null, null, $term, $limit)->getCollection(),
            'shops' => $this->businesses->searchPublic($term, $limit),
        ];
    }
}
