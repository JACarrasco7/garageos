<?php

namespace App\Modules\Maintenance\Exceptions;

use RuntimeException;
use Throwable;

class DocumentReadingException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
