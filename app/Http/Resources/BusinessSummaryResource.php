<?php

namespace App\Http\Resources;

use App\Enums\EmployeeBusinessEnum;
use App\Models\Businesses;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The business block shared by login and email-verification responses.
 *
 * @property array{business: Businesses, role: EmployeeBusinessEnum} $resource
 */
class BusinessSummaryResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{business_id: int, name: string, slug: string, role: string}
     *         The business the session/profile points at plus the member role
     *         token (e.g. owner, warehouse, mechanic).
     */
    public function toArray(Request $request): array
    {
        $business = $this->resource['business'];

        return [
            'business_id' => (int) $business->id,
            'name' => $business->name,
            'slug' => $business->slug,
            'role' => $this->resource['role']->wire(),
        ];
    }
}
