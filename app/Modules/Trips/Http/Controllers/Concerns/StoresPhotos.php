<?php

namespace App\Modules\Trips\Http\Controllers\Concerns;

use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait StoresPhotos
{
    /**
     * @param  array<int, UploadedFile>  $photos
     */
    private function addPhotosWithinLimit(Meetup|TripRoute $photoable, array $photos, int $userId, int $limit, int $left, string $place, string $unit): void
    {
        if (count($photos) > $left) {
            $message = $left === 0
                ? "Ya has subido tus {$limit} fotos en {$place}."
                : "Solo puedes subir {$left} foto".($left === 1 ? '' : 's')." más: el máximo es {$limit} {$unit}.";

            throw ValidationException::withMessages(['photos' => $message]);
        }

        DB::transaction(fn () => $photoable->addPhotos($photos, $userId));
    }
}
