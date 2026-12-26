<?php

namespace App\Modules\VehicleImport\Models;

use App\Modules\VehicleImport\Enums\ImportStep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportDocument extends Model
{
    public const LABELS = [
        'compraventa' => 'Contrato o factura de compra',
        'coc' => 'Certificado de conformidad (COC)',
        'ficha_tecnica_origen' => 'Documentación alemana (Teil I y Teil II)',
        'tarjeta_itv_origen' => 'Última ITV alemana (HU/TÜV)',
        'seguro_transporte' => 'Matrícula temporal, seguro o albarán del camión',
        'ficha_itv_es' => 'Ficha técnica española',
        'modelo_576' => 'Impuesto de matriculación (modelo 576)',
        'modelo_309_300' => 'IVA (modelo 309 o 300)',
        'modelo_itp' => 'Impuesto de transmisiones',
        'justificante_ivtm' => 'Impuesto de circulación (IVTM)',
        'permiso_circulacion' => 'Permiso de circulación español',
        'otro' => 'Otro papel',
    ];

    /** En qué cajón de documentos del coche acaba cada papel al terminar. */
    private const VEHICLE_TYPES = [
        'compraventa' => 'factura',
        'tarjeta_itv_origen' => 'itv',
        'ficha_itv_es' => 'itv',
        'modelo_576' => 'impuesto',
        'modelo_309_300' => 'impuesto',
        'modelo_itp' => 'impuesto',
        'justificante_ivtm' => 'impuesto',
    ];

    /** La tabla solo guarda `uploaded_at`, que pone la base de datos. */
    public $timestamps = false;

    protected $fillable = ['import_id', 'step', 'type', 'file_path'];

    protected $casts = ['step' => ImportStep::class];

    public function vehicleImport(): BelongsTo
    {
        return $this->belongsTo(VehicleImport::class, 'import_id');
    }

    public function label(): string
    {
        return self::LABELS[$this->type] ?? self::LABELS['otro'];
    }

    public function vehicleDocumentType(): string
    {
        return self::VEHICLE_TYPES[$this->type] ?? 'otro';
    }
}
