<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\UserProfileUpdateRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
