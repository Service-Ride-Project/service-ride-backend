<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Services\Auth\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResetPasswordController extends Controller
{
    /**
     * Reset the account password using the OTP sent by email.
     */
    public function __invoke(
        ResetPasswordRequest $request,
        OtpService $otpService,
        TokenService $tokenService,
    ): JsonResponse {
        $data = $request->validated();
        $user = User::query()->where('email', Str::lower($data['email']))->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Email tidak terdaftar.',
            ]);
        }

        $otpService->verify($user, OtpPurpose::PasswordReset, $data['code']);

        $user->forceFill([
            'password' => $data['password'],
        ])->save();

        $tokenService->revokeAll($user, 'password_reset');

        return response()->json([
            'message' => 'Kata sandi berhasil direset. Silakan login kembali.',
        ]);
    }
}
