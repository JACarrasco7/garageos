<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Guarda una foto derecha, de un tamaño razonable y sin sus metadatos: los del móvil llevan
 * el sitio donde se hizo, que suele ser la casa del dueño.
 */
class PhotoStore
{
    private const MAX_SIDE = 1920;

    /** Una factura tiene que poder leerse al ampliarla. */
    private const MAX_SIDE_DOCUMENT = 2800;

    private const MAX_PIXELS = 60_000_000;

    private const QUALITY = 82;

    /** Giro que pide cada valor de Orientation. */
    private const ROTATION = [3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90];

    private const MIRRORED = [2, 4, 5, 7];

    /**
     * Un papel del usuario: los PDF se guardan tal cual y las fotos, limpias.
     */
    public static function storeDocument(UploadedFile $file, string $directory): string
    {
        return str_starts_with((string) $file->getMimeType(), 'image/')
            ? self::store($file, $directory, 'local', self::MAX_SIDE_DOCUMENT, 'file')
            : self::keep($file, $directory);
    }

    /**
     * En Windows, PHP no siempre puede resolver la ruta real del fichero temporal y entonces
     * `$file->store()` falla. Con `getPathname()` se lee en todas partes.
     */
    public static function keep(UploadedFile $file, string $directory): string
    {
        return Storage::disk('local')->putFileAs($directory, $file->getPathname(), $file->hashName())
            ?: throw new RuntimeException('No se pudo guardar el documento.');
    }

    /**
     * Mueve un fichero entre discos privados o hacia el público sin cargarlo en memoria.
     */
    public static function move(string $path, string $from, string $to): bool
    {
        $source = Storage::disk($from);
        $target = Storage::disk($to);

        if (! $source->exists($path)) {
            return false;
        }

        if ($target->exists($path)) {
            $source->delete($path);

            return true;
        }

        $stream = $source->readStream($path);

        if (! is_resource($stream)) {
            return false;
        }

        try {
            $moved = $target->writeStream($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if ($moved) {
            $source->delete($path);
        }

        return (bool) $moved;
    }

    public static function store(
        UploadedFile $file,
        string $directory,
        string $disk,
        int $maxSide = self::MAX_SIDE,
        string $field = 'photos',
    ): string {
        $image = self::read($file, $maxSide, $field);
        $path = trim($directory, '/').'/'.Str::random(40).'.jpg';

        ob_start();
        imagejpeg($image, null, self::QUALITY);
        Storage::disk($disk)->put($path, ob_get_clean());

        return $path;
    }

    private static function read(UploadedFile $file, int $maxSide, string $field): \GdImage
    {
        $size = @getimagesize($file->getPathname());

        if (! $size || $size[0] * $size[1] > self::MAX_PIXELS) {
            throw self::unreadable($field);
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getPathname())) ?: throw self::unreadable($field);
        $scale = min(1, $maxSide / max($size[0], $size[1]));
        $width = max(1, (int) round($size[0] * $scale));
        $height = max(1, (int) round($size[1] * $scale));

        // Fondo blanco: el JPEG no tiene transparencia.
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);

        return self::straighten($image, $file, $size['mime']);
    }

    private static function straighten(\GdImage $image, UploadedFile $file, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (@exif_read_data($file->getPathname()) ?: [])['Orientation'] ?? 1;

        if (isset(self::ROTATION[$orientation])) {
            $image = imagerotate($image, self::ROTATION[$orientation], 0);
        }

        if (in_array($orientation, self::MIRRORED, true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    private static function unreadable(string $field): ValidationException
    {
        return ValidationException::withMessages([$field => 'No se puede abrir esa foto. Prueba con otra en JPG o PNG.']);
    }
}
