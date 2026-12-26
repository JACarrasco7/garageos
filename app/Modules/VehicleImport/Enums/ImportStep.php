<?php

namespace App\Modules\VehicleImport\Enums;

enum ImportStep: string
{
    case PURCHASE = 'purchase';
    case TRANSPORT = 'transport';
    case ITV_INSPECTION = 'itv_inspection';
    case TAXES = 'taxes';
    case DGT_REGISTRATION = 'dgt_registration';
    case PLATES = 'plates';
    case COMPLETED = 'completed';

    /**
     * Los pasos que marca el usuario. `completed` lo pone la app al pasar el coche al garaje.
     *
     * @return array<int, self>
     */
    public static function checklist(): array
    {
        return array_values(array_filter(self::cases(), fn (self $step) => $step !== self::COMPLETED));
    }

    public function label(): string
    {
        return match ($this) {
            self::PURCHASE => 'Compra',
            self::TRANSPORT => 'Viaje a España',
            self::ITV_INSPECTION => 'ITV de importación',
            self::TAXES => 'Impuestos',
            self::DGT_REGISTRATION => 'Matriculación en la DGT',
            self::PLATES => 'Placas españolas',
            self::COMPLETED => 'En tu garaje',
        };
    }

    public function help(): string
    {
        return match ($this) {
            self::PURCHASE => 'Antes de pagar, comprueba que el bastidor del coche es el mismo que el de los papeles. Pide las dos partes de la documentación alemana y el certificado de conformidad (COC): sin él, la ITV puede pedirte más papeles.',
            self::TRANSPORT => 'Si vienes conduciendo necesitas matrícula de exportación y seguro válidos durante todo el viaje. Si viene en camión, guarda el albarán con el estado del coche.',
            self::ITV_INSPECTION => 'Pide cita diciendo que es un coche importado y pregunta en tu estación qué papeles quieren. Al pasarla te dan la ficha técnica española.',
            self::TAXES => 'Como mínimo, el impuesto de matriculación (modelo 576, se presenta aunque salga a cero) y el de circulación de tu ayuntamiento. El IVA o el de transmisiones depende de a quién se lo compras y de si el coche cuenta como nuevo.',
            self::DGT_REGISTRATION => 'Con la ficha española y los impuestos pagados, la DGT da la matrícula y el permiso de circulación. Lo puedes hacer tú o una gestoría.',
            self::PLATES => 'Con el permiso de circulación te hacen las placas. Acuérdate de pasar el seguro a la matrícula nueva.',
            self::COMPLETED => '',
        };
    }

    /**
     * Los papeles habituales. Ninguno bloquea el paso: no todos hacen falta siempre.
     *
     * @return array<int, string>
     */
    public function documents(): array
    {
        return match ($this) {
            self::PURCHASE => ['compraventa', 'coc', 'ficha_tecnica_origen', 'tarjeta_itv_origen'],
            self::TRANSPORT => ['seguro_transporte'],
            self::ITV_INSPECTION => ['ficha_itv_es'],
            self::TAXES => ['modelo_576', 'modelo_309_300', 'modelo_itp', 'justificante_ivtm'],
            self::DGT_REGISTRATION => ['permiso_circulacion'],
            self::PLATES, self::COMPLETED => [],
        };
    }
}
