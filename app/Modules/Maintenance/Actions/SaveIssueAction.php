<?php

namespace App\Modules\Maintenance\Actions;

use App\Models\User;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\PhotoStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SaveIssueAction
{
    /**
     * Apunta una avería nueva con su foto opcional, ya limpia de metadatos.
     */
    public function execute(Vehicle $vehicle, array $data, ?UploadedFile $photo, ?User $author = null): VehicleIssue
    {
        $path = $photo ? PhotoStore::store($photo, "issues/{$vehicle->id}", 'local', field: 'photo') : null;

        try {
            return $vehicle->issues()->create([
                'created_by' => $author?->id,
                ...Arr::only($data, ['title', 'description', 'reported_date', 'km']),
                'photo_path' => $path,
            ]);
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }
    }
}
