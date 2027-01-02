<?php

namespace App\Modules\Expenses\Http\Requests;

use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Vehicle\Http\Requests\Concerns\ChecksKmConfirmation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveExpenseRequest extends FormRequest
{
    use ChecksKmConfirmation;

    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle') ?? $this->route('expense')->vehicle;

        return Gate::allows('update', $vehicle->garage);
    }

    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(VehicleExpense::CATEGORIES)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'spent_at' => ['required', 'date', 'before_or_equal:today'],
            'km' => ['nullable', 'integer', 'min:1', 'max:9999999'],
            'litres' => ['nullable', 'numeric', 'gt:0', 'max:9999'],
            'notes' => ['nullable', 'string', 'max:255'],
            'confirmar_km' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $vehicle = $this->route('vehicle') ?? $this->route('expense')?->vehicle;
            $km = $this->filled('km') ? $this->integer('km') : null;
            $date = $this->filled('spent_at') ? (string) $this->input('spent_at') : null;

            if ($vehicle !== null) {
                $this->checkKmConfirmation($validator, 'km', $vehicle, $km, $date);
            }
        }];
    }

    public function messages(): array
    {
        return [
            'spent_at.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }
}
