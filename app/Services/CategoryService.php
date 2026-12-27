<?php

namespace App\Services;

use App\Models\Businesses;
use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

/**
 * Category queries and writes; the exclusive owner of the categories table.
 *
 * Performs no input validation and carries no message strings: callers
 * validate, then translate a false/null result into their own response.
 */
class CategoryService
{
    /**
     * One page of categories a business may see (its own plus platform-wide).
     *
     * @param Businesses $business The requesting business.
     * @param int|null $parentId Filter to children of this category, or null for all.
     * @param string|null $search Case-insensitive name/slug fragment.
     * @param int $perPage Rows per page.
     * @return LengthAwarePaginator Paginated categories oldest parent first.
     */
    public function pageForBusiness(Businesses $business, ?int $parentId, ?string $search, int $perPage): LengthAwarePaginator
    {
        return Category::query()
            ->where(fn ($scope) => $scope->whereNull('business_id')->orWhere('business_id', $business->id))
            ->when($parentId !== null, fn ($query) => $query->where('parent_id', $parentId))
            ->when($search !== null && $search !== '', function ($query) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $query->where(fn ($scope) => $scope->where('name', 'like', $like)->orWhere('slug', 'like', $like));
            })
            ->orderBy('id')
            ->paginate($perPage);
    }

    /**
     * One page of publicly listed categories.
     *
     * @param int|null $businessId When given, that business's own categories are
     *        included alongside the platform-wide ones.
     * @param int|null $parentId Filter to children of this category, or null for all.
     * @param string|null $search Case-insensitive name/slug fragment.
     * @param int $perPage Rows per page.
     * @return LengthAwarePaginator Category page ordered by id.
     */
    public function pagePublic(?int $businessId, ?int $parentId, ?string $search, int $perPage): LengthAwarePaginator
    {
        return Category::query()
            ->where(fn ($scope) => $scope->whereNull('business_id')->when($businessId !== null, fn ($inner) => $inner->orWhere('business_id', $businessId)))
            ->when($parentId !== null, fn ($query) => $query->where('parent_id', $parentId))
            ->when($search !== null && $search !== '', function ($query) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $query->where(fn ($scope) => $scope->where('name', 'like', $like)->orWhere('slug', 'like', $like));
            })
            ->orderBy('id')
            ->paginate($perPage);
    }

    /**
     * A category the business may act on: its own or a platform-wide one.
     *
     * @param int $id Category id.
     * @param Businesses $business Requesting business (super admin callers pass
     *        the business resolved from the route).
     * @return Category|null The category, or null when it does not exist or
     *         belongs to another business.
     */
    public function findVisible(int $id, Businesses $business): ?Category
    {
        return Category::query()
            ->whereKey($id)
            ->where(fn ($scope) => $scope->whereNull('business_id')->orWhere('business_id', $business->id))
            ->first();
    }

    /**
     * Categories a product of this business may be filed under.
     *
     * @param Businesses $business The owning business.
     * @return array<int, int> Primary keys of the visible categories.
     */
    public function visibleIds(Businesses $business): array
    {
        return Category::query()
            ->where(fn ($scope) => $scope->whereNull('business_id')->orWhere('business_id', $business->id))
            ->pluck('id')
            ->all();
    }

    /**
     * Create a category owned by a business, or platform-wide when unowned.
     *
     * @param string $name Display name; also seeds the unique slug.
     * @param int|null $businessId Owning business, or null for a platform category.
     * @param string|null $description Optional long description.
     * @param int|null $parentId Optional parent category.
     * @return Category The persisted category.
     * @throws QueryException When the insert fails, e.g. a slug race or a
     *         parent_id pointing at a missing category.
     */
    public function create(string $name, ?int $businessId, ?string $description, ?int $parentId): Category
    {
        return Category::create([
            'business_id' => $businessId,
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
            'description' => $description,
            'parent_id' => $parentId,
        ]);
    }

    /**
     * Apply validated changes to a category.
     *
     * @param Category $category The category to change.
     * @param array{name?: string, description?: string|null, parent_id?: int|null} $data
     *        Only the provided keys are written; a name change regenerates the slug.
     * @return Category The saved category.
     * @throws QueryException When the update violates a constraint.
     */
    public function update(Category $category, array $data): Category
    {
        if (isset($data['name']) && $data['name'] !== $category->name) {
            $category->slug = $this->uniqueSlug($data['name']);
        }

        $category->fill($data)->save();

        return $category;
    }

    /**
     * Delete a category only when nothing depends on it.
     *
     * @param Category $category The category to remove.
     * @return bool True when deleted; false when it still has products or
     *         child categories (nothing is deleted in that case).
     */
    public function deleteIfUnused(Category $category): bool
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return false;
        }

        return (bool) $category->delete();
    }

    /**
     * Slug for a category name, suffixed until unique across all categories.
     *
     * @param string $name Raw display name.
     * @return string URL-safe slug that no category uses yet.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;

        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(6));
        }

        return $slug;
    }
}
