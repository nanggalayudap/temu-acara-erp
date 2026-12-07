<?php

namespace App\Modules\Notifications\Actions;

use App\Models\User;
use App\Modules\Notifications\Models\Attachment;
use App\Shared\Exceptions\DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UploadAttachmentAction
{
    private const ALLOWED_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    private const MAX_BYTES = 10 * 1024 * 1024; // 10 MB

    public function execute(Model $attachable, UploadedFile $file, User $uploader, string $folder = 'attachments'): Attachment
    {
        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new DomainException("Tipe file '{$mime}' tidak diizinkan. Gunakan PDF, JPG, PNG, WEBP, DOCX, atau XLSX.");
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw new DomainException('Ukuran file maksimal adalah 10 MB.');
        }

        $disk = config('filesystems.default', 'local');
        $path = $file->store("private/{$folder}", $disk);

        return DB::transaction(function () use ($attachable, $file, $uploader, $disk, $path, $mime): Attachment {
            return Attachment::query()->create([
                'attachable_type' => $attachable->getMorphClass(),
                'attachable_id' => (string) $attachable->getKey(),
                'uploaded_by' => $uploader->id,
                'disk' => $disk,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $mime,
                'size_bytes' => $file->getSize(),
                'is_private' => true,
            ]);
        });
    }
}
