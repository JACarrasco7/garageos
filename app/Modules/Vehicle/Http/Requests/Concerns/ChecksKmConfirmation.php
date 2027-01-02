<?php

namespace App\Modules\Vehicle\Http\Requests\Concerns;

use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\KmConfirmation;
use Illuminate\Validation\Validator;

trait ChecksKmConfirmation
{
    protected function checkKmConfirmation(Validator $validator, string $field, Vehicle $vehicle, ?int $km, ?string $date, bool $checkLower = false): void
    {
        if ($validator->errors()->isNotEmpty() || $this->boolean('confirmar_km')) {
            return;
        }

        $message = KmConfirmation::messageFor($vehicle, $km, $date, $checkLower);

        if ($message !== null) {
            $validator->errors()->add($field, $message);
        }
    }
}
