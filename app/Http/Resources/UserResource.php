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
     * @return array{id: int, name: string, email: string, role: string, birthday: string|null, gender: string|null, is_email_verified: bool, profile_url: string|null}
     *         Identity and profile fields plus the account kind (user | business |
     *         super_admin) so the client can adapt its surface. birthday is
     *         YYYY-MM-DD or null, gender is male | female or null. Password and
     *         tokens are never exposed.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'email' => $this->resource->email,
            'role' => $this->resource->role->wire(),
            'birthday' => $this->resource->birthday?->format('Y-m-d'),
            'gender' => $this->resource->gender?->wire(),
            'is_email_verified' => $this->resource->email_verified_at !== null,
            'profile_url' => $this->resource->profile ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->resource->profile) : null,
        ];
    }
}
