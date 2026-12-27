<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public-safe account summary embedded in auth responses.
 *
 * @property User $resource
 */
class UserResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, name: string, email: string, role: string}
     *         Identity fields plus the account kind (user | business |
     *         super_admin) so the client can adapt its surface; password and
     *         tokens are never exposed.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'email' => $this->resource->email,
            'role' => $this->resource->role->wire(),
        ];
    }
}
