<?php

namespace App\Modules\Documents\Actions;

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Documents\Support\DocumentDataSanitizer;
use App\Modules\Documents\Support\FichaSpecMapper;
use App\Modules\Maintenance\Actions\RecordItvInspectionAction;
use App\Modules\Maintenance\Support\ItvInspection;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\VehicleFieldChecker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreReviewedDocumentAction
{
    public function __construct(
        private UploadDocumentAction $upload,
        private DocumentDataSanitizer $sanitizer,
        private FichaSpecMapper $mapper,
        private VehicleFieldChecker $checker,
        private RecordItvInspectionAction $itv,
    ) {}

    /**
     * @param  array<string, mixed>  $rawData
     * @param  array<int, string>  $confirmed
     * @return array{document: Document, specs_applied: bool, avisos: array<int, string>}
     */
    public function execute(
        Vehicle $vehicle,
        string $type,
        array $rawData,
        UploadedFile $file,
        ?string $title = null,
        bool $applyToVehicle = true,
        array $confirmed = [],
        ?User $author = null,
    ): array {
        $data = $this->sanitizer->sanitize($type, $rawData);
        $warnings = $type === 'ficha' ? $this->mapper->identityWarnings($data, $vehicle) : [];
        $fields = $type === 'ficha' ? $this->checker->check($rawData, $vehicle) : [];
        $this->ensureFieldsValid($fields, $confirmed);

        $date = $type === 'itv' || $type === 'factura' ? ($data['fecha'] ?? null) : null;
        $identityMismatch = $fields !== [] && collect($fields)->contains(fn (array $result) => ($result['identidad'] ?? false) === true);

        $document = $this->upload->execute($vehicle, [
            'type' => $type,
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
                'campos' => $fields,
            ],
        ], $file);

        $applied = false;

        if ($type === 'ficha' && $applyToVehicle && $warnings === [] && ! $identityMismatch) {
            $specs = $this->mapper->specs($data);

            if ($specs !== []) {
                $vehicle->specs()->updateOrCreate([], $specs);
                $applied = true;
            }

            if (filled($data['fecha_matriculacion'] ?? null) && $vehicle->registration_date === null) {
                $vehicle->update(['registration_date' => $data['fecha_matriculacion']]);
            }
        }

        if ($type === 'itv') {
            $this->recordItv($vehicle, $document, $rawData, $data, $author);
        }

        if ($type === 'ficha' && $warnings === [] && ! $identityMismatch) {
            $this->recordFichaInspections($vehicle, $document, $data, $author);
        }

        return [
            'document' => $document,
            'specs_applied' => $applied,
            'avisos' => $warnings,
        ];
    }

    /**
     * Lo no válido se corrige o se vacía; lo dudoso no se guarda sin confirmarlo.
     *
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<int, string>  $confirmed
     */
    private function ensureFieldsValid(array $fields, array $confirmed): void
    {
        $errors = [];

        foreach ($fields as $field => $result) {
            $estado = $result['estado'] ?? VehicleFieldChecker::OK;

            if ($estado === VehicleFieldChecker::OK || ($result['identidad'] ?? false) === true) {
                continue;
            }

            if ($estado === VehicleFieldChecker::DUDOSO && in_array($field, $confirmed, true)) {
                continue;
            }

            $message = (string) ($result['motivo'] ?? 'Revisa este dato.');

            if ($estado === VehicleFieldChecker::DUDOSO) {
                $message .= ' Si es correcto, confírmalo.';
            }

            $errors[$field] = [$message];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  array<string, mixed>  $rawData
     * @param  array<string, mixed>  $data
     */
    private function recordItv(Vehicle $vehicle, Document $document, array $rawData, array $data, ?User $author = null): void
    {
        if (! filled($data['fecha'] ?? null)) {
            return;
        }

        $light = is_array($rawData['defectos_leves'] ?? null) ? $rawData['defectos_leves'] : null;
        $serious = is_array($rawData['defectos_graves'] ?? null) ? $rawData['defectos_graves'] : null;
        $flat = is_array($data['defectos'] ?? null) ? $data['defectos'] : [];
        $result = $data['resultado'] ?? null;

        $defects = $light !== null || $serious !== null
            ? ItvInspection::defectsFromLines($light ?? [], $serious ?? [])
            : ItvInspection::defectsFromFlat($flat, $result);

        $this->itv->execute($vehicle, [
            'service_date' => $data['fecha'],
            'km' => $data['km'] ?? null,
            'station' => $data['estacion'] ?? null,
            'result' => $result,
            'defects' => $defects,
            'next_date' => $data['proxima'] ?? null,
        ], $document, null, $author);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function recordFichaInspections(Vehicle $vehicle, Document $document, array $data, ?User $author = null): void
    {
        $inspections = is_array($data['inspecciones'] ?? null) ? $data['inspecciones'] : [];

        collect($inspections)
            ->filter(fn ($inspection) => is_array($inspection) && filled($inspection['fecha'] ?? null))
            ->sortBy(fn (array $inspection) => $inspection['fecha'])
            ->each(function (array $inspection) use ($vehicle, $document, $author): void {
                $this->itv->execute($vehicle, [
                    'service_date' => $inspection['fecha'],
                    'km' => null,
                    'station' => null,
                    'result' => $inspection['resultado'] ?? null,
                    'defects' => [],
                    'next_date' => $inspection['validez'] ?? null,
                ], $document, null, $author);
            });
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
