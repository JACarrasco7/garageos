<?php

namespace App\Modules\Documents\Actions;

use App\Modules\Documents\Events\DocumentUploaded;
use App\Modules\Documents\Models\Document;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class UploadDocumentAction
{
    /**
     * Store the file on the private disk and create the document record.
     *
     * @throws Throwable
     */
    public function execute(Vehicle $vehicle, array $data, UploadedFile $file): Document
    {
        $path = $file->store("documents/{$vehicle->id}", 'local');

        if ($path === false) {
            throw new RuntimeException('No se pudo guardar el documento.');
        }

        try {
            $document = DB::transaction(fn () => Document::create([
                'vehicle_id' => $vehicle->id,
                'type' => $data['type'],
                'title' => $data['title'] ?? $file->getClientOriginalName(),
                'file_path' => $path,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'km_at_time' => $data['km_at_time'] ?? $vehicle->current_km,
                'document_date' => $data['document_date'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'amount' => $data['amount'] ?? null,
                'parsed_data' => $data['parsed_data'] ?? [],
            ]));
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);

            throw $e;
        }

        event(new DocumentUploaded($document));

        return $document;
    }
}
