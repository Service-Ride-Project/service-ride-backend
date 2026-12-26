<?php

namespace App\Http\Controllers;

use App\Enums\VerificationCodeForEnum;
use App\Http\Requests\AuthLoginRequest;
use App\Http\Requests\AuthRegisterUserRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Jobs\SendVerificationCodeJob;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Throwable;

/**
 * Public authentication endpoints for individual (non-business) accounts.
 *
 * All routes are throttle-guarded (5 requests/minute/IP) at the route file.
 */
class AuthController extends Controller
{
    /**
     * Register an individual user account.
     *
     * Persists the account then queues a verify_email magic-link email; the
     * account cannot log in until that link is used (VerificationController).
     *
     * @param AuthRegisterUserRequest $request Validated name, unique email and
     *        confirmed password.
     * @param UserService $users Owns the user create.
     * @return JsonResponse 201 with message and data.user_id on success;
     *         422 on validation failure; 500 with a generic message when the
     *         insert fails (nothing saved, no email queued).
     */
    public function registerUser(AuthRegisterUserRequest $request, UserService $users): JsonResponse
    {
        $data = $request->validated();

        try {
            $user = $users->store($data['name'], $data['email'], $data['password']);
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
     *
     * @param AuthLoginRequest $request Email + plain-text password pair.
     * @param UserService $users Credential verification and login gating.
     * @return JsonResponse 200 with data.access_token (RS256 JWT, 15-day
     *         expiry), token_type Bearer, expires_in seconds and data.user
     *         {id, name, email}; 401 on any credential mismatch (message
     *         identical for unknown email and wrong password); 403 when the
     *         account is blocked or its email is unverified; 422 when the
     *         account is a business account and must use
     *         POST /api/business/{slug}/login; 429 when rate limited.
     */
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
        if ($gate === 'unverified') {
            return response()->json([
                'message' => __('auth.login.email_unverified'),
            ], Response::HTTP_FORBIDDEN);
        }

        if ($user->is_business_account) {
            return response()->json([
                'message' => __('auth.login.use_business_login'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $token = $user->createToken('api');

        return response()->json([
            'message' => __('auth.login.success'),
            'data' => [
                'access_token' => $token->accessToken,
                'token_type' => 'Bearer',
                'expires_in' => $token->expiresIn,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ],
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
}
