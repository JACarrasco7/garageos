<?php

namespace App\Modules\Maintenance\Actions;

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Documents\Models\Document;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Support\ItvInspection;
use App\Modules\Vehicle\Events\KmUpdated;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\ItvSchedule;
use App\Support\PhotoStore;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Guarda una inspección de ITV en el historial del coche, sin duplicar la misma fecha,
 * y pone la próxima fecha en el aviso de la ITV.
 */
class RecordItvInspectionAction
{
    /**
     * @param  array{service_date: string, km?: ?int, station?: ?string, result?: ?string, defects?: array<int, array{tipo: string, texto: string}>, next_date?: ?string}  $data
     */
    public function execute(Vehicle $vehicle, array $data, ?Document $document = null, ?UploadedFile $file = null, ?User $author = null): MaintenanceEntry
    {
        $serviceDate = CarbonImmutable::parse($data['service_date'])->toDateString();
        $nextDate = filled($data['next_date'] ?? null) ? CarbonImmutable::parse($data['next_date'])->toDateString() : null;
        $oldKm = $vehicle->current_km;
        $wasCreated = false;

        try {
            $entry = DB::transaction(function () use ($vehicle, $data, $document, $file, $serviceDate, $nextDate, $author, &$wasCreated) {
                if ($file && $document === null) {
                    $document = $this->storeDocument($vehicle, $file, $serviceDate, $data, $nextDate);
                }

                $entry = MaintenanceEntry::query()
                    ->where('vehicle_id', $vehicle->id)
                    ->where('type', 'itv')
                    ->whereDate('service_date', $serviceDate)
                    ->first();

                $result = $this->result($data['result'] ?? null);
                $defects = $data['defects'] ?? [];
                $km = isset($data['km']) && $data['km'] !== null ? (int) $data['km'] : null;

                if ($entry === null) {
                    $entry = new MaintenanceEntry([
                        'vehicle_id' => $vehicle->id,
                        'created_by' => $author?->id,
                        'document_id' => $document?->id,
                        'type' => 'itv',
                        'title' => 'ITV '.CarbonImmutable::parse($serviceDate)->format('d/m/Y'),
                        'description' => null,
                        'km_at_service' => $km,
                        'service_date' => $serviceDate,
                        'itv_station' => filled($data['station'] ?? null) ? Str::limit(trim((string) $data['station']), 150, '') : null,
                        'itv_result' => $result,
                        'itv_defects' => $defects !== [] ? $defects : null,
                    ]);
                    $wasCreated = true;
                } else {
                    $entry->fill([
                        'document_id' => $entry->document_id ?? $document?->id,
                        'km_at_service' => $entry->km_at_service ?: $km,
                        'itv_station' => $entry->itv_station ?? (filled($data['station'] ?? null) ? Str::limit(trim((string) $data['station']), 150, '') : null),
                        'itv_result' => $entry->itv_result ?? $result,
                        'itv_defects' => $entry->itv_defects ?? ($defects !== [] ? $defects : null),
                    ]);
                }

                $entry->save();

                $this->syncAlert($vehicle, $entry, $document, $data['next_date'] ?? null, $nextDate, $wasCreated);

                return $entry;
            });
        } catch (\Throwable $e) {
            if (isset($document) && $document && $wasCreated === false && $file) {
                // El documento recién guardado no debe quedar suelto si falla la entrada.
                $document->delete();
            }

            throw $e;
        }

        if ($wasCreated && $entry->km_at_service !== null && $entry->km_at_service > $vehicle->current_km) {
            $vehicle->update(['current_km' => $entry->km_at_service]);
            KmUpdated::dispatch($vehicle, $oldKm, $vehicle->current_km);
        }

        return $entry->load('document');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function storeDocument(Vehicle $vehicle, UploadedFile $file, string $serviceDate, array $data, ?string $nextDate): Document
    {
        $path = PhotoStore::storeDocument($file, "documents/{$vehicle->id}");

        try {
            return $vehicle->documents()->create([
                'type' => 'itv',
                'title' => 'Informe ITV '.$serviceDate,
                'file_path' => $path,
                'file_size' => Storage::disk('local')->size($path),
                'mime_type' => Storage::disk('local')->mimeType($path),
                'km_at_time' => isset($data['km']) && $data['km'] !== null ? (int) $data['km'] : null,
                'document_date' => $serviceDate,
                'expiry_date' => $nextDate,
                'parsed_data' => ['origen' => 'manual', 'datos' => []],
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);

            throw $e;
        }
    }

    private function result(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return ItvInspection::normalizeResult($value) ?? Str::limit(trim($value), 30, '');
    }

    private function syncAlert(
        Vehicle $vehicle,
        MaintenanceEntry $entry,
        ?Document $document,
        ?string $requestedNextDate,
        ?string $nextDate,
        bool $wasCreated,
    ): void {
        $latest = MaintenanceEntry::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('type', 'itv')
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->first();

        if (! $latest || $latest->id !== $entry->id) {
            return;
        }

        $documentNext = $document && $document->type === 'itv' && $document->expiry_date
            ? $document->expiry_date->toDateString()
            : null;
        $effectiveNext = $documentNext ?? $nextDate ?? (filled($requestedNextDate) ? CarbonImmutable::parse($requestedNextDate)->toDateString() : null);

        if ($effectiveNext === null) {
            $effectiveNext = ItvInspection::isUnfavorable($entry->itv_result)
                ? ItvSchedule::secondVisitDeadline($entry->service_date->toDateString(), $entry->itv_result)
                : ItvSchedule::nextAfter($vehicle, $entry->service_date);
        }

        if (! $wasCreated && $effectiveNext === null) {
            return;
        }

        $rule = AlertRule::firstOrCreate(
            ['vehicle_id' => $vehicle->id, 'type' => 'itv'],
            ['advance_days' => 30, 'advance_km' => 1000, 'is_active' => true],
        );

        $rule->fill(['trigger_date' => $effectiveNext])->save();
        $rule->forceFill(['last_triggered' => null])->save();
    }
}
