<?php

namespace App\Services;

use App\Enums\BusinessDocumentType;
use App\Enums\Role;
use App\Models\Business;
use App\Models\LicensingDocuments;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Pengajuan akun bengkel: user mendaftarkan bengkel, mengunggah dokumen legalitas,
 * lalu admin menyetujui atau menolak tiap dokumen. Setelah ketiganya disetujui,
 * bengkel disetujui dan role pemiliknya berubah menjadi business.owner.
 */
class BusinessApplicationService
{
    /** Folder privat untuk dokumen legalitas (disk "local", tidak bisa diakses publik). */
    public const DOCUMENT_DIRECTORY = 'licensing';

    public const DOCUMENT_DISK = 'local';

    public function __construct(private RegionService $regions) {}

    /**
     * Simpan pengajuan bengkel baru untuk user yang sudah terverifikasi.
     *
     * @param  array<string, mixed>  $data  Data pengajuan yang sudah divalidasi
     */
    public function submit(User $user, array $data): Business
    {
        if ($user->role !== Role::User) {
            throw new HttpException(403, __('business.already_business'));
        }

        if ($user->email_verified_at === null) {
            throw new HttpException(403, __('business.email_not_verified'));
        }

        if (Business::where('owner_id', $user->id)->exists()) {
            throw ValidationException::withMessages([
                'name' => [__('business.already_submitted')],
            ]);
        }

        $snapshot = $this->snapshot($data);

        return DB::transaction(fn () => Business::create([
            'owner_id' => $user->id,
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(6)),
            'name' => $data['name'],
            'description' => $data['description'],
            'province_code' => $data['province_code'],
            'regency_code' => $data['regency_code'],
            'district_code' => $data['district_code'],
            'snapshot_region' => $snapshot,
            'address' => $data['address'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'postal_code' => $data['postal_code'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'website' => $data['website'] ?? null,
        ]));
    }

    /**
     * Simpan dokumen legalitas. Unggahan baru tidak menghapus riwayat unggahan sebelumnya.
     */
    public function uploadDocument(Business $business, BusinessDocumentType $type, UploadedFile $file): LicensingDocuments
    {
        if ($business->licensing_approved_at !== null) {
            throw new HttpException(422, __('business.already_approved'));
        }

        $path = $file->store(self::DOCUMENT_DIRECTORY.'/'.$business->id, self::DOCUMENT_DISK);

        return LicensingDocuments::create([
            'uuid' => (string) Str::uuid(),
            'business_id' => $business->id,
            'type' => $type,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'status' => 'pending',
            'message_rejected' => '',
        ]);
    }

    /**
     * Setujui satu dokumen. Jika semua jenis dokumen sudah disetujui, bengkel ikut disetujui.
     */
    public function approveDocument(LicensingDocuments $document, User $admin): LicensingDocuments
    {
        $business = $document->business;

        if ($business->licensing_approved_at !== null) {
            throw new HttpException(422, __('business.already_approved'));
        }

        return DB::transaction(function () use ($document, $business, $admin) {
            $document->forceFill([
                'status' => 'approved',
                'message_rejected' => '',
                'admin_id' => $admin->id,
            ])->save();

            if ($this->allRequiredDocumentsApproved($business)) {
                $business->forceFill(['licensing_approved_at' => now()])->save();
                $business->owner->forceFill(['role' => Role::BusinessOwner])->save();

                Log::info('business.approved', ['business_id' => $business->id, 'admin_id' => $admin->id]);
            }

            Log::info('licensing_document.approved', ['document_id' => $document->id, 'admin_id' => $admin->id]);

            return $document->refresh();
        });
    }

    /**
     * Tolak satu dokumen dengan alasan. Bengkel tetap menunggu sampai dokumen diunggah ulang.
     */
    public function rejectDocument(LicensingDocuments $document, User $admin, string $message): LicensingDocuments
    {
        if ($document->business->licensing_approved_at !== null) {
            throw new HttpException(422, __('business.already_approved'));
        }

        $document->forceFill([
            'status' => 'rejected',
            'message_rejected' => $message,
            'admin_id' => $admin->id,
        ])->save();

        Log::info('licensing_document.rejected', ['document_id' => $document->id, 'admin_id' => $admin->id]);

        return $document->refresh();
    }

    private function allRequiredDocumentsApproved(Business $business): bool
    {
        $latest = $business->latestLicensingDocuments()->keyBy(fn ($document) => $document->type->value);

        return collect(BusinessDocumentType::cases())
            ->every(fn (BusinessDocumentType $type) => $latest->get($type->value)?->status === 'approved');
    }

    /**
     * Ambil nama provinsi, kabupaten, dan kecamatan dari Regions API.
     *
     * @return array<string, mixed>
     */
    private function snapshot(array $data): array
    {
        try {
            $snapshot = $this->regions->snapshot(
                $data['province_code'],
                $data['regency_code'],
                $data['district_code'],
                $data['postal_code'],
            );
        } catch (RuntimeException) {
            throw new HttpException(503, __('business.regions_unavailable'));
        }

        if ($snapshot === null) {
            throw ValidationException::withMessages([
                'district_code' => [__('business.region_not_found')],
            ]);
        }

        return $snapshot;
    }
}
