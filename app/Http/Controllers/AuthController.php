<?php

namespace App\Http\Controllers;

use App\Enums\UserAccountRoleEnum;
use App\Enums\OtpPurposeEnum;
use App\Http\Requests\AuthLoginRequest;
use App\Http\Requests\AuthRegisterUserRequest;
use App\Http\Resources\LoginResource;
use App\Jobs\SendOtpJob;
use App\Services\BusinessService;
use App\Services\UserService;
use App\Services\WalletService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\AccessToken;
use Throwable;

/**
 * Public authentication endpoints for individual (non-business) accounts.
 *
 * All routes are throttle-guarded (5 requests/minute) at the route file.
 */
class AuthController extends Controller
{
    /**
     * Register an individual user account.
     *
     * Persists the account together with its personal wallet in one
     * transaction, then queues a verification code email. The account
     * may already log in before verifying; the login response then carries
     * not_verified_email = true so the client can route the user to the
     * resend-verification screen.
     *
     * @param AuthRegisterUserRequest $request Validated name, unique email and
     *        confirmed password.
     * @param UserService $users Owns the user create.
     * @param WalletService $wallets Owns the wallet auto-provisioning.
     * @return JsonResponse 201 with message and data.user_id on success;
     *         422 on validation failure; 500 with a generic message when the
     *         inserts fail (nothing saved, no email queued).
     */
    #[OpenApiResponse(201, 'Account created and the verification email queued. The account may log in immediately but is treated as not verified until the link is used.')]
    #[OpenApiResponse(500, 'Server error during creation; nothing was saved and no email was sent. Safe to retry.')]
    public function registerUser(AuthRegisterUserRequest $request, UserService $users, WalletService $wallets): JsonResponse
    {
        $data = $request->validated();

        try {
            $user = DB::transaction(function () use ($data, $users, $wallets) {
                $created = $users->store($data['name'], $data['email'], $data['password']);
                $wallets->ensureUserWallet($created);

                return $created;
            });
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => __('auth.register.failed'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        SendOtpJob::dispatch($user, OtpPurposeEnum::VerifyEmail);

        return response()->json([
            'message' => __('auth.register.success'),
            'data' => [
                'user_id' => $user->id,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Log in any account kind with email and password and issue a Passport token.
     *
     * The same endpoint serves individual, business and Service Ride staff
     * accounts. Business access is not bound to the token: business routes
     * check the membership of the business in their own URL on every request,
     * and the response lists the memberships so the client can pick one.
     * Unverified accounts log in and receive not_verified_email = true; only
     * blocked accounts are refused.
     *
     * @param AuthLoginRequest $request Email + plain-text password pair.
     * @param UserService $users Credential verification and login gating.
     * @param BusinessService $businessService Lists the account's business memberships.
     * @return JsonResponse 200 with data.access_token (RS256 JWT, 15-day
     *         expiry), token_type Bearer, expires_in seconds,
     *         data.not_verified_email, data.user {id, name, email, role} and
     *         data.businesses (empty unless the account is a member of a
     *         business); 401 on any credential mismatch (message identical for
     *         unknown email and wrong password); 403 when the account is
     *         blocked; 422 when the input is invalid; 429 when rate limited.
     */
    #[OpenApiResponse(200, 'Bearer token issued. Check data.not_verified_email to choose the landing screen, data.user.role to choose the surface, and data.businesses for the business memberships.', type: 'array{message: string, data: LoginResource}')]
    #[OpenApiResponse(401, 'Unknown email or wrong password; the message is identical for both cases.')]
    #[OpenApiResponse(403, 'The account is blocked.')]
    public function login(AuthLoginRequest $request, UserService $users, BusinessService $businessService): JsonResponse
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

        $token = $user->createToken('api');

        return response()->json([
            'message' => __('auth.login.success'),
            'data' => LoginResource::make([
                'token' => $token,
                'user' => $user,
                'not_verified_email' => $gate === 'unverified',
                'memberships' => $businessService->memberships($user),
            ])->resolve($request),
        ], Response::HTTP_OK);
    }

    /**
     * Revoke the access token used for this request (logout).
     *
     * Works for any authenticated account, verified or not: logging out is
     * never blocked. Only the presented token is revoked, so the same user
     * stays signed in on other devices.
     *
     * @param Request $request Authenticated via the passport guard.
     * @return JsonResponse 200 with a confirmation message; 401 when no
     *         valid bearer token was presented; 429 when rate limited.
     */
    #[OpenApiResponse(200, 'The presented token is revoked; later calls with it return 401. Sessions on other devices stay valid.')]
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof AccessToken) {
            $token->revoke();
        }

        return response()->json([
            'message' => __('auth.logout.success'),
        ], Response::HTTP_OK);
    }
}
