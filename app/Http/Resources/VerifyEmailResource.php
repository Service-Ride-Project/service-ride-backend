<?php

namespace App\Http\Resources;

use App\Enums\EmployeeBusinessEnum;
use App\Models\Businesses;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Response payload of a successful email verification by one-time code.
 *
 * @property array{profile: string, access?: array{business: Businesses, role: EmployeeBusinessEnum}|null} $resource
 */
class VerifyEmailResource extends JsonResource
{
    /**
     * @param Request $request The incoming request.
     * @return array{profile: string, business: array<string, mixed>|null}
     *         profile picks the success page (individual, business_owner,
     *         business_employee); business carries the block described by
     *         BusinessSummaryResource, or null for individual accounts.
     */
    public function toArray(Request $request): array
    {
        return [
            'profile' => $this->resource['profile'],
            'business' => isset($this->resource['access'])
                ? BusinessSummaryResource::make($this->resource['access'])->toArray($request)
                : null,
        ];
    }
}
