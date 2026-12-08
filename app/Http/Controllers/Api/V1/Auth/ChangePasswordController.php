<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ChangePasswordRequest;
use App\Services\Auth\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ChangePasswordController extends Controller
{
    /**
     * Change the authenticated account password.
     */
    public function __invoke(ChangePasswordRequest $request, TokenService $tokenService): JsonResponse
    {
        $user = $request->user();

        if (! Hash::check($request->string('current_password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        $user->forceFill([
            'password' => $request->string('password')->toString(),
        ])->save();

        $claims = $request->attributes->get('access_token_payload', []);
        $tokenService->revokeOtherDevices($user, $claims['did'] ?? null, 'password_changed');

        return response()->json([
            'message' => 'Kata sandi berhasil diubah. Perangkat lain telah dikeluarkan.',
        ]);
    }
}
