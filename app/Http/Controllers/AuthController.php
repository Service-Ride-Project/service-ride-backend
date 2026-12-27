<?php

namespace App\Http\Controllers;

use App\Enums\UserAccountRoleEnum;
use App\Enums\VerificationCodeForEnum;
use App\Http\Requests\AuthLoginRequest;
use App\Http\Requests\AuthRegisterUserRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Resources\LoginResource;
use App\Jobs\SendVerificationCodeJob;
use App\Services\UserService;
use App\Services\VerificationCodeService;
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
     * transaction, then queues a verify_email magic-link email. The account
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

        SendVerificationCodeJob::dispatch($user, VerificationCodeForEnum::VERIFY_MAIL);

        return response()->json([
            'message' => __('auth.register.success'),
            'data' => [
                'user_id' => $user->id,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Log in an individual (non-business) user and issue a Passport token.
     *
     * Business accounts are rejected here; they authenticate through their
     * per-business endpoint instead, keeping the two session types separate.
     * Unverified-email accounts log in successfully but receive
     * not_verified_email = true; only Blocked accounts are refused.
     *
     * @param AuthLoginRequest $request Email + plain-text password pair.
     * @param UserService $users Credential verification and login gating.
     * @return JsonResponse 200 with data.access_token (RS256 JWT, 15-day
     *         expiry), token_type Bearer, expires_in seconds,
     *         data.not_verified_email (true when the email still needs
     *         verification) and data.user {id, name, email, role}; 401 on any
     *         credential mismatch (message identical for unknown email and
     *         wrong password); 403 when the account is blocked; 422 when the
     *         account is not a regular user and must use its own login
     *         endpoint (per-business or super admin); 429 when rate limited.
     */
    #[OpenApiResponse(200, 'Bearer token issued. Check data.not_verified_email to choose the landing screen.', type: 'array{message: string, data: LoginResource}')]
    #[OpenApiResponse(401, 'Unknown email or wrong password; the message is identical for both cases.')]
    #[OpenApiResponse(403, 'The account is blocked.')]
    public function loginUser(AuthLoginRequest $request, UserService $users): JsonResponse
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

        if ($user->role === UserAccountRoleEnum::Business) {
            return response()->json([
                'message' => __('auth.login.use_business_login'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($user->role === UserAccountRoleEnum::SuperAdmin) {
            return response()->json([
                'message' => __('auth.login.use_super_admin_login'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $token = $user->createToken('api');

        return response()->json([
            'message' => __('auth.login.success'),
            'data' => LoginResource::make([
                'token' => $token,
                'user' => $user,
                'not_verified_email' => $gate === 'unverified',
            ])->resolve($request),
        ], Response::HTTP_OK);
    }

    /**
     * Request a password-reset magic link for any account type.
     *
     * The response is identical whether or not the email is registered, so
     * this endpoint cannot be used to enumerate accounts.
     *
     * @param ForgotPasswordRequest $request A syntactically valid email.
     * @param UserService $users Account lookup.
     * @return JsonResponse Always 200 with the same neutral message; a
     *         forgot_password link (60-minute expiry) is emailed only when
     *         the address exists; 422 on input validation; 429 rate limited.
     */
    #[OpenApiResponse(200, 'Always returned with the same body; the reset link is emailed only when the address is registered, so accounts cannot be enumerated.')]
    public function forgotPassword(ForgotPasswordRequest $request, UserService $users): JsonResponse
    {
        $user = $users->findByEmail($request->input('email'));

        if ($user !== null) {
            SendVerificationCodeJob::dispatch($user, VerificationCodeForEnum::FORGOT_PASSWORD);
        }

        return response()->json([
            'message' => __('auth.forgot_password.sent'),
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

    /**
     * Send a fresh verify_email magic link to the signed-in account.
     *
     * For accounts stuck on the resend-verification screen (lost or expired
     * link): every pending verify_email link is invalidated first, so only
     * the newest email works.
     *
     * @param Request $request Authenticated via the passport guard.
     * @param VerificationCodeService $verificationCodes Pending-link invalidation.
     * @return JsonResponse 200 with a sent confirmation when a new link was
     *         queued; 422 when the email is already verified; 401 without a
     *         valid token; 429 when rate limited; 500 generic message when
     *         invalidation or queueing fails (no new link sent).
     */
    #[OpenApiResponse(200, 'A fresh verification link was emailed; every older pending link for this account is now invalid.')]
    #[OpenApiResponse(422, 'The email address on this account is already verified.')]
    #[OpenApiResponse(500, 'Server error; no new link was sent. Safe to retry.')]
    public function resendVerificationEmail(Request $request, VerificationCodeService $verificationCodes): JsonResponse
    {
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return response()->json([
                'message' => __('auth.verification.already_verified'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $verificationCodes->invalidatePending($user, VerificationCodeForEnum::VERIFY_MAIL);
            SendVerificationCodeJob::dispatch($user, VerificationCodeForEnum::VERIFY_MAIL);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => __('auth.verification.failed'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            'message' => __('auth.verification.resent'),
        ], Response::HTTP_OK);
    }
}
