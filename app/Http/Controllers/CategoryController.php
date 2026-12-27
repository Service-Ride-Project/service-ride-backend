<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\CategoryStoreRequest;
use App\Http\Requests\CategoryUpdateRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\CategoryService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Category management for one business, addressed by its slug.
 *
 * Routes carry the business.staff guard (owner or warehouse staff; Service Ride
 * staff accounts pass on any business) plus account.business on the create
 * route, so a category always belongs to a real business account.
 */
class CategoryController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private CategoryService $categories,
    ) {
    }

    /**
     * List the categories this business can file products under.
     *
     * @param Request $request Authenticated; optional parent_id, search, per_page.
     * @return JsonResponse 200 with message, one page of categories (its own
     *         plus platform-wide) and pagination meta.
     */
    #[OpenApiResponse(200, 'One page of categories visible to this business; business_id null marks a platform-wide category.', type: 'array{message: string, data: CategoryResource[], meta: array{current_page: int, per_page: int, total: int, last_page: int}}')]
    #[OpenApiResponse(403, 'The caller is not owner or warehouse staff of that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business exists with that slug.', type: 'array{message: string}')]
    public function index(Request $request): JsonResponse
    {
        $page = $this->categories->pageForBusiness(
            $this->business($request),
            $this->intOrNull($request->query('parent_id')),
            is_string($request->query('search')) ? $request->query('search') : null,
            $this->perPage($request),
        );

        return $this->pageResponse($request, 'catalog.category.retrieved', $page, CategoryResource::class);
    }

    /**
     * Create a category owned by this business.
     *
     * @param CategoryStoreRequest $request Validated name, description, parent.
     * @return JsonResponse 201 with the created category; 422 on validation, a
     *         parent this business cannot see, or a name the business already
     *         uses; 403/404 from the route guards.
     */
    #[OpenApiResponse(201, 'Category created for this business.', type: 'array{message: string, data: CategoryResource}')]
    #[OpenApiResponse(422, 'Validation failed, the parent category is not visible to this business, or the name is already used here.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The action needs a business account, or the caller lacks the staff role.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business exists with that slug.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; nothing was saved. Safe to retry.', type: 'array{message: string}')]
    public function store(CategoryStoreRequest $request): JsonResponse
    {
        $business = $this->business($request);
        $data = $request->validated();
        $parentId = $this->intOrNull($data['parent_id'] ?? null);

        if (($data['parent_id'] ?? null) !== null && $this->categories->findVisible($parentId, $business) === null) {
            return $this->errorResponse('catalog.category.unknown_parent');
        }

        if ($this->nameTaken($business->id, $data['name'], null)) {
            return $this->errorResponse('catalog.category.name_taken');
        }

        try {
            $category = $this->categories->create($data['name'], $business->id, $data['description'] ?? null, $parentId);
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        return $this->itemResponse($request, 'catalog.category.created', CategoryResource::make($category), Response::HTTP_CREATED);
    }

    /**
     * Show one category visible to this business.
     *
     * @param Request $request Authenticated, business resolved by the guard.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param int $category Category id from the path.
     * @return JsonResponse 200 with the category, or 404 when it does not exist
     *         or belongs to another business.
     */
    #[OpenApiResponse(200, 'The requested category.', type: 'array{message: string, data: CategoryResource}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role for that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such category is visible to this business, or the slug is unknown.', type: 'array{message: string}')]
    public function show(Request $request, string $slug, int $category): JsonResponse
    {
        $found = $this->categories->findVisible($category, $this->business($request));

        if ($found === null) {
            return $this->errorResponse('catalog.category.not_found', Response::HTTP_NOT_FOUND);
        }

        return $this->itemResponse($request, 'catalog.category.retrieved', CategoryResource::make($found));
    }

    /**
     * Change a category owned by this business.
     *
     * @param CategoryUpdateRequest $request Any subset of the writable fields.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param int $category Category id from the path.
     * @return JsonResponse 200 with the updated category; 422 on validation, an
     *         invisible parent, a name already used here, or a parent inside the
     *         category's own subtree; 404 unknown category.
     */
    #[OpenApiResponse(200, 'Category updated.', type: 'array{message: string, data: CategoryResource}')]
    #[OpenApiResponse(422, 'Validation failed, the parent is not visible or would create a loop, or the name is taken.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role, or the category belongs to another business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such category is visible to this business, or the slug is unknown.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; the category is unchanged. Safe to retry.', type: 'array{message: string}')]
    public function update(CategoryUpdateRequest $request, string $slug, int $category): JsonResponse
    {
        $business = $this->business($request);
        $found = $this->categories->findVisible($category, $business);

        if ($found === null || $found->business_id !== $business->id) {
            return $this->errorResponse('catalog.category.not_found', Response::HTTP_NOT_FOUND);
        }

        $data = $request->validated();

        if (array_key_exists('parent_id', $data)) {
            $parentId = $this->intOrNull($data['parent_id']);

            if ($parentId === $found->id || $this->isDescendant($found->id, $parentId)) {
                return $this->errorResponse('catalog.category.unknown_parent');
            }

            if ($parentId !== null && $this->categories->findVisible($parentId, $business) === null) {
                return $this->errorResponse('catalog.category.unknown_parent');
            }
        }

        if (isset($data['name']) && $this->nameTaken($business->id, $data['name'], $found->id)) {
            return $this->errorResponse('catalog.category.name_taken');
        }

        try {
            $updated = $this->categories->update($found, $data);
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        return $this->itemResponse($request, 'catalog.category.updated', CategoryResource::make($updated));
    }

    /**
     * Delete a category that nothing uses any more.
     *
     * @param Request $request Authenticated, business resolved by the guard.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param int $category Category id from the path.
     * @return JsonResponse 200 with a confirmation; 422 while products or child
     *         categories still point at it; 404 unknown category.
     */
    #[OpenApiResponse(200, 'Category deleted.', type: 'array{message: string}')]
    #[OpenApiResponse(422, 'The category still has products or sub-categories; nothing was deleted.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role, or the category belongs to another business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such category is visible to this business, or the slug is unknown.', type: 'array{message: string}')]
    public function destroy(Request $request, string $slug, int $category): JsonResponse
    {
        $business = $this->business($request);
        $found = $this->categories->findVisible($category, $business);

        if ($found === null || $found->business_id !== $business->id) {
            return $this->errorResponse('catalog.category.not_found', Response::HTTP_NOT_FOUND);
        }

        if (! $this->categories->deleteIfUnused($found)) {
            return $this->errorResponse('catalog.category.in_use');
        }

        return $this->itemResponse($request, 'catalog.category.deleted');
    }

    /**
     * Whether another category of this business already carries the name.
     *
     * @param int $businessId Owning business.
     * @param string $name Proposed name.
     * @param int|null $ignore Category id being updated.
     * @return bool True when the name is taken.
     */
    private function nameTaken(int $businessId, string $name, ?int $ignore): bool
    {
        return Category::query()
            ->where('business_id', $businessId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore))
            ->exists();
    }

    /**
     * Whether the proposed parent sits inside the category's own subtree.
     *
     * @param int $categoryId The category being moved.
     * @param int|null $parentId Proposed parent.
     * @return bool True when moving would create a cycle.
     */
    private function isDescendant(int $categoryId, ?int $parentId): bool
    {
        $cursor = $parentId;

        while ($cursor !== null) {
            if ($cursor === $categoryId) {
                return true;
            }

            $cursor = Category::query()->whereKey($cursor)->value('parent_id');
            $cursor = $cursor === null ? null : (int) $cursor;
        }

        return false;
    }
}
