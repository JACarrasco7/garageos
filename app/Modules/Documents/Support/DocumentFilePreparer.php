<?php

namespace App\Modules\Documents\Support;

use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Convierte lo que sube el usuario en lo que se manda a la IA: texto del PDF o una foto
 * derecha, de 2048 px como mucho y sin metadatos.
 */
class DocumentFilePreparer
{
    private const MAX_SIDE = 2048;

    private const MAX_PIXELS = 60_000_000;

    private const MAX_TEXT = 24_000;

    private const MIN_PDF_TEXT = 40;

    private const JPEG_QUALITY = 85;

    private const ROTATION = [3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90];

    private const MIRRORED = [2, 4, 5, 7];

    public function prepare(UploadedFile $file): DocumentInput
    {
        return $this->preparePath(
            $file->getPathname(),
            $file->getClientOriginalName(),
            (string) ($file->getMimeType() ?? ''),
        );
    }

    public function preparePath(string $path, string $name, string $mime = ''): DocumentInput
    {
        $name = mb_strtolower($name);
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $mime = strtolower($mime);

        if ($mime === 'application/pdf' || $extension === 'pdf') {
            return $this->pdf($path);
        }

        if (in_array($mime, ['image/heic', 'image/heif'], true) || in_array($extension, ['heic', 'heif'], true)) {
            return $this->heic($path);
        }

        if (in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true)
            || in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return $this->image($path);
        }

        throw new DocumentReadingException('Solo vale una foto (JPG, PNG, WEBP o HEIC) o un PDF.');
    }

    private function pdf(string $path): DocumentInput
    {
        $text = '';

        try {
            $text = trim((new Parser)->parseFile($path)->getText());
        } catch (Throwable) {
            $text = '';
        }

        if (mb_strlen(preg_replace('/\s+/u', '', $text) ?? '') >= self::MIN_PDF_TEXT) {
            return DocumentInput::text(mb_substr($text, 0, self::MAX_TEXT));
        }

        $image = $this->rasterizePdf($path);

        if ($image !== null) {
            return DocumentInput::image($image, 'image/jpeg');
        }

        throw new DocumentReadingException('Este PDF no tiene texto y el servidor no puede convertirlo a imagen. Haz una foto en JPG del documento.');
    }

    private function heic(string $path): DocumentInput
    {
        $image = $this->withImagick('HEIC', function (\Imagick $im) use ($path): string {
            $im->readImage($path.'[0]');

            return $this->imagickToJpeg($im);
        });

        if ($image !== null) {
            return DocumentInput::image($image, 'image/jpeg');
        }

        throw new DocumentReadingException('El servidor no puede abrir fotos HEIC. Saca la foto en JPG o PNG.');
    }

    private function rasterizePdf(string $path): ?string
    {
        return $this->withImagick('PDF', function (\Imagick $im) use ($path): string {
            $im->setResolution(150, 150);
            $im->readImage($path.'[0]');

            return $this->imagickToJpeg($im);
        });
    }

    /**
     * @param  callable(\Imagick): string  $read
     */
    private function withImagick(string $format, callable $read): ?string
    {
        if (! extension_loaded('imagick')) {
            return null;
        }

        try {
            $formats = array_map('strtoupper', \Imagick::queryFormats($format.'*'));

            if (! in_array(strtoupper($format), $formats, true)) {
                return null;
            }

            $im = new \Imagick;
            $bytes = $read($im);
            $im->clear();

            return $bytes !== '' ? $bytes : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function imagickToJpeg(\Imagick $im): string
    {
        $im->setImageBackgroundColor('white');
        $im->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
        $im->autoOrient();
        $im->thumbnailImage(self::MAX_SIDE, self::MAX_SIDE, true);
        $im->setImageFormat('jpeg');
        $im->setImageCompressionQuality(self::JPEG_QUALITY);

        $blob = $im->getImageBlob();

        return is_string($blob) ? $blob : '';
    }

    private function image(string $path): DocumentInput
    {
        $size = @getimagesize($path);

        if (! $size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS) {
            throw new DocumentReadingException('No se puede abrir esa foto. Prueba con otra en JPG o PNG.');
        }

        $contents = file_get_contents($path);
        $source = $contents === false ? false : @imagecreatefromstring($contents);

        if (! $source) {
            throw new DocumentReadingException('No se puede abrir esa foto. Prueba con otra en JPG o PNG.');
        }

        $scale = min(1, self::MAX_SIDE / max($size[0], $size[1]));
        $width = max(1, (int) round($size[0] * $scale));
        $height = max(1, (int) round($size[1] * $scale));

        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);
        imagedestroy($source);

        $image = $this->straighten($image, $path, (string) ($size['mime'] ?? ''));

        ob_start();
        imagejpeg($image, null, self::JPEG_QUALITY);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        if ($bytes === '') {
            throw new DocumentReadingException('No se puede abrir esa foto. Prueba con otra en JPG o PNG.');
        }

        return DocumentInput::image($bytes, 'image/jpeg');
    }

    private function straighten(\GdImage $image, string $path, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (@exif_read_data($path) ?: [])['Orientation'] ?? 1;

        if (isset(self::ROTATION[$orientation])) {
            $image = imagerotate($image, self::ROTATION[$orientation], 0);
        }

        if (in_array($orientation, self::MIRRORED, true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }
}
