<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DeleteVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->route('vehicle'));
    }

    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirmation.required' => 'Escribe la matrícula o el nombre del coche para borrarlo.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Vehicle $vehicle */
            $vehicle = $this->route('vehicle');
            $given = trim((string) $this->input('confirmation'));
            $matchesPlate = Vehicle::normalizePlate($given) === Vehicle::normalizePlate((string) $vehicle->plate);
            $matchesName = $this->normalizeName($given) === $this->normalizeName("{$vehicle->brand} {$vehicle->model}");

            if (! $matchesPlate && ! $matchesName) {
                $validator->errors()->add('confirmation', 'Escribe la matrícula o el nombre del coche para confirmar.');
            }
        }];
    }

    private function normalizeName(string $value): string
    {
        $value = mb_strtolower(preg_replace('/\s+/', ' ', trim($value)) ?? trim($value));

        return $value;
    }
}
