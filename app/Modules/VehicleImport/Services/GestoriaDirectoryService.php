<?php

namespace App\Modules\VehicleImport\Services;

class GestoriaDirectoryService
{
    private const DIRECTORY = [
        'madrid' => [
            ['name' => 'Gestoría Madrid Centro', 'city' => 'Madrid', 'phone' => '910 000 001', 'cost' => 250],
            ['name' => 'Trámites Express Madrid', 'city' => 'Madrid', 'phone' => '911 234 567', 'cost' => 280],
            ['name' => 'AutoGestión Plaza España', 'city' => 'Madrid', 'phone' => '915 555 220', 'cost' => 230],
        ],
        'cataluna' => [
            ['name' => 'Gestoría Diagonal', 'city' => 'Barcelona', 'phone' => '930 000 110', 'cost' => 280],
            ['name' => 'Tràmits Cotxes BCN', 'city' => 'Barcelona', 'phone' => '932 222 333', 'cost' => 300],
        ],
        'andalucia' => [
            ['name' => 'Gestoría Sevilla Import', 'city' => 'Sevilla', 'phone' => '954 000 111', 'cost' => 200],
            ['name' => 'AutoTrámites Málaga', 'city' => 'Málaga', 'phone' => '952 333 444', 'cost' => 190],
            ['name' => 'Gestoría Granada', 'city' => 'Granada', 'phone' => '958 555 666', 'cost' => 175],
        ],
        'pais_vasco' => [
            ['name' => 'Gestoría Bilbao Centro', 'city' => 'Bilbao', 'phone' => '944 000 222', 'cost' => 260],
            ['name' => 'Trámites Vitoria', 'city' => 'Vitoria', 'phone' => '945 111 333', 'cost' => 240],
        ],
        'comunidad_valenciana' => [
            ['name' => 'Gestoría Valencia Av. del Puerto', 'city' => 'Valencia', 'phone' => '963 000 444', 'cost' => 220],
            ['name' => 'AutoTrámite Alicante', 'city' => 'Alicante', 'phone' => '965 222 555', 'cost' => 200],
        ],
        'galicia' => [
            ['name' => 'Gestoría Vigo Import', 'city' => 'Vigo', 'phone' => '986 000 333', 'cost' => 220],
            ['name' => 'Trámites A Coruña', 'city' => 'A Coruña', 'phone' => '981 444 555', 'cost' => 230],
        ],
    ];

    private const DEFAULT_GESTORIA = [
        'cost' => 200,
        'services' => [
            'Cambio de titularidad DGT',
            'Matriculación europea',
            'Homologación ITV',
            'Tramitación ITV',
            'Placas matrícula',
        ],
    ];

    public function forProvince(string $province, ?string $locality = null): array
    {
        $entries = self::DIRECTORY[$province] ?? [];
        if ($locality) {
            $local = array_filter($entries, fn ($e) => stripos($e['city'], $locality) !== false);
            if (! empty($local)) {
                $entries = array_values($local);
            }
        }

        return [
            'province' => $province,
            'entries' => $entries,
            'default_cost' => self::DEFAULT_GESTORIA['cost'],
            'services' => self::DEFAULT_GESTORIA['services'],
        ];
    }

    public function itvStationsNear(string $province, ?string $locality = null): array
    {
        $stations = [
            'madrid' => [
                ['name' => 'ITV Móstoles', 'address' => 'C/ Industrial, 12, Móstoles'],
                ['name' => 'ITV San Fernando', 'address' => 'Av. Castilla, 45, San Fernando de Henares'],
                ['name' => 'ITV Las Rozas', 'address' => 'C/ Cabo Rufino Lázaro, 7, Las Rozas'],
            ],
            'cataluna' => [
                ['name' => 'ITV Sant Adrià', 'address' => 'C/ Mare de Déu del Port, 217, Barcelona'],
                ['name' => 'ITV Sabadell', 'address' => 'Pol. Ind. Sant Pau de Riu, Sabadell'],
            ],
            'andalucia' => [
                ['name' => 'ITV Sevilla-Hacienda', 'address' => 'Ctra. Sevilla-Málaga km 5'],
                ['name' => 'ITV Málaga', 'address' => 'C/ Conradors, 2, Málaga'],
            ],
        ];

        return $stations[$province] ?? [];
    }
}
