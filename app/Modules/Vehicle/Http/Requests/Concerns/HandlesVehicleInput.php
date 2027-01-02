<?php

namespace App\Modules\Vehicle\Http\Requests\Concerns;

use App\Enums\FuelType;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\TechnicalSheet;
use App\Modules\Vehicle\Support\VehicleDataOrigin;
use App\Modules\Vehicle\Support\VehicleFieldChecker;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Lo común al alta y a la edición de un vehículo desde cualquier pantalla (web o móvil).
 */
trait HandlesVehicleInput
{
    /**
     * Los formularios envían la ficha técnica en el primer nivel; aquí se agrupa en `specs`.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('plate'))) {
            // «1234 bbb» y «1234BBB» son la misma matrícula.
            $this->merge(['plate' => Vehicle::normalizePlate($this->input('plate'))]);
        }

        if (is_string($this->input('vin'))) {
            $vin = strtoupper(trim($this->input('vin')));
            $this->merge(['vin' => $vin === '' ? null : $vin]);
        }

        $sent = $this->only(TechnicalSheet::FIELDS);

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

    /**
     * La misma matrícula no puede repetirse entre los coches de un usuario.
     * Al editar se permite conservar la que ya tenía, aunque hubiera repetidos de antes.
     *
     * @return array<int, mixed>
     */
    protected function plateRules(?Vehicle $vehicle = null): array
    {
        return [
            'required',
            'string',
            'max:10',
            function (string $attribute, mixed $value, Closure $fail) use ($vehicle): void {
                if (! is_string($value)) {
                    return;
                }

                $plate = Vehicle::normalizePlate($value);

                if ($vehicle !== null && Vehicle::normalizePlate($vehicle->plate) === $plate) {
                    return;
                }

                if (Vehicle::plateInUseByUser($this->user()->id, $plate, $vehicle?->id)) {
                    $fail('Ya tienes un coche con esa matrícula.');
                }
            },
        ];
    }

    protected function fuelTypeRules(): array
    {
        // `otro` existe en el enum pero no en la columna de la base de datos.
        return ['required', Rule::enum(FuelType::class)->except(FuelType::Other)];
    }

    /**
     * El bastidor es opcional; si se escribe, 17 caracteres sin I, O ni Q.
     *
     * @return array<int, mixed>
     */
    protected function vinRules(?Vehicle $vehicle = null): array
    {
        return [
            'nullable',
            'string',
            'max:17',
            'regex:/^[A-HJ-NPR-Z0-9]{17}$/',
            Rule::unique('vehicles', 'vin')->ignore($vehicle?->id),
        ];
    }

    /**
     * Los datos del coche que no hacen falta para darlo de alta.
     */
    protected function detailRules(): array
    {
        return [
            'generation' => ['nullable', 'string', 'max:50'],
            'commercial_name' => ['nullable', 'string', 'max:100'],
            'registration_date' => ['nullable', 'date', 'before_or_equal:today'],
            'eco_label' => ['nullable', 'string', 'in:ECO,C,B,Zero'],
            'emissions_co2' => ['nullable', 'integer', 'min:0', 'max:500'],
            'official_consumption' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'color' => ['nullable', 'string', 'max:40'],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    protected function dataOriginRules(): array
    {
        return [
            'data_origin' => ['nullable', 'array:'.implode(',', VehicleDataOrigin::FIELDS)],
            'data_origin.*' => ['string', Rule::in(VehicleDataOrigin::VALUES)],
        ];
    }

    protected function specRules(): array
    {
        $rules = ['specs' => ['nullable', 'array']];

        foreach (TechnicalSheet::rules() as $field => $fieldRules) {
            $rules["specs.{$field}"] = $fieldRules;
        }

        return $rules;
    }

    /**
     * Nombres en español de la ficha técnica, las emisiones y el consumo en los errores.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [
            'emissions_co2' => 'el CO₂',
            'official_consumption' => 'el consumo oficial',
        ];

        foreach (TechnicalSheet::attributes() as $field => $label) {
            $attributes["specs.{$field}"] = $label;
        }

        return $attributes;
    }

    protected function confirmRules(): array
    {
        return [
            'confirmar' => ['nullable', 'array'],
            'confirmar.*' => ['string', 'max:50'],
        ];
    }

    /**
     * Comprueba los campos del coche con la clase única (ok / dudoso / no_valido).
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $checker = app(VehicleFieldChecker::class);
                // En el alta y la edición la matrícula y el bastidor son los del propio coche.
                $canonical = $checker->canonicalFromVehicle($this->validated());
                $results = $checker->check($canonical);
                $confirmed = is_array($this->input('confirmar')) ? $this->input('confirmar') : [];

                foreach ($results as $field => $result) {
                    if ($result['estado'] === VehicleFieldChecker::OK) {
                        continue;
                    }

                    if ($result['estado'] === VehicleFieldChecker::DUDOSO && in_array($field, $confirmed, true)) {
                        continue;
                    }

                    $key = $checker->fieldForVehicle($field);
                    $message = (string) ($result['motivo'] ?? 'Revisa este dato.');

                    if ($result['estado'] === VehicleFieldChecker::DUDOSO) {
                        $message .= ' Si es correcto, confírmalo.';
                    }

                    $validator->errors()->add($key, $message);
                }
            },
        ];
    }
}
