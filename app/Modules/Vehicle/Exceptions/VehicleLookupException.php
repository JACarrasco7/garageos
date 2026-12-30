<?php

namespace App\Modules\Vehicle\Exceptions;

use RuntimeException;
use Throwable;

class VehicleLookupException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 502, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
