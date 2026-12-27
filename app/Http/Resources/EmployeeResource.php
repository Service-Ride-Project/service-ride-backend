<?php

namespace App\Http\Resources;

use App\Models\EmployeeBusiness;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One member of a business: the person and the role they hold there.
 *
 * @property EmployeeBusiness $resource
 */
class EmployeeResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{user_id: int, name: string, email: string, role: string}
     *         Member identity and role wire token (owner | operations | mechanic |
     *         driver | warehouse). Password and tokens are never exposed.
     */
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->resource->user->id,
            'name' => $this->resource->user->name,
            'email' => $this->resource->user->email,
            'role' => $this->resource->role->wire(),
        ];
    }
}
