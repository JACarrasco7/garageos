<?php

namespace App\Modules\Identity\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR del segundo paso, generado aquí mismo (local), sin mandar la clave a ningún servicio
 * de terceros: el SVG ya lleva la URL otpauth que lee la app de autenticación.
 */
final class TwoFactorQr
{
    public static function svg(string $uri): string
    {
        return (new QRCode(new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'drawLightModules' => true,
        ])))->render($uri);
    }

    public static function dataUri(string $uri): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($uri));
    }
}
