<?php

namespace App\Modules\Vehicle\Observers;

use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Support\PhotoStore;
use Illuminate\Support\Facades\Storage;

class VehiclePhotoObserver
{
    private const THUMB_SIDE = 300;

    public function created(VehiclePhoto $photo): void
    {
        $this->generateThumbnail($photo);
    }

    public function updated(VehiclePhoto $photo): void
    {
        if ($photo->wasChanged('category')) {
            $wasPrivate = in_array($photo->getOriginal('category'), VehiclePhoto::PRIVATE_CATEGORIES, true);

            if ($wasPrivate !== $photo->isPrivate()) {
                $from = $wasPrivate ? VehiclePhoto::PRIVATE_DISK : VehiclePhoto::PUBLIC_DISK;
                $to = $photo->isPrivate() ? VehiclePhoto::PRIVATE_DISK : VehiclePhoto::PUBLIC_DISK;

                PhotoStore::move($photo->file_path, $from, $to);
                PhotoStore::move($photo->thumbnailPath(), $from, $to);
            }
        }

        if ($photo->wasChanged(['file_path', 'category'])) {
            $this->generateThumbnail($photo);
        }
    }

    public function deleted(VehiclePhoto $photo): void
    {
        Storage::disk($photo->diskName())->delete([$photo->file_path, $photo->thumbnailPath()]);
    }

    /**
     * Cuadrada, recortando por el centro para que el coche no salga estirado.
     */
    private function generateThumbnail(VehiclePhoto $photo): void
    {
        $disk = Storage::disk($photo->diskName());
        $source = $disk->exists($photo->file_path) ? @imagecreatefromstring($disk->get($photo->file_path)) : false;

        if (! $source) {
            return;
        }

        $side = min(imagesx($source), imagesy($source));
        $thumb = imagecreatetruecolor(self::THUMB_SIDE, self::THUMB_SIDE);
        imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255));
        imagecopyresampled(
            $thumb, $source, 0, 0,
            intdiv(imagesx($source) - $side, 2), intdiv(imagesy($source) - $side, 2),
            self::THUMB_SIDE, self::THUMB_SIDE, $side, $side,
        );

        ob_start();
        imagejpeg($thumb, null, 80);
        $disk->put($photo->thumbnailPath(), ob_get_clean());
    }
}
