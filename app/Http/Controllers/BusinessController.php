<?php

namespace App\Http\Controllers;

use App\Enums\UserAccountRoleEnum;
use App\Enums\VerificationCodeForEnum;
use App\Http\Requests\AuthLoginRequest;
use App\Http\Requests\BusinessRegisterRequest;
use App\Http\Resources\LoginResource;
use App\Jobs\SendVerificationCodeJob;
use App\Services\BusinessService;
use App\Services\UserService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Throwable;

class BusinessController extends Controller
{
    /**
     * Register a business partner: create the owner user account, the
     * business profile, and the OWNER employee link in one atomic service
     * call. Input is fully validated by BusinessRegisterRequest before this
     * method runs; any persistence failure is caught, logged, and answered
     * with a generic 500 — no exception reaches the router and no partial
     * records remain (the service transaction rolls back).
     *
     * @param BusinessRegisterRequest $request
     *        Validated payload: owner account fields (name, email, password,
     *        password_confirmation) at the top level and the business profile
     *        under the "business" key; password_confirmation never reaches
     *        the service.
     * @param BusinessService $businessService
     *        Owns the Businesses/EmployeeBusiness registration transaction.
     * @return \Illuminate\Http\JsonResponse
     *         201 with message and {user_id, business_id, slug} on success;
     *         the verify_email magic-link email is queued for the owner.
     *         500 with a generic failure message when the transaction fails.
     */
    #[OpenApiResponse(201, 'Owner account, business profile and OWNER membership created in one transaction; the owner receives a verification email with their magic link.')]
    #[OpenApiResponse(500, 'Server error during creation; the transaction rolled back and nothing was saved. Safe to retry.')]
    public function register(BusinessRegisterRequest $request, BusinessService $businessService)
    {
        $validated = $request->validated();

        try {
            $created = $businessService->Registration(
                Arr::only($validated, ['name', 'email', 'password']),
                $validated['business'],
            );
            $user = $created['user'];
            $business = $created['business'];
        } catch (Throwable $e) {
            Log::error('Business registration failed', ['email' => $validated['email'], 'exception' => $e]);

            return response()->json([
                'message' => __('business.registration.failed'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        SendVerificationCodeJob::dispatch($user, VerificationCodeForEnum::VERIFY_MAIL);

        return response()->json([
            'message' => __('business.registration.success'),
            'data' => [
                'user_id' => $user->id,
                'business_id' => $business->id,
                'slug' => $business->slug,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Log in a business member scoped to one business, issuing a
     * business-bound Passport token.
     *
     * This is the only login path for business accounts: the session is
     * always tied to the business identified by the slug, never mixed with
     * the individual login. The token is NAMED business-{slug} so issued
     * tokens can be audited per business; access rights are NOT encoded as
     * OAuth scopes (league rejects ':' and per-business scopes cannot be
     * registered statically) — business endpoints must re-check membership
     * and role via BusinessService::membership() on every request.
     *
     * @param string $slug The business slug from the URL path, mirroring the
     *        /business/{slug}/login page the magic-link emails point to.
     * @param AuthLoginRequest $request Email + plain-text password pair.
     * @param UserService $users Credential verification and login gating.
     * @param BusinessService $businessService Business lookup and membership.
     * @return JsonResponse 200 with data.access_token (RS256 JWT, 15-day
     *         expiry), token_type Bearer, expires_in seconds,
     *         data.not_verified_email (true when the email still needs
     *         verification), data.user and data.business {business_id, name,
     *         slug, role}; 401 on any credential mismatch; 403 when blocked
     *         or not a member of this business; 404 when the slug matches no
     *         business; 422 when the account is not a business account;
     *         429 when rate limited.
     */
    #[OpenApiResponse(200, 'Bearer token issued for this business session; data.business.role carries the member role, and data.not_verified_email behaves exactly as on POST /api/login.', type: 'array{message: string, data: LoginResource}')]
    #[OpenApiResponse(401, 'Unknown email or wrong password.')]
    #[OpenApiResponse(403, 'The account is blocked, or it is not a member of this business.')]
    #[OpenApiResponse(404, 'No business exists with that slug.')]
    public function login(string $slug, AuthLoginRequest $request, UserService $users, BusinessService $businessService): JsonResponse
    {
        $business = $businessService->findBySlug($slug);
        if ($business === null) {
            return response()->json([
                'message' => __('auth.login.unknown_business'),
            ], Response::HTTP_NOT_FOUND);
        }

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

        if ($user->role !== UserAccountRoleEnum::Business) {
            return response()->json([
                'message' => __('auth.login.not_business_account'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $membership = $businessService->membership($user, $business);
        if ($membership === null) {
            return response()->json([
                'message' => __('auth.login.not_member'),
            ], Response::HTTP_FORBIDDEN);
        }

        $token = $user->createToken('business-' . $business->slug);

        return response()->json([
            'message' => __('auth.login.success'),
            'data' => LoginResource::make([
                'token' => $token,
                'user' => $user,
                'not_verified_email' => $gate === 'unverified',
                'access' => ['business' => $business, 'role' => $membership->role],
            ])->resolve($request),
        ], Response::HTTP_OK);
    }
}
