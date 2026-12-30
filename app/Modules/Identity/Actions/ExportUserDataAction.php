<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Documents\Models\Document;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\VehicleImport\Models\VehicleImport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class ExportUserDataAction
{
    public const DIRECTORY = 'exports';

    /**
     * Create a ZIP with one CSV per section plus the uploaded files. Returns its file name.
     */
    public function execute(User $user): string
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory(self::DIRECTORY);

        $filename = "user-data-{$user->id}-".now()->format('Y-m-d').'.zip';
        $zip = new ZipArchive;

        if ($zip->open($disk->path(self::DIRECTORY.'/'.$filename), ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear la copia de los datos.');
        }

        $ownedBy = fn (Builder $query) => $query->where('user_id', $user->id);
        $documents = Document::whereHas('vehicle.garage', $ownedBy)->with('vehicle')->get();
        $vehicles = Vehicle::whereHas('garage', $ownedBy)->get();

        $zip->addFromString('cuenta.csv', $this->csv(
            ['Nombre', 'Correo', 'Alta', 'Lectura de facturas con IA', 'Fecha del permiso de IA', 'Lectura de documentos con IA', 'Fecha del permiso de documentos con IA'],
            [[
                $user->name,
                $user->email,
                $user->created_at?->format('Y-m-d'),
                $user->hasAiInvoiceConsent() ? 'Sí' : 'No',
                $user->ai_invoice_consent_at?->toIso8601String(),
                $user->hasAiDocumentConsent() ? 'Sí' : 'No',
                $user->ai_document_consent_at?->toIso8601String(),
            ]],
        ));

        $followed = UserFollow::query()
            ->where('follower_id', $user->id)
            ->with('followed:id,name')
            ->latest('id')
            ->get()
            ->filter(fn (UserFollow $follow) => $follow->followed !== null);

        $zip->addFromString('siguiendo.csv', $this->csv(
            ['Nombre', 'Desde'],
            $followed->map(fn (UserFollow $follow) => [
                $follow->followed->shortName(),
                $follow->created_at?->format('Y-m-d'),
            ])->all(),
        ));

        $zip->addFromString('coches.csv', $this->csv(
            ['Matrícula', 'Marca', 'Modelo', 'Año', 'Combustible', 'Kilómetros'],
            $vehicles->map(fn (Vehicle $vehicle) => [
                $vehicle->plate, $vehicle->brand, $vehicle->model, $vehicle->year, $vehicle->fuel_type?->value, $vehicle->current_km,
            ])->all(),
        ));

        $zip->addFromString('piezas.csv', $this->csv(
            [
                'Matrícula', 'Aceite', 'Litros', 'Filtro de aceite', 'Filtro de aire', 'Filtro de habitáculo',
                'Filtro de combustible', 'Neumáticos delanteros', 'Neumáticos traseros', 'Presión delantera (bar)',
                'Presión trasera (bar)', 'Batería (Ah)', 'Arranque (A)', 'Escobillas', 'Notas',
            ],
            $vehicles->filter(fn (Vehicle $vehicle) => filled($vehicle->parts))->map(fn (Vehicle $vehicle) => [
                $vehicle->plate,
                $vehicle->parts['oil_spec'] ?? null,
                $vehicle->parts['oil_liters'] ?? null,
                $vehicle->parts['filter_oil'] ?? null,
                $vehicle->parts['filter_air'] ?? null,
                $vehicle->parts['filter_cabin'] ?? null,
                $vehicle->parts['filter_fuel'] ?? null,
                $vehicle->parts['tire_front'] ?? null,
                $vehicle->parts['tire_rear'] ?? null,
                $vehicle->parts['pressure_front'] ?? null,
                $vehicle->parts['pressure_rear'] ?? null,
                $vehicle->parts['battery_ah'] ?? null,
                $vehicle->parts['battery_cranking_amps'] ?? null,
                $vehicle->parts['wipers'] ?? null,
                $vehicle->parts['notes'] ?? null,
            ])->all(),
        ));

        $zip->addFromString('mantenimientos.csv', $this->csv(
            ['Matrícula', 'Tipo', 'Título', 'Fecha', 'Kilómetros', 'Coste'],
            MaintenanceEntry::whereHas('vehicle.garage', $ownedBy)->with('vehicle')->get()->map(fn (MaintenanceEntry $entry) => [
                $entry->vehicle->plate, $entry->type, $entry->title, $entry->service_date?->format('Y-m-d'), $entry->km_at_service, $entry->cost,
            ])->all(),
        ));

        $zip->addFromString('documentos.csv', $this->csv(
            ['Matrícula', 'Tipo', 'Título', 'Fecha', 'Caduca', 'Importe', 'Fichero'],
            $documents->map(fn (Document $document) => [
                $document->vehicle->plate, $document->type, $document->title, $document->document_date?->format('Y-m-d'),
                $document->expiry_date?->format('Y-m-d'), $document->amount, $this->nameInZip($document),
            ])->all(),
        ));

        foreach ($documents as $document) {
            if ($document->file_path && $disk->exists($document->file_path)) {
                $zip->addFile($disk->path($document->file_path), $this->nameInZip($document));
            }
        }

        $photos = MaintenancePhoto::whereHas('entry.vehicle.garage', $ownedBy)->with('entry.vehicle')->get();

        foreach ($photos as $photo) {
            if ($disk->exists($photo->file_path)) {
                $zip->addFile($disk->path($photo->file_path), "fotos-de-trabajos/{$photo->entry->vehicle->plate}-{$photo->entry->service_date->format('Y-m-d')}-{$photo->id}.jpg");
            }
        }

        $imports = VehicleImport::where('user_id', $user->id)->with('importDocuments')->get();

        $zip->addFromString('importaciones.csv', $this->csv(
            ['Marca', 'Modelo', 'Año', 'Bastidor', 'Matrícula de origen', 'Compra', 'Llegada', 'Paso'],
            $imports->map(fn (VehicleImport $import) => [
                $import->brand, $import->model, $import->year, $import->vin, $import->plate_original,
                $import->purchase_date?->format('Y-m-d'), $import->arrival_date?->format('Y-m-d'), $import->current_step->label(),
            ])->all(),
        ));

        foreach ($imports->flatMap->importDocuments as $document) {
            if ($disk->exists($document->file_path)) {
                $zip->addFile($disk->path($document->file_path), "importaciones/{$document->id}-".basename($document->file_path));
            }
        }

        $zip->close();

        return $filename;
    }

    private function nameInZip(Document $document): string
    {
        return "documentos/{$document->id}-".basename((string) $document->file_path);
    }

    /**
     * Semicolons and BOM so that Excel in Spanish opens it straight away.
     */
    private function csv(array $headings, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");

        foreach ([$headings, ...$rows] as $row) {
            fputcsv($handle, array_map($this->safeCell(...), $row), ';', '"', '');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Text starting with =, +, - or @ would run as a formula in a spreadsheet.
     */
    private function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value) ? "'".$value : $value;
    }
}
