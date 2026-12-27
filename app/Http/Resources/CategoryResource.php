<?php

namespace App\Http\Resources;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product category, either owned by one business or platform-wide.
 *
 * @property Category $resource
 */
class CategoryResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, business_id: int|null, name: string, slug: string,
     *         description: string|null, parent_id: int|null}
     *         business_id is null for platform categories, which every business
     *         may file its products under.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'business_id' => $this->resource->business_id === null ? null : (int) $this->resource->business_id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            'description' => $this->resource->description,
            'parent_id' => $this->resource->parent_id === null ? null : (int) $this->resource->parent_id,
        ];
    }
}
