<?php

namespace App\Console\Commands;

use App\Modules\Documents\Support\DocumentDataSanitizer;
use App\Modules\Documents\Support\DocumentFilePreparer;
use App\Modules\Documents\Support\DocumentPrompt;
use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use App\Modules\Maintenance\Services\AiDocumentReader;
use Illuminate\Console\Command;

class TestDocumentReaderCommand extends Command
{
    protected $signature = 'documentos:probar {archivo : Foto o PDF del documento} {tipo=ficha : ficha, factura o itv}';

    protected $description = 'Prueba el lector de documentos con el proveedor de IA configurado';

    public function handle(DocumentFilePreparer $preparer, AiDocumentReader $reader, DocumentDataSanitizer $sanitizer): int
    {
        $path = (string) $this->argument('archivo');
        $type = strtolower(trim((string) $this->argument('tipo')));

        if (! is_file($path) || ! is_readable($path)) {
            $this->error('No se puede leer el archivo indicado.');

            return self::FAILURE;
        }

        if (! in_array($type, DocumentPrompt::TYPES, true)) {
            $this->error('El tipo tiene que ser ficha, factura o itv.');

            return self::FAILURE;
        }

        try {
            $mime = (string) (mime_content_type($path) ?: '');
            $input = $preparer->preparePath($path, basename($path), $mime);
            $result = $reader->analyze($input, $type);
        } catch (DocumentReadingException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $data = $sanitizer->sanitize($type, $result->data);

        $this->line('Proveedor: '.$result->provider);
        $this->line('Tiempo: '.$result->durationMs.' ms');
        $this->line("Tokens: {$result->totalTokens} (entrada {$result->promptTokens}, salida {$result->completionTokens})");
        $this->line(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');

        return self::SUCCESS;
    }
}
