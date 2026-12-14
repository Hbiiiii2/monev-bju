<?php

declare(strict_types=1);

namespace App\Services\Evidence;

use App\Models\EvidenceAttachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function str_starts_with;

class EvidenceAttachmentService {
    /**
     * Store uploaded evidence files privately on the local disk and attach them polymorphically.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function storeMany(Model $owner, array $files, string $directory): void {
        if ($files === []) {
            return;
        }

        $nextPosition = (int) EvidenceAttachment::query()
            ->where('attachable_type', $owner::class)
            ->where('attachable_id', $owner->getKey())
            ->max('position');

        foreach ($files as $file) {
            $path = Storage::disk('local')->putFile($directory, $file);
            if ($path === false) {
                continue;
            }

            $nextPosition++;
            EvidenceAttachment::create([
                'attachable_type' => $owner::class,
                'attachable_id' => $owner->getKey(),
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => (int) ($file->getSize() ?: 0),
                'position' => $nextPosition,
            ]);
        }
    }

    /**
     * Delete specific attachment rows owned by `$owner` and remove their private files.
     *
     * @param  array<int, int>  $attachmentIds
     */
    public function deleteByIds(Model $owner, array $attachmentIds): void {
        if ($attachmentIds === []) {
            return;
        }

        $attachments = EvidenceAttachment::query()
            ->where('attachable_type', $owner::class)
            ->where('attachable_id', $owner->getKey())
            ->whereIn('id', $attachmentIds)
            ->get();

        foreach ($attachments as $attachment) {
            if (Storage::disk('local')->exists($attachment->file_path)) {
                Storage::disk('local')->delete($attachment->file_path);
            }
            $attachment->delete();
        }
    }

    /**
     * @param  iterable<int, EvidenceAttachment>  $attachments
     * @return list<array{id: int, file_name: string, mime_type: string|null, file_size: int, is_image: bool, url: string}>
     */
    public static function serializeCollection(iterable $attachments): array {
        $items = [];

        foreach ($attachments as $attachment) {
            $items[] = [
                'id' => $attachment->id,
                'file_name' => $attachment->file_name,
                'mime_type' => $attachment->mime_type,
                'file_size' => $attachment->file_size,
                'is_image' => str_starts_with((string) $attachment->mime_type, 'image/'),
                'url' => route('evidences.attachments.download', ['evidenceAttachment' => $attachment->id]),
            ];
        }

        return $items;
    }
}
