<?php

namespace App\Modules\Expenses\Http\Requests;

use App\Modules\Expenses\Models\VehicleExpense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveExpenseRequest extends FormRequest
{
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
        ];
    }

    public function messages(): array
    {
        return [
            'spent_at.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }
}
