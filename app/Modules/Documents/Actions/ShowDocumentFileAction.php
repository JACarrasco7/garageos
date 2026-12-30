<?php

namespace App\Modules\Documents\Actions;

use App\Modules\Documents\Models\Document;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ShowDocumentFileAction
{
    public function execute(Document $document): Response
    {
        $path = $document->file_path;

        abort_unless(filled($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
