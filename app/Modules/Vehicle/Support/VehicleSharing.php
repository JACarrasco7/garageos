<?php

namespace App\Modules\Vehicle\Support;

use App\Models\User;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleShareLink;
use Illuminate\Support\Carbon;

/**
 * Qué ve y cómo entra en un coche compartido quien no es su dueño.
 */
class VehicleSharing
{
    public static function memberFor(Vehicle $vehicle, ?User $user): ?VehicleMember
    {
        if (! $user) {
            return null;
        }

        return $vehicle->members()
            ->accepted()
            ->where('user_id', $user->id)
            ->where('invited_by', $vehicle->garage->user_id)
            ->first();
    }

    public static function accessFor(Vehicle $vehicle, ?User $user): ?ShareAccess
    {
        return self::memberFor($vehicle, $user)?->access();
    }

    public static function ownerPanel(Vehicle $vehicle): array
    {
        return $vehicle->members()
            ->with('user:id,name')
            ->latest('id')
            ->get()
            ->map(fn (VehicleMember $member) => [
                'id' => $member->id,
                'status' => match (true) {
                    $member->isAccepted() => 'accepted',
                    $member->isExpired() => 'expired',
                    default => 'pending',
                },
                'name' => $member->user?->shortName(),
                'expires_at' => $member->expires_at->toDateString(),
                'accepted_at' => $member->accepted_at?->toDateString(),
                'invite_url' => ! $member->isAccepted() && ! $member->isExpired()
                    ? route('shared.invites.show', $member->token)
                    : null,
                'permissions' => $member->permissions(),
            ])
            ->values()
            ->all();
    }

    public static function shareLinksPanel(Vehicle $vehicle): array
    {
        return $vehicle->shareLinks()
            ->active()
            ->withCount('visits')
            ->withMax('visits', 'visited_at')
            ->latest('id')
            ->get()
            ->map(fn (VehicleShareLink $link) => [
                'id' => $link->id,
                'name' => $link->name,
                'url' => route('public.vehicles.show', $link->token),
                'permissions' => SharePermissions::fromModel($link, false),
                'created_at' => $link->created_at?->toDateString(),
                'expires_at' => $link->expires_at?->toDateString(),
                'visits' => $link->visits_count,
                'last_visited_at' => $link->visits_max_visited_at ? Carbon::parse($link->visits_max_visited_at)->toIso8601String() : null,
            ])
            ->values()
            ->all();
    }

    public static function shareStats(Vehicle $vehicle): array
    {
        $stats = $vehicle->shareVisits()
            ->selectRaw('COUNT(*) as visits, MAX(visited_at) as last_visited_at')
            ->first();

        return [
            'visits' => (int) ($stats->visits ?? 0),
            'last_visited_at' => $stats?->last_visited_at ? Carbon::parse($stats->last_visited_at)->toIso8601String() : null,
        ];
    }

    public static function sharedWith(User $user): array
    {
        return VehicleMember::query()
            ->accepted()
            ->where('user_id', $user->id)
            ->with(['vehicle.garage.user:id,name'])
            ->latest('id')
            ->get()
            ->filter(fn (VehicleMember $member) => $member->vehicle
                && $member->invited_by === $member->vehicle->garage->user_id)
            ->map(function (VehicleMember $member) {
                $access = $member->access();
                $vehicle = $member->vehicle;

                return [
                    'id' => $vehicle->id,
                    'brand' => $vehicle->brand,
                    'model' => $vehicle->model,
                    'plate' => $access->can('private') ? $vehicle->plate : SharePermissions::maskPlate((string) $vehicle->plate),
                    'year' => $vehicle->year,
                    ...($access->can('km') ? ['current_km' => $vehicle->current_km] : []),
                    'owner' => $vehicle->garage->user?->shortName(),
                ];
            })
            ->values()
            ->all();
    }

    public static function inviteSummary(VehicleMember $member): array
    {
        $vehicle = $member->vehicle;

        return [
            'token' => $member->token,
            'vehicle' => [
                'brand' => $vehicle->brand,
                'model' => $vehicle->model,
                'year' => $vehicle->year,
            ],
            'owner' => $member->inviter?->shortName(),
            'expires_at' => $member->expires_at->toDateString(),
            'permissions' => $member->permissions(),
        ];
    }

    public static function guestVehicle(Vehicle $vehicle, ShareAccess $access, ?User $viewer = null): array
    {
        $vehicle->loadMissing(['garage.user:id,name']);
        $showPrivate = $access->can('private');
        $viewerId = $viewer ? (int) $viewer->id : null;

        $vehicleData = [
            'id' => $vehicle->id,
            'brand' => $vehicle->brand,
            'model' => $vehicle->model,
            'plate' => $showPrivate ? $vehicle->plate : SharePermissions::maskPlate((string) $vehicle->plate),
            'year' => $vehicle->year,
            'fuel_type' => $vehicle->fuel_type,
            'parts' => $vehicle->parts,
            'owner' => $vehicle->garage->user?->shortName(),
        ];

        if ($showPrivate) {
            $vehicleData['vin'] = $vehicle->vin;
        }

        if ($access->can('km')) {
            $vehicleData['current_km'] = $vehicle->current_km;
        }

        $data = ['vehicle' => $vehicleData];

        $itv = ItvPanel::shared($vehicle);
        if ($itv !== null) {
            $data['itv'] = $itv;
        }

        if ($access->can('history')) {
            $entries = $vehicle->maintenanceEntries()
                ->with(['document', 'photos:id,maintenance_entry_id', 'creator:id,name'])
                ->orderByDesc('service_date')
                ->orderByDesc('id')
                ->get();

            $data['entries'] = $entries
                ->map(function (MaintenanceEntry $entry) use ($vehicle, $access, $viewerId) {
                    $item = [
                        'id' => $entry->id,
                        'type' => $entry->type,
                        'title' => $entry->title,
                        'description' => $entry->description,
                        'service_date' => $entry->service_date->toDateString(),
                        ...($access->can('km') ? ['km_at_service' => $entry->km_at_service] : []),
                        'created_by_name' => $viewerId !== null && $entry->created_by === $viewerId
                            ? $entry->creator?->attributionName()
                            : null,
                    ];

                    if ($access->can('expenses')) {
                        $item['cost'] = $entry->cost;
                    }

                    if ($access->can('invoices') && $entry->hasInvoice()) {
                        $item['invoice_url'] = route('shared.vehicles.invoice', [$vehicle->id, $entry->id]);
                    }

                    if ($access->can('photos')) {
                        $item['photos'] = SharePayload::jobPhotoUrls($entry->photos, 'shared.vehicles.job-photo', $vehicle->id);
                    }

                    return $item;
                })
                ->values()
                ->all();
        }

        if ($access->can('photos')) {
            $data['photos'] = $vehicle->photos()
                ->whereNotIn('category', VehiclePhoto::PRIVATE_CATEGORIES)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn ($photo) => [
                    'id' => $photo->id,
                    'url' => route('shared.vehicles.photo', [$vehicle->id, $photo->id]),
                    'caption' => $photo->caption,
                    'category' => $photo->category,
                ])
                ->values()
                ->all();
        }

        if ($access->can('issues')) {
            $data['issues'] = SharePayload::issues($vehicle, $access, $viewerId);
        }

        if ($access->can('alerts')) {
            $data['alerts'] = SharePayload::alerts($vehicle);
        }

        if ($access->can('km')) {
            $timeline = KmTimeline::for($vehicle);
            $creators = User::whereIn('id', $timeline->readings->pluck('created_by')->filter()->unique()->values())
                ->get()
                ->keyBy('id');
            $data['kmTimeline'] = [
                'readings' => $timeline->readings->map(function (array $reading) use ($creators, $viewerId) {
                    $creatorId = $reading['created_by'] ?? null;

                    return [
                        'date' => $reading['date'],
                        'km' => $reading['km'],
                        'consistent' => $reading['consistent'],
                        'created_by_name' => $viewerId !== null && $creatorId === $viewerId
                            ? $creators->get($creatorId)?->attributionName()
                            : null,
                    ];
                })->values()->all(),
                'consistent' => $timeline->isConsistent(),
            ];
        }

        if ($access->can('documents') || $access->can('invoices')) {
            $data['documents'] = SharePayload::documents($vehicle, $access, 'shared.vehicles.document', $vehicle->id);
        }

        if ($access->can('expenses')) {
            $data['expenses'] = SharePayload::expenses($vehicle, $access);
        }

        $data['can'] = $access->actions();

        return $data;
    }
}
