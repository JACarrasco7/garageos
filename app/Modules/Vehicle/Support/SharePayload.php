<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Documents\Models\Document;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Collection;

/**
 * Bloques de la ficha compartida que se enseñan igual desde una invitación y desde un enlace público.
 */
class SharePayload
{
    /** @return array<int, array<string, mixed>> */
    public static function issues(Vehicle $vehicle, ShareAccess $access, ?int $selfUserId = null): array
    {
        return $vehicle->issues()
            ->open()
            ->with('creator:id,name')
            ->orderByDesc('reported_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (VehicleIssue $issue) => [
                'id' => $issue->id,
                'title' => $issue->title,
                'description' => $issue->description,
                'reported_date' => $issue->reported_date->toDateString(),
                ...($access->can('km') ? ['km' => $issue->km] : []),
                ...($selfUserId !== null ? [
                    'created_by_name' => $issue->created_by === $selfUserId ? $issue->creator?->attributionName() : null,
                ] : []),
            ])
            ->values()
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    public static function alerts(Vehicle $vehicle): array
    {
        $vehicle->loadMissing('latestItvInspection');

        return $vehicle->alertRules()
            ->active()
            ->get()
            ->map(function (AlertRule $rule) use ($vehicle) {
                $rule->setRelation('vehicle', $vehicle);

                return ['id' => $rule->id, 'stage' => $rule->stage(), 'message' => $rule->message()];
            })
            ->filter(fn (array $alert) => $alert['stage'] !== null)
            ->values()
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    public static function documents(Vehicle $vehicle, ShareAccess $access, string $route, string|int $prefix): array
    {
        return $vehicle->documents()
            ->latest()
            ->get()
            ->filter(fn (Document $document) => $document->type === 'factura'
                ? $access->can('invoices')
                : $access->can('documents'))
            ->map(fn (Document $document) => [
                'id' => $document->id,
                'type' => $document->type,
                'title' => $document->title,
                'document_date' => $document->document_date?->toDateString(),
                'expiry_date' => $document->expiry_date?->toDateString(),
                'url' => route($route, [$prefix, $document->id]),
                ...($access->can('expenses') ? ['amount' => $document->amount] : []),
            ])
            ->values()
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    public static function expenses(Vehicle $vehicle, ShareAccess $access): array
    {
        return $vehicle->expenses()
            ->orderByDesc('spent_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($expense) => [
                'id' => $expense->id,
                'category' => $expense->category,
                'amount' => $expense->amount,
                'spent_at' => $expense->spent_at->toDateString(),
                ...($access->can('km') ? ['km' => $expense->km, 'litres' => $expense->litres] : []),
            ])
            ->values()
            ->all();
    }

    /** @return array<int, string> */
    public static function jobPhotoUrls(Collection $photos, string $route, string|int $prefix): array
    {
        return $photos
            ->map(fn ($photo) => route($route, [$prefix, $photo->id]))
            ->values()
            ->all();
    }
}
