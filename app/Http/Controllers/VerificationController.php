<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\UserAccountRoleEnum;
use App\Enums\VerificationCodeForEnum;
use App\Http\Requests\ForgotPasswordResetRequest;
use App\Http\Requests\VerificationTokenRequest;
use App\Http\Resources\VerifyEmailResource;
use App\Jobs\SendBusinessWelcomeJob;
use App\Models\VerificationCode;
use App\Services\BusinessService;
use App\Services\UserService;
use App\Services\VerificationCodeService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Consumes the magic-link tokens emailed by SendVerificationCodeJob.
 *
 * All endpoints are public: possession of an unexpired, single-use token is
 * the credential. Each write path re-checks the token at submit time and
 * consumes it atomically, so double-clicks and racing requests lose.
 */
class VerificationController extends Controller
{
    public function __construct(
        private VerificationCodeService $verificationCodes,
        private UserService $users,
        private BusinessService $businessService,
    ) {
    }

    /**
     * Verify a user's email address from a verify_email link.
     *
     * Marks the token used, sets email_verified_at (promoting Pending
     * accounts to Verified), and reports the profile the frontend should
     * render. A business OWNER additionally queues the welcome email with
     * the business login URL; employees get response information only.
     *
     * @param VerificationTokenRequest $request Validated request carrying only
     *        the token (verification_code.uuid of a verify_email record).
     * @return JsonResponse 200 with message and data.profile one of
     *         "individual", "business_owner", "business_employee",
     *         "super_admin" plus data.business {business_id, name, slug, role}
     *         (null unless the account holds a business link); 422 with
     *         invalid/used/expired wording when the token cannot be consumed;
     *         500 generic message if the database write fails (transaction
     *         rolled back, nothing changed).
     */
    #[OpenApiResponse(200, 'Email verified and the account activated for login. data.profile selects the success page (individual | business_owner | business_employee | super_admin); data.business is null for accounts without a business link.', type: 'array{message: string, data: VerifyEmailResource}')]
    #[OpenApiResponse(500, 'Server error; the transaction rolled back and nothing was changed. Safe to retry the same request.', type: 'array{message: string}')]
    public function verifyEmail(VerificationTokenRequest $request): JsonResponse
    {
        $code = $this->verificationCodes->find($request->input('token'), VerificationCodeForEnum::VERIFY_MAIL);
        if ($invalid = $this->invalidResponse($code)) {
            return $invalid;
        }

        $user = $code->user;

        try {
            $consumed = DB::transaction(function () use ($code, $user) {
                if (!$this->verificationCodes->consume($code)) {
                    return false;
                }
                $this->users->markEmailVerified($user);

                return true;
            });
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => __('auth.verification.failed'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (!$consumed) {
            return $this->usedResponse();
        }

        $profile = 'individual';
        $access = null;

        if ($user->role === UserAccountRoleEnum::SuperAdmin) {
            $profile = 'super_admin';
        } elseif ($user->role === UserAccountRoleEnum::Business) {
            $link = $this->businessService->employeeLink($user);
            if ($link !== null) {
                $isOwner = $link->role === EmployeeBusinessEnum::Owner;
                $profile = $isOwner ? 'business_owner' : 'business_employee';
                $access = ['business' => $link->businesses, 'role' => $link->role];
            }
        }

        if ($profile === 'business_owner') {
            SendBusinessWelcomeJob::dispatch($access['business'], $user);
        }

        return response()->json([
            'message' => __('auth.verification.email_verified'),
            'data' => VerifyEmailResource::make(['profile' => $profile, 'access' => $access])->resolve($request),
        ], Response::HTTP_OK);
    }

    /**
     * Pre-check a token before the frontend shows its follow-up form
     * (used by the forgot_password and change_email flows).
     *
     * @param VerificationTokenRequest $request Token of any purpose.
     * @return JsonResponse 200 with message and data {for, expires_at} (ISO
     *         8601) when the token exists and is unconsumed and unexpired;
     *         422 with invalid/used/expired wording otherwise. Never reveals
     *         which user owns the token.
     */
    #[OpenApiResponse(200, 'Token is valid and unused. data.for names the flow to render (verify_email | forgot_password | change_email) and expires_at is the ISO 8601 deadline. The response never reveals which user owns the token.', type: 'array{message: string, data: array{for: string, expires_at: string}}')]
    public function checkToken(VerificationTokenRequest $request): JsonResponse
    {
        $uuid = $request->input('token');
        $code = $this->verificationCodes->find($uuid, VerificationCodeForEnum::VERIFY_MAIL)
            ?? $this->verificationCodes->find($uuid, VerificationCodeForEnum::FORGOT_PASSWORD)
            ?? $this->verificationCodes->find($uuid, VerificationCodeForEnum::CHANGE_EMAIL);

        if ($invalid = $this->invalidResponse($code)) {
            return $invalid;
        }

        return response()->json([
            'message' => __('auth.verification.token_valid'),
            'data' => [
                'for' => $code->for,
                'expires_at' => Carbon::createFromTimestamp($this->expiresTimestamp($code))->toIso8601String(),
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Complete a forgot_password flow: set the new password.
     *
     * Re-checks the token at submit time (the frontend verified it earlier
     * via checkToken) and consumes it atomically, so a token cannot reset
     * twice.
     *
     * @param ForgotPasswordResetRequest $request Validated token plus the new
     *        plain-text password and its confirmation.
     * @return JsonResponse 200 with success message when the password was
     *         updated; 422 on validation failure or an unconsumable token;
     *         500 generic message if the write fails (nothing changed).
     */
    #[OpenApiResponse(200, 'Password updated; the token is consumed and can no longer be used.')]
    #[OpenApiResponse(500, 'Server error; the password is unchanged. Safe to retry.', type: 'array{message: string}')]
    public function resetPassword(ForgotPasswordResetRequest $request): JsonResponse
    {
        $code = $this->verificationCodes->find($request->input('token'), VerificationCodeForEnum::FORGOT_PASSWORD);
        if ($invalid = $this->invalidResponse($code)) {
            return $invalid;
        }

        $user = $code->user;

        try {
            $consumed = DB::transaction(function () use ($code, $user, $request) {
                if (!$this->verificationCodes->consume($code)) {
                    return false;
                }
                $this->users->updatePassword($user, $request->input('password'));

                return true;
            });
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => __('auth.verification.failed'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (!$consumed) {
            return $this->usedResponse();
        }

        return response()->json([
            'message' => __('auth.verification.password_reset'),
        ], Response::HTTP_OK);
    }

    /**
     * Complete a change_email flow: adopt the stored new address.
     *
     * The new address lives in the record's payload because the link was
     * delivered to that mailbox; consuming the token proves the caller reads
     * it, so the address becomes verified immediately.
     *
     * @param VerificationTokenRequest $request Token of a change_email record
     *        whose payload holds the new address.
     * @return JsonResponse 200 with success message and data.email (the new
     *         address); 422 on an unconsumable or payload-less token; 500
     *         generic message if the write fails (nothing changed).
     */
    #[OpenApiResponse(200, 'The account email is replaced by the new address, which is now verified; data.email echoes it.', type: 'array{message: string, data: array{email: string}}')]
    #[OpenApiResponse(500, 'Server error; the email is unchanged. Safe to retry.', type: 'array{message: string}')]
    public function confirmChangeEmail(VerificationTokenRequest $request): JsonResponse
    {
        $code = $this->verificationCodes->find($request->input('token'), VerificationCodeForEnum::CHANGE_EMAIL);
        if ($invalid = $this->invalidResponse($code)) {
            return $invalid;
        }
        if (empty($code->payload)) {
            return response()->json([
                'message' => __('auth.verification.invalid_token'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user = $code->user;

        try {
            $consumed = DB::transaction(function () use ($code, $user) {
                if (!$this->verificationCodes->consume($code)) {
                    return false;
                }
                $this->users->changeEmail($user, $code->payload);

                return true;
            });
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => __('auth.verification.failed'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (!$consumed) {
            return $this->usedResponse();
        }

        return response()->json([
            'message' => __('auth.verification.email_changed'),
            'data' => [
                'email' => $code->payload,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Map a token lookup onto the 422 answer the frontend should show.
     *
     * @param VerificationCode|null $code Result of a find() lookup.
     * @return JsonResponse|null Null when the record exists, is unused and
     *         unexpired; otherwise the ready-to-return 422 response.
     */
    private function invalidResponse(?VerificationCode $code): ?JsonResponse
    {
        if ($code === null) {
            return response()->json([
                'message' => __('auth.verification.invalid_token'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($code->used) {
            return $this->usedResponse();
        }
        if ($this->expiresTimestamp($code) < now()->timestamp) {
            return response()->json([
                'message' => __('auth.verification.expired_token'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return null;
    }

    /**
     * Unix expiry of a code row, tolerant of the cast type.
     *
     * On Laravel 13 in this repo a 'timestamp' cast can resolve to an int
     * unix value instead of a DateTimeInterface, so direct Carbon method
     * calls on the attribute are unsafe.
     *
     * @param VerificationCode $code The loaded record.
     * @return int Expiry as a unix timestamp.
     */
    private function expiresTimestamp(VerificationCode $code): int
    {
        $value = $code->expires_at;

        return $value instanceof \DateTimeInterface ? $value->getTimestamp() : (int) $value;
    }

    /**
     * The shared 422 answer for an already-consumed token (pre-check or race).
     *
     * @return JsonResponse 422 with the used-token wording.
     */
    private function usedResponse(): JsonResponse
    {
        return response()->json([
            'message' => __('auth.verification.used_token'),
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
