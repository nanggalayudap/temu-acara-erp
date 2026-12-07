<?php

namespace App\Modules\Notifications\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Tautan unduhan tidak valid atau sudah kedaluwarsa.');
        }

        $attachable = $attachment->attachable;
        if ($attachable !== null) {
            $this->authorize('view', $attachable);
        }

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }
}
