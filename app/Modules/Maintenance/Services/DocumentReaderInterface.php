<?php

namespace App\Modules\Maintenance\Services;

use App\Modules\Documents\Support\DocumentInput;
use App\Modules\Documents\Support\DocumentReadingResult;

interface DocumentReaderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function read(string $imagePath, string $mime): array;

    public function analyze(DocumentInput $input, string $type, ?DocumentInput $second = null, ?float $deadline = null): DocumentReadingResult;

    /**
     * Segunda lectura con otro modelo (se salta la lista de proveedor|modelo indicada).
     *
     * @param  array<int, string>  $skip
     */
    public function analyzeAlternative(DocumentInput $input, string $type, array $skip, ?DocumentInput $second = null, ?float $deadline = null): DocumentReadingResult;

    public function available(): bool;
}
