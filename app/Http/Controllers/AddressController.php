<?php

namespace App\Http\Controllers;

use App\Http\Requests\Address\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class AddressController extends Controller
{
    public function __construct(private AddressService $addresses) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return AddressResource::collection($this->addresses->list($request->user()));
    }

    public function store(AddressRequest $request): JsonResponse
    {
        $address = $this->addresses->create($request->user(), $request->validated());

        return (new AddressResource($address))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(AddressRequest $request, Address $address): JsonResponse
    {
        Gate::authorize('manage', $address);

        return (new AddressResource($this->addresses->update($address, $request->validated())))->response();
    }

    public function setPrimary(Request $request, Address $address): JsonResponse
    {
        Gate::authorize('manage', $address);

        return (new AddressResource($this->addresses->setPrimary($address)))->response();
    }

    public function destroy(Request $request, Address $address): Response
    {
        Gate::authorize('manage', $address);
        $this->addresses->delete($address);

        return response()->noContent();
    }
}
