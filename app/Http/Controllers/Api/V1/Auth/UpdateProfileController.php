<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

class UpdateProfileController extends Controller
{
    /**
     * Update the authenticated account profile.
     */
    public function __invoke(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->forceFill($request->safe()->only(['name', 'phone_number']))->save();

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'data' => [
                'user' => new UserResource($user->refresh()),
            ],
        ]);
    }
}
