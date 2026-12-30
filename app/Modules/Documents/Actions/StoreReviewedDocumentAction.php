<?php

namespace App\Modules\Documents\Actions;

use App\Modules\Documents\Models\Document;
use App\Modules\Documents\Support\DocumentDataSanitizer;
use App\Modules\Documents\Support\FichaSpecMapper;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class StoreReviewedDocumentAction
{
    public function __construct(
        private UploadDocumentAction $upload,
        private DocumentDataSanitizer $sanitizer,
        private FichaSpecMapper $mapper,
    ) {}

    /**
     * @param  array<string, mixed>  $rawData
     * @return array{document: Document, specs_applied: bool, avisos: array<int, string>}
     */
    public function execute(Vehicle $vehicle, string $type, array $rawData, UploadedFile $file, ?string $title = null, bool $applyToVehicle = true): array
    {
        $data = $this->sanitizer->sanitize($type, $rawData);
        $warnings = $type === 'ficha' ? $this->mapper->identityWarnings($data, $vehicle) : [];
        $documentType = $type;
        $date = $type === 'itv' || $type === 'factura' ? ($data['fecha'] ?? null) : null;

        $document = $this->upload->execute($vehicle, [
            'type' => $documentType,
            'title' => $title ?: $this->title($type, $data),
            'document_date' => $date,
            'expiry_date' => $type === 'itv' ? ($data['proxima'] ?? null) : null,
            'amount' => $type === 'factura' ? ($data['importe'] ?? null) : null,
            'km_at_time' => in_array($type, ['factura', 'itv'], true) ? ($data['km'] ?? null) : null,
            'parsed_data' => [
                'tipo' => $type,
                'datos' => $data,
                'origen' => 'ia',
                'avisos' => $warnings,
            ],
        ], $file);

        $applied = false;

        if ($type === 'ficha' && $applyToVehicle && $warnings === []) {
            $specs = $this->mapper->specs($data);

            if ($specs !== []) {
                $vehicle->specs()->updateOrCreate([], $specs);
                $applied = true;
            }
        }

        return [
            'document' => $document,
            'specs_applied' => $applied,
            'avisos' => $warnings,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function title(string $type, array $data): string
    {
        $title = match ($type) {
            'ficha' => trim('Ficha técnica '.($data['marca'] ?? '').' '.($data['modelo'] ?? '')),
            'itv' => trim('Informe ITV '.($data['fecha'] ?? '')),
            default => trim('Factura '.($data['taller'] ?? ($data['fecha'] ?? ''))),
        };

        return Str::limit($title !== '' ? $title : 'Documento', 150, '');
    }
}
