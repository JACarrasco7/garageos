<?php

namespace App\Modules\Maintenance\Services;

interface InvoiceReaderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function read(string $imagePath, string $mime): array;
}
