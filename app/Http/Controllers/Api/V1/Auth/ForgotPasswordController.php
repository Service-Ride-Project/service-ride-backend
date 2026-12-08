<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    /**
     * Create a password reset OTP for the registered account.
     */
    public function __invoke(ForgotPasswordRequest $request, OtpService $otpService): JsonResponse
    {
        $email = Str::lower($request->string('email')->toString());
        $user = User::query()->where('email', $email)->first();

        $code = null;

        if ($user) {
            $code = $otpService->issue($user, OtpPurpose::PasswordReset);
        }

        $payload = [
            'message' => 'Jika email terdaftar, kode OTP untuk reset kata sandi telah dibuat.',
        ];

        if ($code !== null && app()->environment(['local', 'testing'])) {
            $payload['data'] = ['debug_otp' => $code];
        }

        return response()->json($payload);
    }
}
