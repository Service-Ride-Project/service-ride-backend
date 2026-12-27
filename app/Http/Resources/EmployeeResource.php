<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One member of a business: the person and the business role they hold.
 *
 * @property User $resource
 */
class EmployeeResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{user_id: int, name: string, email: string, role: string}
     *         Member identity and business role wire token (business.owner |
     *         business.operations | business.mechanic | business.driver |
     *         business.warehouse). Password and tokens are never exposed.
     */
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->resource->id,
            'name' => $this->resource->name,
            'email' => $this->resource->email,
            'role' => $this->resource->role->wire(),
        ];
    }
}
