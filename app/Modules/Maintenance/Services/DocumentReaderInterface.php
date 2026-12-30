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

    public function analyze(DocumentInput $input, string $type): DocumentReadingResult;

    public function available(): bool;
}
