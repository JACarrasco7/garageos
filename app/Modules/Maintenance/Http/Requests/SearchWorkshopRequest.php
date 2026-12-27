<?php

namespace App\Modules\Maintenance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchWorkshopRequest extends FormRequest
{
    public const SORTS = ['rating', 'distance'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'service' => ['nullable', 'string', 'max:50'],
            'brand' => ['nullable', 'string', 'max:50'],
            'min_rating' => ['nullable', 'numeric', 'between:1,5'],
            'distance' => ['nullable', 'numeric', 'between:1,500'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'lat' => ['nullable', 'required_with:lng,distance', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat,distance', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Filtros normalizados. La ubicación solo vive en esta petición: no se guarda en sesión ni en base de datos.
     */
    public function criteria(): array
    {
        $data = $this->validated();
        $text = fn (string $key) => filled($data[$key] ?? null) ? trim($data[$key]) : null;
        $number = fn (string $key) => isset($data[$key]) ? (float) $data[$key] : null;
        $lat = $number('lat');
        $lng = $number('lng');
        $sort = $data['sort'] ?? 'rating';

        return [
            'search' => $text('search'),
            'service' => $text('service'),
            'brand' => $text('brand'),
            'min_rating' => $number('min_rating'),
            'distance' => $number('distance'),
            // Sin ubicación no hay forma de ordenar por cercanía: se queda en nota.
            'sort' => $sort === 'distance' && $lat !== null && $lng !== null ? 'distance' : 'rating',
            'lat' => $lat,
            'lng' => $lng,
        ];
    }
}
