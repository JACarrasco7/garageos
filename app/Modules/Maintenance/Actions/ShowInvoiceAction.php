<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ShowInvoiceAction
{
    public function execute(MaintenanceEntry $entry): Response
    {
        abort_unless($entry->hasInvoice(), 404);

        $path = $entry->document->file_path;
        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // Los documentos subidos con MediaLibrary guardan una ruta absoluta.
        if (is_file($path)) {
            return response()->file($path, $headers);
        }

        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path), $headers);
    }
}
