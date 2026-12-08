<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\OtpPurpose;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VerifyEmailController extends Controller
{
    /**
     * Verify the email address using the OTP sent during registration.
     */
    public function __invoke(VerifyEmailRequest $request, OtpService $otpService): JsonResponse
    {
        $data = $request->validated();
        $user = User::query()->where('email', Str::lower($data['email']))->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Email tidak terdaftar.',
            ]);
        }

        if ($user->email_verified_at !== null) {
            return response()->json([
                'message' => 'Email Anda sudah diverifikasi.',
                'data' => [
                    'user' => new UserResource($user),
                ],
            ]);
        }

        $otpService->verify($user, OtpPurpose::EmailVerification, $data['code']);

        $user->forceFill([
            'email_verified_at' => now(),
            'status' => $this->statusAfterVerification($user),
        ])->save();

        return response()->json([
            'message' => 'Email berhasil diverifikasi.',
            'data' => [
                'user' => new UserResource($user),
            ],
        ]);
    }

    /**
     * Activate pending customer accounts once their email is verified.
     */
    private function statusAfterVerification(User $user): UserStatus
    {
        if ($user->status === UserStatus::Pending && $user->role === UserRole::User) {
            return UserStatus::Active;
        }

        return $user->status;
    }
}
