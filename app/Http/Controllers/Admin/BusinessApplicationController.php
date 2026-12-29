<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\RejectLicensingDocumentRequest;
use App\Http\Resources\BusinessApplicationResource;
use App\Models\Business;
use App\Models\LicensingDocuments;
use App\Services\BusinessApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class BusinessApplicationController extends Controller
{
    public function __construct(private BusinessApplicationService $applications) {}

    /** Daftar pengajuan. Default hanya yang belum disetujui. */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status', 'pending');

        $query = Business::with('owner')->latest('id');
        $status === 'approved'
            ? $query->whereNotNull('licensing_approved_at')
            : $query->whereNull('licensing_approved_at');

        return BusinessApplicationResource::collection($query->paginate(20))->response();
    }

    public function show(Business $business): JsonResponse
    {
        return (new BusinessApplicationResource($business->load('owner')))->response();
    }

    /** Unduh dokumen. Setiap unduhan dicatat tanpa isi file. */
    public function download(Request $request, LicensingDocuments $document): Response
    {
        Log::info('licensing_document.downloaded', [
            'document_id' => $document->id,
            'business_id' => $document->business_id,
            'admin_id' => $request->user()->id,
        ]);

        return Storage::disk(BusinessApplicationService::DOCUMENT_DISK)
            ->response($document->path, $document->original_name ?? 'dokumen.pdf');
    }

    public function approve(Request $request, LicensingDocuments $document): JsonResponse
    {
        $document = $this->applications->approveDocument($document, $request->user());

        return (new BusinessApplicationResource($document->business->load('owner')))->response();
    }

    public function reject(RejectLicensingDocumentRequest $request, LicensingDocuments $document): JsonResponse
    {
        $document = $this->applications->rejectDocument($document, $request->user(), $request->validated('message'));

        return (new BusinessApplicationResource($document->business->load('owner')))->response();
    }
}
