<?php

namespace App\Modules\Vehicle\Http\Requests\Concerns;

use App\Enums\FuelType;
use Illuminate\Validation\Rule;

/**
 * Lo común al alta y a la edición de un vehículo desde cualquier pantalla (web o móvil).
 */
trait HandlesVehicleInput
{
    private const SPEC_FIELDS = [
        'technical_variant', 'engine_cc', 'power_hp', 'torque_nm', 'transmission', 'drive', 'doors', 'seats',
    ];

    /**
     * Los formularios envían la ficha técnica en el primer nivel; aquí se agrupa en `specs`.
     */
    protected function prepareForValidation(): void
    {
        $sent = $this->only(self::SPEC_FIELDS);

        if ($sent !== []) {
            $this->merge(['specs' => [...$sent, ...(array) $this->input('specs', [])]]);
        }
    }

    /**
     * Un usuario solo puede guardar coches en sus propios garajes.
     */
    protected function ownGarageRule(): array
    {
        return [Rule::exists('garages', 'id')->where('user_id', $this->user()->id)];
    }

    protected function fuelTypeRules(): array
    {
        // `otro` existe en el enum pero no en la columna de la base de datos.
        return ['required', Rule::enum(FuelType::class)->except(FuelType::Other)];
    }

    protected function specRules(): array
    {
        return [
            'specs' => ['nullable', 'array'],
            'specs.technical_variant' => ['nullable', 'string', 'max:100'],
            'specs.engine_cc' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'specs.power_hp' => ['nullable', 'integer', 'min:0', 'max:3000'],
            'specs.torque_nm' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'specs.transmission' => ['nullable', 'string', 'in:manual,automatico,cvt'],
            'specs.drive' => ['nullable', 'string', 'in:fwd,rwd,4wd,awd'],
            'specs.doors' => ['nullable', 'integer', 'min:1', 'max:6'],
            'specs.seats' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
