<?php

namespace App\Services;

use App\Enums\UploadKindEnum;
use App\Models\UploadList;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Exclusive owner of the UploadList table. Every stored file the platform keeps
 * goes through store(), so the register always matches what is on disk.
 */
class UploadService
{
    /**
     * Write a file to a disk and register it in the upload list.
     *
     * @param UploadKindEnum $kind What the file is.
     * @param string $disk Storage disk name from config/filesystems.php.
     * @param string $path Relative path on that disk; must not exist yet.
     * @param string $contents Raw file bytes.
     * @param string $mimeType MIME type, e.g. application/pdf.
     * @param string $originalName Name the file had when it was uploaded or generated.
     * @param int|null $uploaderId Account that uploaded the file, null for system output.
     * @param Model|null $uploadable Record the file belongs to, null when none.
     * @return UploadList The registered row.
     * @throws \Illuminate\Database\QueryException When the disk path is already registered;
     *         the file just written is removed before the exception propagates.
     * @throws Throwable When the disk write fails.
     */
    public function store(
        UploadKindEnum $kind,
        string $disk,
        string $path,
        string $contents,
        string $mimeType,
        string $originalName,
        ?int $uploaderId,
        ?Model $uploadable,
    ): UploadList {
        Storage::disk($disk)->put($path, $contents);

        try {
            return UploadList::create([
                'kind' => $kind,
                'disk' => $disk,
                'path' => $path,
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'size_bytes' => strlen($contents),
                'uploaded_by_user_id' => $uploaderId,
                'uploadable_type' => $uploadable?->getMorphClass(),
                'uploadable_id' => $uploadable?->getKey(),
            ]);
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);

            throw $e;
        }
    }

    /**
     * Remove a registered file from its disk and drop its register row.
     *
     * @param UploadList $entry Row to remove.
     * @return void
     */
    public function delete(UploadList $entry): void
    {
        Storage::disk($entry->disk)->delete($entry->path);
        $entry->delete();
    }

    /**
     * The registered file of one kind that belongs to a record, if any.
     *
     * @param UploadKindEnum $kind File kind to look for.
     * @param Model $uploadable Owning record.
     * @return UploadList|null The earliest matching row, or null when none exists.
     */
    public function findFor(UploadKindEnum $kind, Model $uploadable): ?UploadList
    {
        return UploadList::query()
            ->where('kind', $kind)
            ->where('uploadable_type', $uploadable->getMorphClass())
            ->where('uploadable_id', $uploadable->getKey())
            ->orderBy('id')
            ->first();
    }
}
