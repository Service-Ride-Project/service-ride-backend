<?php

namespace App\Http\Resources;

use App\Models\Businesses;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Passport\PersonalAccessTokenResult;

/**
 * Response payload of POST /api/login, identical for every account kind.
 *
 * The businesses list is empty for accounts without a business membership.
 *
 * @property array{token: PersonalAccessTokenResult, user: User, not_verified_email: bool, memberships: Collection} $resource
 */
class LoginResource extends JsonResource
{
    /**
     * @param Request $request The incoming request.
     * @return array<string, mixed> access_token, token_type, expires_in,
     *         not_verified_email (true = client must route to the
     *         resend-verification screen), user {id, name, email, role} and
     *         businesses, one {business_id, name, slug, role} per membership.
     */
    public function toArray(Request $request): array
    {
        return [
            'access_token' => $this->resource['token']->accessToken,
            'token_type' => 'Bearer',
            'expires_in' => (int) $this->resource['token']->expiresIn,
            'not_verified_email' => (bool) $this->resource['not_verified_email'],
            'user' => UserResource::make($this->resource['user'])->toArray($request),
            'businesses' => $this->resource['memberships']
                ->map(fn (Businesses $business): array => BusinessSummaryResource::make([
                    'business' => $business,
                    'role' => $this->resource['user']->role,
                ])->toArray($request))
                ->values()
                ->all(),
        ];
    }
}
