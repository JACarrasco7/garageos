<?php

namespace App\Modules\VehicleImport\Enums;

enum ImportStep: string
{
    case PURCHASE = 'purchase';
    case TRANSPORT = 'transport';
    case ITV_INSPECTION = 'itv_inspection';
    case VERIFICATION = 'verification';
    case TAXES = 'taxes';
    case DGT_REGISTRATION = 'dgt_registration';
    case PLATES = 'plates';
    case COMPLETED = 'completed';

    public function getLabel(): string
    {
        return match ($this) {
            self::PURCHASE => 'Compra en Alemania',
            self::TRANSPORT => 'Transporte a España',
            self::ITV_INSPECTION => 'ITV de Importación',
            self::VERIFICATION => 'Verificación de Documentos',
            self::TAXES => 'Liquidación de Impuestos',
            self::DGT_REGISTRATION => 'Matriculación DGT',
            self::PLATES => 'Placas Físicas',
            self::COMPLETED => 'Completado',
        };
    }

    public function getOrder(): int
    {
        return match ($this) {
            self::PURCHASE => 1,
            self::TRANSPORT => 2,
            self::ITV_INSPECTION => 3,
            self::VERIFICATION => 4,
            self::TAXES => 5,
            self::DGT_REGISTRATION => 6,
            self::PLATES => 7,
            self::COMPLETED => 8,
        };
    }

    public function getNext(): ?self
    {
        return match ($this) {
            self::PURCHASE => self::TRANSPORT,
            self::TRANSPORT => self::ITV_INSPECTION,
            self::ITV_INSPECTION => self::VERIFICATION,
            self::VERIFICATION => self::TAXES,
            self::TAXES => self::DGT_REGISTRATION,
            self::DGT_REGISTRATION => self::PLATES,
            self::PLATES => self::COMPLETED,
            self::COMPLETED => null,
        };
    }

    public function getPrevious(): ?self
    {
        return match ($this) {
            self::PURCHASE => null,
            self::TRANSPORT => self::PURCHASE,
            self::ITV_INSPECTION => self::TRANSPORT,
            self::VERIFICATION => self::ITV_INSPECTION,
            self::TAXES => self::VERIFICATION,
            self::DGT_REGISTRATION => self::TAXES,
            self::PLATES => self::DGT_REGISTRATION,
            self::COMPLETED => self::PLATES,
        };
    }

    public function getRequiredDocuments(): array
    {
        return match ($this) {
            self::PURCHASE => [
                'compraventa',
                'coc',
                'ficha_tecnica_origen',
                'tarjeta_itv_origen',
            ],
            self::TRANSPORT => [
                'seguro_transporte',
            ],
            self::ITV_INSPECTION => [
                'ficha_itv_es',
            ],
            self::VERIFICATION => [],
            self::TAXES => [
                'modelo_576',
                'modelo_309_300',
                'modelo_itp',
                'justificante_ivtm',
            ],
            self::DGT_REGISTRATION => [
                'permiso_circulacion',
            ],
            self::PLATES => [],
            self::COMPLETED => [],
        };
    }
}
