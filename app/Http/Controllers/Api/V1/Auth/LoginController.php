<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Auth\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Authenticate the account and issue a token pair for the device.
     */
    public function __invoke(LoginRequest $request, TokenService $tokenService): JsonResponse
    {
        $data = $request->validated();
        $user = User::query()->where('email', Str::lower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi yang Anda masukkan salah.',
            ]);
        }

        if ($user->email_verified_at === null) {
            return response()->json([
                'message' => 'Email Anda belum diverifikasi. Silakan verifikasi email terlebih dahulu.',
                'code' => 'email_not_verified',
            ], 403);
        }

        if (! $user->status->isActive()) {
            return response()->json([
                'message' => $this->inactiveMessage($user->status),
                'code' => 'account_not_active',
                'status' => $user->status->value,
            ], 403);
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $tokenService->issue($user, $request->deviceData()),
            ],
        ]);
    }

    /**
     * Get the message for an account that is not allowed to authenticate.
     */
    private function inactiveMessage(UserStatus $status): string
    {
        return match ($status) {
            UserStatus::Pending => 'Akun Anda belum aktif.',
            UserStatus::Rejected => 'Pendaftaran akun Anda ditolak.',
            UserStatus::Suspended => 'Akun Anda sedang ditangguhkan.',
            UserStatus::Active => 'Akun Anda tidak dapat digunakan.',
        };
    }
}
