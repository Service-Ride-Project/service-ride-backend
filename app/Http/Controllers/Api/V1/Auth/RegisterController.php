<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\OtpPurpose;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\JsonResponse;

class RegisterController extends Controller
{
    /**
     * Register a new customer account and create its email verification OTP.
     */
    public function __invoke(RegisterRequest $request, OtpService $otpService): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone_number' => $data['phone_number'] ?? null,
            'password' => $data['password'],
            'role' => UserRole::User,
            'status' => UserStatus::Pending,
        ]);

        $code = $otpService->issue($user, OtpPurpose::EmailVerification);

        $payload = [
            'message' => 'Registrasi berhasil. Silakan verifikasi email Anda menggunakan kode OTP.',
            'data' => [
                'user' => new UserResource($user),
            ],
        ];

        if ($code !== null && app()->environment(['local', 'testing'])) {
            $payload['data']['debug_otp'] = $code;
        }

        return response()->json($payload, 201);
    }
}
