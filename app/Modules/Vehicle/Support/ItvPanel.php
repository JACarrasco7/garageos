<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Support\ItvCalendar;
use App\Modules\Documents\Models\Document;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Support\ItvInspection;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Lo que enseña el apartado ITV de la ficha del coche: última inspección, próxima fecha,
 * días que quedan y el historial, con el estado en lenguaje claro.
 */
class ItvPanel
{
    public const STATUS_NO_DATA = 'sin_datos';

    public const STATUS_VALID = 'vigente';

    public const STATUS_SOON = 'caduca_pronto';

    public const STATUS_EXPIRED = 'caducada';

    public const STATUS_UNFAVORABLE = 'desfavorable';

    private const SOON_DAYS = 60;

    private const STATUS_LABELS = [
        self::STATUS_NO_DATA => 'Sin datos',
        self::STATUS_VALID => 'Vigente',
        self::STATUS_SOON => 'Caduca pronto',
        self::STATUS_EXPIRED => 'Caducada',
        self::STATUS_UNFAVORABLE => 'Desfavorable',
    ];

    public static function for(Vehicle $vehicle): array
    {
        $vehicle->loadMissing('garage');

        $entries = $vehicle->maintenanceEntries()
            ->where('type', 'itv')
            ->with(['document', 'creator:id,name'])
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->get();

        $documents = $vehicle->documents()
            ->where('type', 'itv')
            ->orderByDesc('document_date')
            ->orderByDesc('id')
            ->get();

        $history = self::history($entries, $documents, $vehicle);
        $latest = $history->first();
        $rule = AlertRule::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('type', 'itv')
            ->first();

        [$nextDate, $source] = self::nextDate($vehicle, $entries, $documents, $rule);
        $daysLeft = $nextDate !== null
            ? (int) today()->diffInDays(CarbonImmutable::parse($nextDate)->startOfDay(), false)
            : null;
        $status = self::status($latest, $nextDate, $daysLeft);
        $isTurismo = (bool) ($vehicle->itv_is_turismo ?? true);

        return [
            'status' => $status,
            'status_label' => self::STATUS_LABELS[$status],
            'last_inspection' => $latest,
            'next_date' => $nextDate,
            'next_source' => $source,
            'estimated' => $source === 'orientativa',
            'days_left' => $daysLeft,
            'second_visit_deadline' => ItvSchedule::deadlineForLatestInspection($vehicle),
            'history' => $history->all(),
            'is_turismo' => $isTurismo,
            'ask_date' => $nextDate === null,
            'rule' => $rule ? [
                'id' => $rule->id,
                'trigger_date' => $rule->trigger_date?->toDateString(),
                'advance_days' => $rule->advance_days,
                'advance_km' => $rule->advance_km,
                'is_active' => $rule->is_active,
            ] : null,
        ];
    }

    /**
     * Resumen para la página compartida y el informe: sin enlaces a documentos.
     */
    public static function shared(Vehicle $vehicle): ?array
    {
        if (! $vehicle->share_itv) {
            return null;
        }

        $panel = self::for($vehicle);
        $last = $panel['last_inspection'];

        return [
            'status' => $panel['status'],
            'status_label' => $panel['status_label'],
            'last_date' => $last['date'] ?? null,
            'last_result_label' => $last['result_label'] ?? null,
            'next_date' => $panel['next_date'],
            'estimated' => $panel['estimated'],
            'days_left' => $panel['days_left'],
            'second_visit_deadline' => $panel['second_visit_deadline'],
        ];
    }

    /**
     * @param  Collection<int, MaintenanceEntry>  $entries
     * @param  Collection<int, Document>  $documents
     * @return Collection<int, array<string, mixed>>
     */
    private static function history(Collection $entries, Collection $documents, Vehicle $vehicle): Collection
    {
        $linked = $entries->pluck('document_id')->filter()->all();
        $ownerId = (int) $vehicle->garage?->user_id;

        $fromEntries = $entries->map(fn (MaintenanceEntry $entry) => self::presentEntry($entry, $ownerId));
        $fromDocuments = $documents
            ->reject(fn (Document $document) => in_array($document->id, $linked, true))
            ->map(fn (Document $document) => self::presentDocument($document));

        return $fromEntries
            ->concat($fromDocuments)
            ->sortByDesc(fn (array $item) => ($item['date'] ?? '').'|'.str_pad((string) ($item['id'] ?? 0), 10, '0', STR_PAD_LEFT))
            ->values();
    }

    private static function presentEntry(MaintenanceEntry $entry, int $ownerId): array
    {
        $result = $entry->itv_result ? (ItvInspection::normalizeResult($entry->itv_result) ?? $entry->itv_result) : null;

        return [
            'key' => 'entry-'.$entry->id,
            'id' => $entry->id,
            'date' => $entry->service_date->toDateString(),
            'station' => $entry->itv_station,
            'km' => $entry->km_at_service ?: null,
            'result' => $result,
            'result_label' => ItvInspection::resultLabel($entry->itv_result),
            'defects' => ItvInspection::defectsBySeverity($entry->itv_defects),
            'created_by_name' => $entry->created_by && $entry->created_by !== $ownerId
                ? $entry->creator?->attributionName()
                : null,
            'document' => $entry->document ? [
                'id' => $entry->document->id,
                'title' => $entry->document->title,
                'url' => route('documents.file', $entry->document),
            ] : null,
            'next_date' => $entry->document?->type === 'itv' ? $entry->document->expiry_date?->toDateString() : null,
        ];
    }

    private static function presentDocument(Document $document): array
    {
        $data = is_array($document->parsed_data) ? ($document->parsed_data['datos'] ?? []) : [];
        $result = ItvInspection::normalizeResult($data['resultado'] ?? null);
        $flat = is_array($data['defectos'] ?? null) ? $data['defectos'] : [];

        return [
            'key' => 'doc-'.$document->id,
            'id' => null,
            'date' => $document->document_date?->toDateString() ?? $document->expiry_date?->toDateString(),
            'station' => $data['estacion'] ?? null,
            'km' => $document->km_at_time,
            'result' => $result,
            'result_label' => ItvInspection::resultLabel($result),
            'defects' => ItvInspection::defectsBySeverity(ItvInspection::defectsFromFlat($flat, $result)),
            'document' => [
                'id' => $document->id,
                'title' => $document->title,
                'url' => route('documents.file', $document),
            ],
            'next_date' => $document->expiry_date?->toDateString(),
        ];
    }

    /**
     * @param  Collection<int, MaintenanceEntry>  $entries
     * @param  Collection<int, Document>  $documents
     * @return array{0: ?string, 1: ?string}
     */
    private static function nextDate(Vehicle $vehicle, Collection $entries, Collection $documents, ?AlertRule $rule): array
    {
        $latestEntry = $entries->first();

        // El aviso de ITV es la única fecha editable: manda sobre documentos y estimaciones.
        if ($rule?->trigger_date) {
            $ruleDate = $rule->trigger_date->toDateString();
            $fromDocument = $documents->contains(fn (Document $document) => $document->expiry_date?->toDateString() === $ruleDate)
                || $latestEntry?->document?->expiry_date?->toDateString() === $ruleDate;

            return [$ruleDate, $fromDocument ? 'documento' : 'manual'];
        }

        $latestEntryDocument = $latestEntry?->document;

        if ($latestEntryDocument && $latestEntryDocument->type === 'itv' && $latestEntryDocument->expiry_date) {
            return [$latestEntryDocument->expiry_date->toDateString(), 'documento'];
        }

        $otherDocument = $documents->first(function (Document $document) use ($latestEntry) {
            if (! $document->expiry_date) {
                return false;
            }

            return $latestEntry === null
                || $document->document_date === null
                || $document->document_date->greaterThanOrEqualTo($latestEntry->service_date);
        });

        if ($otherDocument) {
            return [$otherDocument->expiry_date->toDateString(), 'documento'];
        }

        if ($rule?->trigger_date) {
            return [$rule->trigger_date->toDateString(), 'manual'];
        }

        $isTurismo = (bool) ($vehicle->itv_is_turismo ?? true);

        if ($isTurismo && $vehicle->registration_date) {
            return [
                ItvCalendar::next($vehicle->registration_date, $latestEntry?->service_date)->toDateString(),
                'orientativa',
            ];
        }

        return [null, null];
    }

    private static function status(?array $latest, ?string $nextDate, ?int $daysLeft): string
    {
        if ($latest === null && $nextDate === null) {
            return self::STATUS_NO_DATA;
        }

        if ($latest !== null && ItvInspection::isUnfavorable($latest['result'] ?? null)) {
            return self::STATUS_UNFAVORABLE;
        }

        if ($daysLeft !== null && $daysLeft < 0) {
            return self::STATUS_EXPIRED;
        }

        if ($daysLeft !== null && $daysLeft <= self::SOON_DAYS) {
            return self::STATUS_SOON;
        }

        return self::STATUS_VALID;
    }
}
