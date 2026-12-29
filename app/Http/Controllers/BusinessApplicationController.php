<?php

namespace App\Http\Controllers;

use App\Enums\BusinessDocumentType;
use App\Http\Requests\Business\StoreBusinessApplicationRequest;
use App\Http\Requests\Business\StoreLicensingDocumentRequest;
use App\Http\Resources\BusinessApplicationResource;
use App\Models\Business;
use App\Services\BusinessApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class BusinessApplicationController extends Controller
{
    public function __construct(private BusinessApplicationService $applications) {}

    /** Pengajuan bengkel milik user yang sedang login, atau null jika belum ada. */
    public function index(Request $request): JsonResponse
    {
        $business = Business::with('owner')->where('owner_id', $request->user()->id)->first();

        return response()->json([
            'data' => $business ? (new BusinessApplicationResource($business))->resolve() : null,
        ]);
    }

    public function store(StoreBusinessApplicationRequest $request): JsonResponse
    {
        $business = $this->applications->submit($request->user(), $request->validated());

        return (new BusinessApplicationResource($business->load('owner')))
            ->response()
            ->setStatusCode(201);
    }

    public function uploadDocument(StoreLicensingDocumentRequest $request, Business $business): JsonResponse
    {
        if ($business->owner_id !== $request->user()->id) {
            throw new HttpException(404);
        }

        $this->applications->uploadDocument(
            $business,
            BusinessDocumentType::from($request->validated('type')),
            $request->file('file'),
        );

        return (new BusinessApplicationResource($business->fresh('owner')))->response();
    }
}
