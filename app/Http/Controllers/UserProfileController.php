<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\UserProfilePhotoRequest;
use App\Http\Requests\UserProfileUpdateRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * The signed-in account's own profile.
 */
class UserProfileController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private UserService $users,
    ) {
    }

    /**
     * Return the signed-in account, including profile fields and role.
     *
     * @param Request $request Authenticated account of any kind, verified or not.
     * @return JsonResponse 200 with the account.
     */
    #[OpenApiResponse(200, 'The signed-in account with its name, email, role, birthday, gender and verification state.', type: 'array{message: string, data: UserResource}')]
    public function show(Request $request): JsonResponse
    {
        return $this->itemResponse($request, 'user.profile.retrieved', UserResource::make($request->user()));
    }

    /**
     * Replace the signed-in account's profile photo.
     *
     * @param UserProfilePhotoRequest $request Validated image upload.
     * @return JsonResponse 200 with the account and its new photo address.
     */
    #[OpenApiResponse(200, 'The photo was stored and the account now points to it.', type: 'array{message: string, data: UserResource}')]
    #[OpenApiResponse(422, 'The file is missing, not a jpg, png or webp image, or larger than 2 MB.', type: 'array{message: string, errors: array<string, array<int, string>>}')]
    #[OpenApiResponse(500, 'Server error; the previous photo is kept. Safe to retry.', type: 'array{message: string}')]
    public function photo(UserProfilePhotoRequest $request): JsonResponse
    {
        try {
            $user = $this->users->setProfilePhoto($request->user(), $request->file('image'));
        } catch (Throwable $e) {
            report($e);

            return $this->errorResponse('user.profile.photo_failed', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->itemResponse($request, 'user.profile.photo_updated', UserResource::make($user));
    }

    /**
     * Update the signed-in account's name, birthday or gender. Only the fields sent are changed.
     *
     * @param UserProfileUpdateRequest $request Validated profile changes.
     * @return JsonResponse 200 with the updated account.
     */
    #[OpenApiResponse(200, 'The profile was updated; the account is returned with the new values.', type: 'array{message: string, data: UserResource}')]
    #[OpenApiResponse(422, 'A field is invalid: the name is empty, the birthday is not a past date, or the gender is not male or female.', type: 'array{message: string, errors: array<string, array<int, string>>}')]
    public function update(UserProfileUpdateRequest $request): JsonResponse
    {
        $user = $this->users->updateProfile($request->user(), $request->validated());

        return $this->itemResponse($request, 'user.profile.updated', UserResource::make($user));
    }
}
