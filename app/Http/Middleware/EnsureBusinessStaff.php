<?php

namespace App\Http\Middleware;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\UserAccountRoleEnum;
use App\Services\BusinessService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Gates /api/business/{slug}/... routes to that business's stock staff.
 *
 * The route must carry a {slug} parameter. A Service Ride staff account
 * passes on any business (platform moderation) but the business is still
 * resolved, so an unknown slug answers 404 for every caller. On success the
 * resolved business and the caller's member role are attached to the request
 * as attributes so controllers do not query them again.
 */
class EnsureBusinessStaff
{
    /**
     * Member roles allowed to manage a business catalog.
     *
     * @var array<int, EmployeeBusinessEnum>
     */
    private const STAFF_ROLES = [EmployeeBusinessEnum::Owner, EmployeeBusinessEnum::Warehouse];

    public function __construct(
        private BusinessService $businesses,
    ) {
    }

    /**
     * Allow the request only for OWNER or WAREHOUSE members of the routed business.
     *
     * @param Request $request Request carrying the {slug} route parameter.
     * @param Closure(Request): (SymfonyResponse) $next Downstream handler.
     * @return SymfonyResponse 404 unknown slug, 403 non-member, 403 member
     *         without an allowed role, otherwise the next handler's response.
     */
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $business = $this->businesses->findBySlug((string) $request->route('slug'));
        if ($business === null) {
            return response()->json([
                'message' => __('business.access.unknown'),
            ], Response::HTTP_NOT_FOUND);
        }

        $user = $request->user();

        if ($user->role !== UserAccountRoleEnum::SuperAdmin) {
            $membership = $this->businesses->membership($user, $business);

            if ($membership === null) {
                return response()->json([
                    'message' => __('business.access.not_member'),
                ], Response::HTTP_FORBIDDEN);
            }

            if (! in_array($membership->role, self::STAFF_ROLES, true)) {
                return response()->json([
                    'message' => __('business.access.forbidden'),
                ], Response::HTTP_FORBIDDEN);
            }

            $request->attributes->set('business_role', $membership->role->wire());
        }

        $request->attributes->set('business', $business);

        return $next($request);
    }
}
