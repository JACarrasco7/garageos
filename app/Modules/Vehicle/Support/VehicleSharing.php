<?php

namespace App\Modules\Vehicle\Support;

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;

/**
 * Qué ve y cómo entra en un coche compartido quien no es su dueño.
 */
class VehicleSharing
{
    public static function isMember(Vehicle $vehicle, ?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $vehicle->members()
            ->accepted()
            ->where('user_id', $user->id)
            ->where('invited_by', $vehicle->garage->user_id)
            ->exists();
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
            ])
            ->values()
            ->all();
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
            ->map(fn (VehicleMember $member) => [
                'id' => $member->vehicle->id,
                'brand' => $member->vehicle->brand,
                'model' => $member->vehicle->model,
                'plate' => $member->vehicle->plate,
                'year' => $member->vehicle->year,
                'current_km' => $member->vehicle->current_km,
                'owner' => $member->vehicle->garage->user?->shortName(),
            ])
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
        ];
    }

    public static function guestVehicle(Vehicle $vehicle): array
    {
        $vehicle->loadMissing(['garage.user:id,name']);

        $timeline = KmTimeline::for($vehicle);

        return [
            'vehicle' => [
                'id' => $vehicle->id,
                'brand' => $vehicle->brand,
                'model' => $vehicle->model,
                'plate' => $vehicle->plate,
                'year' => $vehicle->year,
                'fuel_type' => $vehicle->fuel_type,
                'current_km' => $vehicle->current_km,
                'parts' => $vehicle->parts,
                'owner' => $vehicle->garage->user?->shortName(),
            ],
            'entries' => $vehicle->maintenanceEntries()
                ->orderByDesc('service_date')
                ->orderByDesc('id')
                ->get()
                ->map(fn (MaintenanceEntry $entry) => [
                    'id' => $entry->id,
                    'type' => $entry->type,
                    'title' => $entry->title,
                    'description' => $entry->description,
                    'service_date' => $entry->service_date->toDateString(),
                    'km_at_service' => $entry->km_at_service,
                ])
                ->values()
                ->all(),
            'issues' => $vehicle->issues()
                ->open()
                ->orderByDesc('reported_date')
                ->orderByDesc('id')
                ->get()
                ->map(fn (VehicleIssue $issue) => [
                    'id' => $issue->id,
                    'title' => $issue->title,
                    'description' => $issue->description,
                    'reported_date' => $issue->reported_date->toDateString(),
                    'km' => $issue->km,
                ])
                ->values()
                ->all(),
            'alerts' => $vehicle->alertRules()
                ->active()
                ->get()
                ->map(function (AlertRule $rule) use ($vehicle) {
                    $rule->setRelation('vehicle', $vehicle);

                    return ['id' => $rule->id, 'stage' => $rule->stage(), 'message' => $rule->message()];
                })
                ->filter(fn (array $alert) => $alert['stage'] !== null)
                ->values()
                ->all(),
            'kmTimeline' => [
                'readings' => $timeline->readings->map(fn (array $reading) => [
                    'date' => $reading['date'],
                    'km' => $reading['km'],
                    'consistent' => $reading['consistent'],
                ])->values()->all(),
                'consistent' => $timeline->isConsistent(),
            ],
        ];
    }
}
