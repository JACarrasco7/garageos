<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Enums\FuelType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EngineSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $fuel = $this->query('fuel');

        if (is_string($fuel)) {
            $normalized = Str::of($fuel)->ascii()->lower()->trim()->value();

            $this->merge(['fuel' => $normalized === '' ? null : $normalized]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'brand' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'fuel' => ['nullable', Rule::enum(FuelType::class)->except(FuelType::Other)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'brand.required' => 'Falta la marca.',
            'model.required' => 'Falta el modelo.',
            'year.integer' => 'El año no es válido.',
            'year.min' => 'El año no es válido.',
            'year.max' => 'El año no puede ser futuro.',
            'fuel.enum' => 'El tipo de combustible no es válido.',
        ];
    }
}
