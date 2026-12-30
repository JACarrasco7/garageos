<?php

namespace App\Modules\Documents\Actions;

use App\Modules\Documents\Support\DocumentAiQuota;
use App\Modules\Documents\Support\DocumentDataSanitizer;
use App\Modules\Documents\Support\DocumentFilePreparer;
use App\Modules\Documents\Support\DocumentInput;
use App\Modules\Documents\Support\DocumentReadingResult;
use App\Modules\Documents\Support\FichaSpecMapper;
use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use App\Modules\Maintenance\Services\DocumentReaderInterface;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\VehicleFieldChecker;
use Illuminate\Http\UploadedFile;

class AnalyzeDocumentAction
{
    private const KEY_FIELDS = ['bastidor', 'matricula'];

    public function __construct(
        private DocumentFilePreparer $preparer,
        private DocumentReaderInterface $reader,
        private DocumentDataSanitizer $sanitizer,
        private FichaSpecMapper $mapper,
        private DocumentAiQuota $quota,
        private VehicleFieldChecker $checker,
    ) {}

    /**
     * @return array{tipo: string, datos: array<string, mixed>, avisos: array<int, string>, campos: array<string, mixed>, proveedor: string, modelo: string}
     */
    public function execute(Vehicle $vehicle, UploadedFile $file, string $type, int $userId, ?UploadedFile $second = null): array
    {
        return $this->analyze($vehicle, $file, $type, $userId, $second);
    }

    /**
     * Lectura de la ficha antes de dar de alta el coche (sin vehículo todavía).
     *
     * @return array{tipo: string, datos: array<string, mixed>, avisos: array<int, string>, campos: array<string, mixed>, proveedor: string, modelo: string}
     */
    public function executeForNewVehicle(UploadedFile $file, string $type, int $userId, ?UploadedFile $second = null): array
    {
        return $this->analyze(null, $file, $type, $userId, $second);
    }

    /**
     * @return array{tipo: string, datos: array<string, mixed>, avisos: array<int, string>, campos: array<string, mixed>, proveedor: string, modelo: string}
     */
    private function analyze(?Vehicle $vehicle, UploadedFile $file, string $type, int $userId, ?UploadedFile $second): array
    {
        $this->quota->ensure($userId);

        $input = $this->preparer->prepare($file);
        $secondInput = $second !== null ? $this->preparer->prepare($second) : null;
        $deadline = microtime(true) + (float) config('services.document_ai.total_budget_seconds', 45);

        $result = $this->reader->analyze($input, $type, $secondInput, $deadline);
        $data = $this->sanitizer->sanitize($type, $result->data);
        $fields = $type === 'ficha' ? $this->checker->check($result->data, $vehicle) : [];

        if ($type === 'ficha' && $this->keyFieldFailed($fields)) {
            [$data, $fields] = $this->secondReading($result, $input, $secondInput, $deadline, $data, $fields, $vehicle);
        }

        if ($this->readNothingKey($type, $data)) {
            throw new DocumentReadingException($this->unreadableMessage($type));
        }

        $this->quota->consume($userId);

        return [
            'tipo' => $type,
            'datos' => $data,
            'avisos' => $type === 'ficha' && $vehicle !== null ? $this->mapper->identityWarnings($data, $vehicle) : [],
            'campos' => $fields,
            'proveedor' => $result->provider,
            'modelo' => $result->model,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     */
    private function keyFieldFailed(array $fields): bool
    {
        foreach (self::KEY_FIELDS as $field) {
            if (! isset($fields[$field]) || $fields[$field]['estado'] !== VehicleFieldChecker::OK) {
                return true;
            }
        }

        return false;
    }

    /**
     * Segunda lectura con otro modelo dentro del tope de tiempo.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, array<string, mixed>>  $fields
     * @return array{0: array<string, mixed>, 1: array<string, array<string, mixed>>}
     */
    private function secondReading(
        DocumentReadingResult $first,
        DocumentInput $input,
        ?DocumentInput $second,
        float $deadline,
        array $data,
        array $fields,
        ?Vehicle $vehicle,
    ): array {
        try {
            $alternative = $this->reader->analyzeAlternative(
                $input,
                'ficha',
                [$this->checkerKey($first->provider, $first->model)],
                $second,
                $deadline,
            );
        } catch (DocumentReadingException) {
            return [$data, $fields];
        }

        $alternativeData = $this->sanitizer->sanitize('ficha', $alternative->data);
        $alternativeFields = $this->checker->check($alternative->data, $vehicle);

        foreach (self::KEY_FIELDS as $field) {
            $firstValue = $data[$field] ?? null;
            $secondValue = $alternativeData[$field] ?? null;

            if ($firstValue !== null && $secondValue !== null && $firstValue !== $secondValue) {
                $fields[$field] = [
                    'estado' => VehicleFieldChecker::DUDOSO,
                    'motivo' => 'Las dos lecturas no coinciden. Elige el valor correcto.',
                    'valor' => $firstValue,
                    'opciones' => [$firstValue, $secondValue],
                ];

                continue;
            }

            if ($firstValue === null && $secondValue !== null) {
                $data[$field] = $secondValue;
                $fields[$field] = $alternativeFields[$field] ?? ['estado' => VehicleFieldChecker::OK, 'motivo' => null, 'valor' => $secondValue];
            } elseif ($secondValue !== null && ($fields[$field]['estado'] ?? null) !== VehicleFieldChecker::OK && ($alternativeFields[$field]['estado'] ?? null) === VehicleFieldChecker::OK) {
                $fields[$field] = $alternativeFields[$field];
            }
        }

        foreach ($alternativeData as $key => $value) {
            if (($data[$key] ?? null) === null && $value !== null) {
                $data[$key] = $value;
            }
        }

        return [$data, $fields];
    }

    private function checkerKey(string $provider, string $model): string
    {
        return $provider.'|'.$model;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function readNothingKey(string $type, array $data): bool
    {
        if ($type !== 'ficha') {
            return $this->sanitizer->isEmpty($data);
        }

        if (filled($data['bastidor'] ?? null)) {
            return false;
        }

        $keyFields = ['marca', 'modelo', 'cilindrada_cc', 'potencia_kw', 'potencia_cv', 'tara_kg', 'mma_kg', 'fecha_matriculacion'];

        foreach ($keyFields as $field) {
            if (filled($data[$field] ?? null)) {
                return false;
            }
        }

        return true;
    }

    private function unreadableMessage(string $type): string
    {
        return match ($type) {
            'ficha' => 'No se ha leído bien. Repite la foto. Consejos: pon la ficha plana, con buena luz y sin sombras, que se vean los cuatro bordes y el texto nítido.',
            'itv' => 'No se ha podido leer el informe de la ITV. Prueba con otra foto o rellena los datos a mano.',
            default => 'No se ha podido leer la factura. Prueba con otra foto o rellena los datos a mano.',
        };
    }
}
