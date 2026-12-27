<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Exceptions\InvoiceReadingException;
use App\Modules\Maintenance\Services\InvoiceReaderInterface;
use App\Modules\Maintenance\Support\InvoiceDataSanitizer;
use Illuminate\Http\UploadedFile;

class ReadInvoiceAction
{
    public function __construct(
        private InvoiceReaderInterface $reader,
        private InvoiceDataSanitizer $sanitizer,
    ) {}

    /**
     * @return array{service_date: ?string, km_at_service: ?int, cost: ?float, type: ?string, title: ?string, workshop_name: ?string}
     */
    public function execute(UploadedFile $invoice): array
    {
        $mime = match ($invoice->getMimeType()) {
            'image/png' => 'image/png',
            'image/webp' => 'image/webp',
            default => 'image/jpeg',
        };

        // En Windows getRealPath() no siempre resuelve el temporal (ver PhotoStore::keep()).
        $raw = $this->reader->read($invoice->getPathname(), $mime);
        $data = $this->sanitizer->sanitize($raw);

        if (array_filter($data, fn ($value) => $value !== null) === []) {
            throw new InvoiceReadingException('No se ha podido leer la factura. Prueba con otra foto o rellena los datos a mano.');
        }

        return $data;
    }
}
