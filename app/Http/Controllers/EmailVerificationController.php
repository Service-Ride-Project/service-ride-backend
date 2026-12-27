<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\OtpCheckResultEnum;
use App\Enums\OtpPurposeEnum;
use App\Enums\UserAccountRoleEnum;
use App\Http\Requests\EmailVerificationConfirmRequest;
use App\Http\Resources\VerifyEmailResource;
use App\Jobs\SendBusinessWelcomeJob;
use App\Jobs\SendOtpJob;
use App\Services\BusinessService;
use App\Services\OtpService;
use App\Services\UserService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Email verification for the signed-in account, by one-time code.
 *
 * Reachable with a bearer token even while the email is unverified; it is
 * the only way out of the unverified state.
 */
class EmailVerificationController extends Controller
{
    /**
     * Email a fresh verification code to the signed-in account.
     *
     * Any earlier unused verification code is invalidated, so only the newest
     * code works.
     *
     * @param Request $request Authenticated via the passport guard.
     * @return JsonResponse 200 when a code was queued for delivery; 422 when
     *         the email is already verified; 401 without a valid token.
     */
    #[OpenApiResponse(200, 'A six-digit verification code was emailed; any older code for this account stops working.')]
    #[OpenApiResponse(422, 'The email address on this account is already verified.')]
    public function send(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return response()->json([
                'message' => __('auth.verification.already_verified'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        SendOtpJob::dispatch($user, OtpPurposeEnum::VerifyEmail);

        return response()->json([
            'message' => __('auth.verification.code_sent'),
        ], Response::HTTP_OK);
    }

    /**
     * Confirm the emailed code and mark the account's email as verified.
     *
     * A business OWNER additionally queues the welcome email; employees get
     * the response information only.
     *
     * @param EmailVerificationConfirmRequest $request Validated six-digit code.
     * @param OtpService $otp Checks and consumes the code.
     * @param UserService $users Applies the verified state.
     * @param BusinessService $businessService Resolves the business membership for the profile.
     * @return JsonResponse 200 with data.profile (individual | business_owner |
     *         business_employee | super_admin) and data.business; 422 when the
     *         code is wrong, expired, exhausted or the email is already verified;
     *         500 generic message when the write fails (nothing changed).
     */
    #[OpenApiResponse(200, 'Email verified. data.profile selects the success page (individual | business_owner | business_employee | super_admin); data.business is null for accounts without a business link.', type: 'array{message: string, data: VerifyEmailResource}')]
    #[OpenApiResponse(422, 'The code is wrong or expired, or too many wrong codes were entered; request a new code. Also returned when the email is already verified.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; nothing was changed. Safe to retry.', type: 'array{message: string}')]
    public function confirm(
        EmailVerificationConfirmRequest $request,
        OtpService $otp,
        UserService $users,
        BusinessService $businessService,
    ): JsonResponse {
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return response()->json([
                'message' => __('auth.verification.already_verified'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $result = DB::transaction(function () use ($otp, $users, $user, $request) {
                $result = $otp->redeem($user, OtpPurposeEnum::VerifyEmail, $request->input('otp'));
                if ($result === OtpCheckResultEnum::Valid) {
                    $users->markEmailVerified($user);
                }

                return $result;
            });
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => __('auth.verification.failed'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if ($result !== OtpCheckResultEnum::Valid) {
            return $this->otpFailure($result);
        }

        $profile = 'individual';
        $access = null;

        if ($user->role === UserAccountRoleEnum::SuperAdmin) {
            $profile = 'super_admin';
        } elseif ($user->role === UserAccountRoleEnum::Business) {
            $link = $businessService->employeeLink($user);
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
     * Map a failed code check onto its 422 answer.
     *
     * @param OtpCheckResultEnum $result Invalid or Exhausted.
     * @return JsonResponse 422 with the matching message.
     */
    private function otpFailure(OtpCheckResultEnum $result): JsonResponse
    {
        return response()->json([
            'message' => $result === OtpCheckResultEnum::Exhausted
                ? __('auth.otp.exhausted')
                : __('auth.otp.invalid'),
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
