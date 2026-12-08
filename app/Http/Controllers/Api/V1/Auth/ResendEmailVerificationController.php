<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ResendEmailVerificationRequest;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ResendEmailVerificationController extends Controller
{
    /**
     * Create a new email verification OTP for the account.
     */
    public function __invoke(ResendEmailVerificationRequest $request, OtpService $otpService): JsonResponse
    {
        $email = Str::lower($request->string('email')->toString());
        $user = User::query()->where('email', $email)->first();

        $code = null;

        if ($user && $user->email_verified_at === null) {
            $code = $otpService->issue($user, OtpPurpose::EmailVerification);
        }

        $payload = [
            'message' => 'Jika email terdaftar dan belum diverifikasi, kode OTP baru telah dibuat.',
        ];

        if ($code !== null && app()->environment(['local', 'testing'])) {
            $payload['data'] = ['debug_otp' => $code];
        }

        return response()->json($payload);
    }
}
