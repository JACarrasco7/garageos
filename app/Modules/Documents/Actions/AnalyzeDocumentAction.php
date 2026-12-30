<?php

namespace App\Modules\Documents\Actions;

use App\Modules\Documents\Support\DocumentAiQuota;
use App\Modules\Documents\Support\DocumentDataSanitizer;
use App\Modules\Documents\Support\DocumentFilePreparer;
use App\Modules\Documents\Support\FichaSpecMapper;
use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use App\Modules\Maintenance\Services\DocumentReaderInterface;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;

class AnalyzeDocumentAction
{
    public function __construct(
        private DocumentFilePreparer $preparer,
        private DocumentReaderInterface $reader,
        private DocumentDataSanitizer $sanitizer,
        private FichaSpecMapper $mapper,
        private DocumentAiQuota $quota,
    ) {}

    /**
     * @return array{tipo: string, datos: array<string, mixed>, avisos: array<int, string>, proveedor: string}
     */
    public function execute(Vehicle $vehicle, UploadedFile $file, string $type, int $userId): array
    {
        $this->quota->ensure($userId);

        $input = $this->preparer->prepare($file);
        $result = $this->reader->analyze($input, $type);
        $data = $this->sanitizer->sanitize($type, $result->data);

        if ($this->sanitizer->isEmpty($data)) {
            throw new DocumentReadingException($this->unreadableMessage($type));
        }

        $this->quota->consume($userId);

        return [
            'tipo' => $type,
            'datos' => $data,
            'avisos' => $type === 'ficha' ? $this->mapper->identityWarnings($data, $vehicle) : [],
            'proveedor' => $result->provider,
        ];
    }

    private function unreadableMessage(string $type): string
    {
        return match ($type) {
            'ficha' => 'No se ha podido leer la ficha técnica. Prueba con otra foto o rellena los datos a mano.',
            'itv' => 'No se ha podido leer el informe de la ITV. Prueba con otra foto o rellena los datos a mano.',
            default => 'No se ha podido leer la factura. Prueba con otra foto o rellena los datos a mano.',
        };
    }
}
