<?php

namespace App\Http\Controllers;

use App\Enums\OtpCheckResultEnum;
use App\Enums\OtpPurposeEnum;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\PasswordResetRequest;
use App\Http\Requests\PasswordResetVerifyRequest;
use App\Jobs\SendOtpJob;
use App\Services\OtpService;
use App\Services\UserService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Password reset by one-time code, for any account kind.
 *
 * Flow: request a code, confirm it (optional step that only checks it), then
 * submit the new password together with the code. Every answer that depends
 * on the account is shaped so unknown emails cannot be told apart.
 */
class PasswordResetController extends Controller
{
    /**
     * Email a password reset code when the address is registered.
     *
     * @param ForgotPasswordRequest $request A syntactically valid email.
     * @param UserService $users Account lookup.
     * @return JsonResponse Always 200 with the same neutral message; the code
     *         is emailed only when the address exists; 422 on input validation.
     */
    #[OpenApiResponse(200, 'Always returned with the same body; the code is emailed only when the address is registered, so accounts cannot be enumerated.')]
    public function forgot(ForgotPasswordRequest $request, UserService $users): JsonResponse
    {
        $user = $users->findByEmail($request->input('email'));

        if ($user !== null) {
            SendOtpJob::dispatch($user, OtpPurposeEnum::PasswordReset);
        }

        return response()->json([
            'message' => __('auth.forgot_password.sent'),
        ], Response::HTTP_OK);
    }

    /**
     * Check a password reset code before the new-password form is shown.
     *
     * The code is not consumed, so the same code is still accepted by reset().
     *
     * @param PasswordResetVerifyRequest $request Email and six-digit code.
     * @param UserService $users Account lookup.
     * @param OtpService $otp Code check.
     * @return JsonResponse 200 when the code is valid; 422 when the code is
     *         wrong, expired, exhausted or the address is not registered.
     */
    #[OpenApiResponse(200, 'The code is valid and unused; the new-password step may follow.', type: 'array{message: string}')]
    #[OpenApiResponse(422, 'The code is wrong or expired, too many wrong codes were entered, or no code was issued for this address.', type: 'array{message: string}')]
    public function verifyCode(PasswordResetVerifyRequest $request, UserService $users, OtpService $otp): JsonResponse
    {
        $user = $users->findByEmail($request->input('email'));

        $result = $user === null
            ? OtpCheckResultEnum::Invalid
            : $otp->validate($user, OtpPurposeEnum::PasswordReset, $request->input('otp'));

        if ($result !== OtpCheckResultEnum::Valid) {
            return $this->otpFailure($result);
        }

        return response()->json([
            'message' => __('auth.password_reset.code_valid'),
        ], Response::HTTP_OK);
    }

    /**
     * Set a new password, consuming the reset code.
     *
     * The code and the password update are committed together: a wrong code
     * changes nothing, and a code can never reset a password twice.
     *
     * @param PasswordResetRequest $request Email, six-digit code, new password and its confirmation.
     * @param UserService $users Applies the password change.
     * @param OtpService $otp Checks and consumes the code.
     * @return JsonResponse 200 when the password was updated; 422 when the
     *         code is wrong, expired or exhausted, or the address is unknown;
     *         500 generic message when the write fails (nothing changed).
     */
    #[OpenApiResponse(200, 'Password updated and the code consumed; the old password no longer works.', type: 'array{message: string}')]
    #[OpenApiResponse(422, 'The code is wrong or expired, too many wrong codes were entered, or the password confirmation does not match.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; the password is unchanged. Safe to retry.', type: 'array{message: string}')]
    public function reset(PasswordResetRequest $request, UserService $users, OtpService $otp): JsonResponse
    {
        $user = $users->findByEmail($request->input('email'));
        if ($user === null) {
            return $this->otpFailure(OtpCheckResultEnum::Invalid);
        }

        try {
            $result = DB::transaction(function () use ($user, $request, $users, $otp) {
                $result = $otp->redeem($user, OtpPurposeEnum::PasswordReset, $request->input('otp'));
                if ($result === OtpCheckResultEnum::Valid) {
                    $users->updatePassword($user, $request->input('password'));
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

        return response()->json([
            'message' => __('auth.password_reset.success'),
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
