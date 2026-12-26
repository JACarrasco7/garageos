<?php

namespace App\Modules\Vehicle\Actions;

use App\Modules\Vehicle\Events\VehicleRegistered;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\VehicleDataOrigin;
use App\Support\PhotoStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RegisterVehicleAction
{
    /**
     * Register a new vehicle with its specifications.
     *
     * @throws \Exception
     */
    public function execute(array $data): Vehicle
    {
        return DB::transaction(function () use ($data) {
            $vehicle = Vehicle::create([
                'garage_id' => $data['garage_id'],
                'plate' => $data['plate'],
                'vin' => $data['vin'] ?? null,
                'brand' => $data['brand'],
                'model' => $data['model'],
                'generation' => $data['generation'] ?? null,
                'commercial_name' => $data['commercial_name'] ?? null,
                'year' => $data['year'] ?? null,
                'registration_date' => $data['registration_date'] ?? null,
                'fuel_type' => $data['fuel_type'],
                'eco_label' => $data['eco_label'] ?? null,
                'emissions_co2' => $data['emissions_co2'] ?? null,
                'official_consumption' => $data['official_consumption'] ?? null,
                'color' => $data['color'] ?? null,
                'current_km' => $data['current_km'] ?? 0,
                'purchase_date' => $data['purchase_date'] ?? null,
                'purchase_price' => $data['purchase_price'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'data_origin' => VehicleDataOrigin::forStore($data, $data['data_origin'] ?? []),
            ]);

            $specs = array_filter($data['specs'] ?? [], fn ($value) => $value !== null);

            if ($specs !== []) {
                $vehicle->specs()->create($specs);
            }

            if (($data['photo'] ?? null) instanceof UploadedFile) {
                $this->storeMainPhoto($vehicle, $data['photo']);
            }

            event(new VehicleRegistered($vehicle));

            return $vehicle;
        });
    }

    private function storeMainPhoto(Vehicle $vehicle, UploadedFile $photo): void
    {
        $path = PhotoStore::store($photo, "vehicles/{$vehicle->id}/photos", 'public');

        $vehicle->photos()->create([
            'file_path' => $path,
            'category' => 'principal',
            'sort_order' => 1,
            'file_type' => 'image/jpeg',
            'file_size' => Storage::disk('public')->size($path),
        ]);
    }
}
