<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Vehicle\Models\Vehicle;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class ShareQr
{
    public static function svg(Vehicle $vehicle): string
    {
        return (new QRCode(new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'drawLightModules' => false,
        ])))->render(route('public.vehicles.show', $vehicle->qr_token));
    }

    public static function dataUri(Vehicle $vehicle): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($vehicle));
    }
}
