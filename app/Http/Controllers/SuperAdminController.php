<?php

namespace App\Http\Controllers;

use App\Enums\UserAccountRoleEnum;
use App\Http\Requests\AuthLoginRequest;
use App\Http\Resources\LoginResource;
use App\Services\UserService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Login endpoint for Service Ride internal (super admin) accounts.
 *
 * Public route, throttle-guarded (5 requests/minute) at the route file.
 * Staff accounts are provisioned by seeding, never by public registration.
 */
class SuperAdminController extends Controller
{
    /**
     * Log in a platform staff account and issue a Passport token.
     *
     * Regular and business accounts are refused here with 422 so each account
     * kind always signs in through its own endpoint; the issued token carries
     * no business block, and data.user.role tells the client to render the
     * staff surface.
     *
     * @param AuthLoginRequest $request Email + plain-text password pair.
     * @param UserService $users Credential verification and login gating.
     * @return JsonResponse 200 with data.access_token (RS256 JWT, 15-day
     *         expiry), token_type Bearer, expires_in seconds,
     *         data.not_verified_email and data.user {id, name, email, role}
     *         where role is super_admin; 401 on any credential mismatch
     *         (message identical for unknown email and wrong password);
     *         403 when the account is blocked; 422 when the account is not a
     *         staff account; 429 when rate limited.
     */
    #[OpenApiResponse(200, 'Bearer token issued for a staff session; data.user.role is super_admin and no business block is returned.', type: 'array{message: string, data: LoginResource}')]
    #[OpenApiResponse(401, 'Unknown email or wrong password; the message is identical for both cases.')]
    #[OpenApiResponse(403, 'The account is blocked.')]
    public function login(AuthLoginRequest $request, UserService $users): JsonResponse
    {
        $user = $users->verifyCredentials($request->input('email'), $request->input('password'));
        if ($user === null) {
            return response()->json([
                'message' => __('auth.failed'),
            ], Response::HTTP_UNAUTHORIZED);
        }

        $gate = $users->loginGate($user);
        if ($gate === 'blocked') {
            return response()->json([
                'message' => __('auth.login.blocked'),
            ], Response::HTTP_FORBIDDEN);
        }

        if ($user->role !== UserAccountRoleEnum::SuperAdmin) {
            return response()->json([
                'message' => __('auth.login.not_super_admin_account'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $token = $user->createToken('admin');

        return response()->json([
            'message' => __('auth.login.success'),
            'data' => LoginResource::make([
                'token' => $token,
                'user' => $user,
                'not_verified_email' => $gate === 'unverified',
            ])->resolve($request),
        ], Response::HTTP_OK);
    }
}
