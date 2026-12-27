<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\UserAddressStoreRequest;
use App\Http\Requests\UserAddressUpdateRequest;
use App\Http\Resources\UserAddressResource;
use App\Services\UserAddressService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * The shopper's saved delivery addresses, used as the checkout destination.
 */
class UserAddressController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private UserAddressService $addresses,
    ) {
    }

    /**
     * List the caller's addresses.
     *
     * @param Request $request Authenticated shopper.
     * @return JsonResponse 200 with every saved address, newest first.
     */
    #[OpenApiResponse(200, 'Every address saved on this account, newest first.', type: 'array{message: string, data: UserAddressResource[]}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot keep delivery addresses here.', type: 'array{message: string}')]
    public function index(Request $request): JsonResponse
    {
        return $this->itemResponse(
            $request,
            'marketplace.address.retrieved',
            UserAddressResource::collection($this->addresses->listFor($request->user()))->resolve($request),
        );
    }

    /**
     * Save a new address.
     *
     * @param UserAddressStoreRequest $request Validated label, region, address text and coordinates.
     * @return JsonResponse 201 with the stored address; 422 on validation; 500 on
     *         a persistence failure.
     */
    #[OpenApiResponse(201, 'Address saved.', type: 'array{message: string, data: UserAddressResource}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot keep delivery addresses here.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; nothing was saved. Safe to retry.', type: 'array{message: string}')]
    public function store(UserAddressStoreRequest $request): JsonResponse
    {
        try {
            $address = $this->addresses->create($request->user(), $request->validated());
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        return $this->itemResponse($request, 'marketplace.address.created', UserAddressResource::make($address), Response::HTTP_CREATED);
    }

    /**
     * Change a saved address.
     *
     * @param UserAddressUpdateRequest $request Any subset of the address fields.
     * @param int $address Address id from the path.
     * @return JsonResponse 200 with the updated address; 404 when it is not the
     *         caller's.
     */
    #[OpenApiResponse(200, 'Address updated.', type: 'array{message: string, data: UserAddressResource}')]
    #[OpenApiResponse(404, 'No such address exists on this account.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot keep delivery addresses here.', type: 'array{message: string}')]
    public function update(UserAddressUpdateRequest $request, int $address): JsonResponse
    {
        $found = $this->addresses->findOwned($request->user(), $address);

        if ($found === null) {
            return $this->errorResponse('marketplace.address.not_found', Response::HTTP_NOT_FOUND);
        }

        $saved = $this->addresses->update($found, $request->validated());

        return $this->itemResponse($request, 'marketplace.address.updated', UserAddressResource::make($saved));
    }

    /**
     * Delete a saved address.
     *
     * @param Request $request Authenticated shopper.
     * @param int $address Address id from the path.
     * @return JsonResponse 200 with a confirmation, or 404 when it is not the
     *         caller's.
     */
    #[OpenApiResponse(200, 'Address deleted.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such address exists on this account.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot keep delivery addresses here.', type: 'array{message: string}')]
    public function destroy(Request $request, int $address): JsonResponse
    {
        $found = $this->addresses->findOwned($request->user(), $address);

        if ($found === null) {
            return $this->errorResponse('marketplace.address.not_found', Response::HTTP_NOT_FOUND);
        }

        $this->addresses->delete($found);

        return $this->itemResponse($request, 'marketplace.address.deleted');
    }
}
