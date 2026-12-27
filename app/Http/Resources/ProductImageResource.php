<?php

namespace App\Http\Resources;

use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One product image reference.
 *
 * @property ProductImage $resource
 */
class ProductImageResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, path: string, url: string|null, sort_order: int, is_primary: bool}
     *         Stored path plus its absolute URL when the disk can publish it.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'path' => $this->resource->path,
            'url' => $this->resource->path ? \Illuminate\Support\Facades\Storage::url($this->resource->path) : null,
            'sort_order' => (int) $this->resource->sort_order,
            'is_primary' => (bool) $this->resource->is_primary,
        ];
    }
}
