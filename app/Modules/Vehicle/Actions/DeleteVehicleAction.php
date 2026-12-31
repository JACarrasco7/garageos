<?php

namespace App\Modules\Vehicle\Actions;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\Comment;
use App\Modules\Documents\Models\Document;
use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenanceInterval;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Marketplace\Models\MarketValue;
use App\Modules\Marketplace\Models\SaleReport;
use App\Modules\Vehicle\Models\KmHistory;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleShareLink;
use App\Modules\Vehicle\Models\VehicleShareVisit;
use App\Modules\Vehicle\Models\VehicleSpec;
use App\Modules\Vehicle\Models\VehicleTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Borra un coche de verdad: sus datos relacionados y los ficheros que había subido.
 */
class DeleteVehicleAction
{
    public function execute(Vehicle $vehicle): void
    {
        [$localPaths, $publicPaths] = $this->filesFor($vehicle);
        $vehicleId = $vehicle->id;

        DB::transaction(function () use ($vehicle, $vehicleId) {
            Comment::purgeFor(ClubCar::class, ClubCar::where('vehicle_id', $vehicleId)->pluck('id'));
            ClubCar::where('vehicle_id', $vehicleId)->delete();
            Notification::where('vehicle_id', $vehicleId)->delete();
            VehicleExpense::where('vehicle_id', $vehicleId)->delete();
            VehicleIssue::where('vehicle_id', $vehicleId)->delete();
            VehiclePhoto::where('vehicle_id', $vehicleId)->delete();
            MaintenancePhoto::whereHas('entry', fn ($query) => $query->where('vehicle_id', $vehicleId))->delete();
            MaintenanceEntry::where('vehicle_id', $vehicleId)->delete();
            Document::where('vehicle_id', $vehicleId)->delete();
            MaintenanceInterval::where('vehicle_id', $vehicleId)->delete();
            AlertRule::where('vehicle_id', $vehicleId)->delete();
            KmHistory::where('vehicle_id', $vehicleId)->delete();
            VehicleSpec::where('vehicle_id', $vehicleId)->delete();
            VehicleShareVisit::where('vehicle_id', $vehicleId)->delete();
            VehicleShareLink::where('vehicle_id', $vehicleId)->delete();
            VehicleMember::where('vehicle_id', $vehicleId)->delete();
            VehicleTransfer::where('vehicle_id', $vehicleId)->delete();
            SaleReport::where('vehicle_id', $vehicleId)->delete();
            MarketValue::where('vehicle_id', $vehicleId)->delete();
            DB::table('marketplace_listings')->where('vehicle_id', $vehicleId)->update(['vehicle_id' => null]);
            DB::table('workshop_quotes')->where('vehicle_id', $vehicleId)->update(['vehicle_id' => null]);
            DB::table('vehicle_imports')->where('vehicle_id', $vehicleId)->update(['vehicle_id' => null]);

            $vehicle->delete();
        });

        if ($localPaths !== []) {
            Storage::disk('local')->delete($localPaths);
        }

        if ($publicPaths !== []) {
            Storage::disk('public')->delete($publicPaths);
        }
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    private function filesFor(Vehicle $vehicle): array
    {
        $entryIds = MaintenanceEntry::where('vehicle_id', $vehicle->id)->pluck('id');
        $local = [
            ...Document::where('vehicle_id', $vehicle->id)->pluck('file_path')->all(),
            ...MaintenancePhoto::whereIn('maintenance_entry_id', $entryIds)->pluck('file_path')->all(),
            ...VehicleIssue::where('vehicle_id', $vehicle->id)->pluck('photo_path')->all(),
            ...SaleReport::where('vehicle_id', $vehicle->id)->pluck('pdf_path')->all(),
        ];
        $privatePhotos = [];
        $publicPhotos = [];

        foreach (VehiclePhoto::where('vehicle_id', $vehicle->id)->get(['file_path', 'category']) as $photo) {
            if (! $photo->file_path || str_starts_with($photo->file_path, 'http')) {
                continue;
            }

            $paths = [$photo->file_path, $photo->thumbnailPath()];

            if ($photo->isPrivate()) {
                $privatePhotos = [...$privatePhotos, ...$paths];
            } else {
                $publicPhotos = [...$publicPhotos, ...$paths];
            }
        }

        if ($vehicle->photo && ! str_starts_with($vehicle->photo, 'http')) {
            $publicPhotos[] = $vehicle->photo;
        }

        return [
            array_values(array_filter([...$local, ...$privatePhotos])),
            array_values(array_filter($publicPhotos)),
        ];
    }
}
