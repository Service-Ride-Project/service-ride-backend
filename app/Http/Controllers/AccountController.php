<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\UpdateEmailRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Jobs\SendVerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Pengaturan akun: profil (nama, foto), ganti email, dan daftar sesi login aktif.
 */
class AccountController extends Controller
{
    private const PHOTO_DIRECTORY = 'profiles';

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->safe()->except('profile');

        if ($request->hasFile('profile')) {
            $previous = $user->profile;
            $path = $request->file('profile')->store(self::PHOTO_DIRECTORY, 'public');
            $data['profile'] = Storage::disk('public')->url($path);

            if ($previous) {
                $oldPath = Str::after($previous, Storage::disk('public')->url(''));
                if ($oldPath !== $previous) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
        }

        $user->forceFill($data)->save();

        return response()->json(['user' => $user->fresh()]);
    }

    /** Ganti email login. Email baru belum terverifikasi dan verifikasi dikirim ulang. */
    public function updateEmail(UpdateEmailRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill([
            'email' => $request->validated('email'),
            'email_verified_at' => null,
        ])->save();

        SendVerifyEmail::dispatch($user);

        return response()->json([
            'message' => __('account.email_changed'),
            'user' => $user->fresh(),
        ]);
    }

    /** Daftar token login aktif milik user. Token yang sedang dipakai ditandai current. */
    public function sessions(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()->getKey();

        $sessions = $request->user()->tokens()
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (PersonalAccessToken $token) => [
                'id' => $token->getKey(),
                'ip_address' => $token->ip_address,
                'user_agent' => $token->user_agent,
                'created_at' => $token->created_at?->toIso8601String(),
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
                'current' => $token->getKey() === $currentId,
            ])
            ->values();

        return response()->json(['sessions' => $sessions]);
    }

    /** Cabut satu sesi. Sesi milik user lain tidak bisa dicabut (404). */
    public function revokeSession(Request $request, int $token): JsonResponse
    {
        $deleted = $request->user()->tokens()->whereKey($token)->delete();

        if ($deleted === 0) {
            return response()->json(['message' => __('account.session_not_found')], 404);
        }

        return response()->json(['message' => __('account.session_revoked')]);
    }

    /** Cabut semua sesi selain yang sedang dipakai. */
    public function revokeOtherSessions(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()->getKey();
        $request->user()->tokens()->whereKeyNot($currentId)->delete();

        return response()->json(['message' => __('account.other_sessions_revoked')]);
    }
}
