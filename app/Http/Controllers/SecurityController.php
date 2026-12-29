<?php

namespace App\Http\Controllers;

use App\Http\Requests\Security\DisableTwoFactorRequest;
use App\Http\Requests\Security\RegenerateRecoveryCodesRequest;
use App\Http\Requests\Security\TwoFactorCodeRequest;
use App\Http\Requests\Security\UpdatePasswordRequest;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pengaturan keamanan akun: ganti password dan autentikasi dua faktor (TOTP).
 */
class SecurityController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    /** Ganti password lalu cabut semua token lain (perangkat lain harus login ulang). */
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['password' => $request->validated('password')])->save();

        $current = $user->currentAccessToken();
        $user->tokens()->whereKeyNot($current->getKey())->delete();

        return response()->json(['message' => __('security.password_updated')]);
    }

    public function twoFactorStatus(Request $request): JsonResponse
    {
        return response()->json($this->twoFactor->status($request->user()));
    }

    public function twoFactorSetup(Request $request): JsonResponse
    {
        return response()->json($this->twoFactor->setup($request->user()));
    }

    public function twoFactorConfirm(TwoFactorCodeRequest $request): JsonResponse
    {
        $codes = $this->twoFactor->confirm($request->user(), $request->validated('code'));

        return response()->json([
            'message' => __('security.two_factor.enabled'),
            'recovery_codes' => $codes,
        ]);
    }

    public function twoFactorRecoveryCodes(RegenerateRecoveryCodesRequest $request): JsonResponse
    {
        $codes = $this->twoFactor->regenerateRecoveryCodes($request->user());

        return response()->json(['recovery_codes' => $codes]);
    }

    public function twoFactorDisable(DisableTwoFactorRequest $request): JsonResponse
    {
        $this->twoFactor->disable($request->user(), $request->validated('code'));

        return response()->json(['message' => __('security.two_factor.disabled')]);
    }
}
