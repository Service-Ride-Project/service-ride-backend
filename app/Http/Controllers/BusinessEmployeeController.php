<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\UserAccountRoleEnum;
use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Resources\EmployeeResource;
use App\Services\BusinessService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Staff roles inside a business: the caller's own role and the owner's view of the team.
 *
 * Both routes sit outside the business.staff guard on purpose: operations,
 * mechanic and driver members must be able to read their own role, which the
 * catalog guard refuses.
 */
class BusinessEmployeeController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private BusinessService $businesses,
    ) {
    }

    /**
     * Return the signed-in account's role in the business.
     *
     * @param Request $request Authenticated account; platform staff get a null role.
     * @param string $slug Business slug from the path.
     * @return JsonResponse 200 with the business and the caller's role; 404 unknown business; 403 not a member.
     */
    #[OpenApiResponse(200, 'The business and the signed-in account\'s role in it. The role is null for platform staff, who are not members.', type: 'array{message: string, data: array{business: array{slug: string, name: string}, role: string|null}}')]
    #[OpenApiResponse(403, 'The account is not a member of this business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business with that slug exists.', type: 'array{message: string}')]
    public function me(Request $request, string $slug): JsonResponse
    {
        $business = $this->businesses->findBySlug($slug);

        if ($business === null) {
            return $this->errorResponse('business.access.unknown', Response::HTTP_NOT_FOUND);
        }

        $user = $request->user();
        $role = null;

        if ($user->role !== UserAccountRoleEnum::SuperAdmin) {
            $membership = $this->businesses->membership($user, $business);

            if ($membership === null) {
                return $this->errorResponse('business.access.not_member', Response::HTTP_FORBIDDEN);
            }

            $role = $membership->role->wire();
        }

        return $this->itemResponse($request, 'business.employee.role_retrieved', [
            'business' => ['slug' => $business->slug, 'name' => $business->name],
            'role' => $role,
        ]);
    }

    /**
     * List the members of the business with their roles. Owner only; platform staff may also view it.
     *
     * @param Request $request Authenticated account.
     * @param string $slug Business slug from the path.
     * @return JsonResponse 200 with the members; 404 unknown business; 403 when the caller is not the owner.
     */
    #[OpenApiResponse(200, 'Every member of the business with the user and the role inside the business.', type: 'array{message: string, data: array<int, EmployeeResource>}')]
    #[OpenApiResponse(403, 'Only the business owner can view the team list.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business with that slug exists.', type: 'array{message: string}')]
    public function index(Request $request, string $slug): JsonResponse
    {
        $business = $this->businesses->findBySlug($slug);

        if ($business === null) {
            return $this->errorResponse('business.access.unknown', Response::HTTP_NOT_FOUND);
        }

        $user = $request->user();

        if ($user->role !== UserAccountRoleEnum::SuperAdmin) {
            $membership = $this->businesses->membership($user, $business);

            if ($membership === null || $membership->role !== EmployeeBusinessEnum::Owner) {
                return $this->errorResponse('business.employee.owner_only', Response::HTTP_FORBIDDEN);
            }
        }

        return $this->itemResponse($request, 'business.employee.listed', EmployeeResource::collection($this->businesses->employees($business)));
    }
}
