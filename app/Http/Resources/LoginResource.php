<?php

namespace App\Http\Resources;

use App\Enums\EmployeeBusinessEnum;
use App\Models\Businesses;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Passport\PersonalAccessTokenResult;

/**
 * Response payload issued by both login endpoints.
 *
 * Keeps the individual and business login shapes identical; the business
 * block only appears when the login was scoped to a business.
 *
 * @property array{token: PersonalAccessTokenResult, user: User, not_verified_email: bool, access?: array{business: Businesses, role: EmployeeBusinessEnum}} $resource
 */
class LoginResource extends JsonResource
{
    /**
     * @param Request $request The incoming request.
     * @return array<string, mixed> access_token/token_type/expires_in,
     *         not_verified_email (true = client must route to the
     *         resend-verification screen), the user block, and — for business
     *         logins only — the business block with the member role.
     */
    public function toArray(Request $request): array
    {
        return [
            'access_token' => $this->resource['token']->accessToken,
            'token_type' => 'Bearer',
            'expires_in' => (int) $this->resource['token']->expiresIn,
            'not_verified_email' => (bool) $this->resource['not_verified_email'],
            'user' => UserResource::make($this->resource['user'])->toArray($request),
            'business' => $this->when(
                isset($this->resource['access']),
                fn (): array => BusinessSummaryResource::make($this->resource['access'])->toArray($request),
            ),
        ];
    }
}
