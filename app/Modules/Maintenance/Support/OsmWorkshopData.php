<?php

namespace App\Modules\Maintenance\Support;

use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * Lee los talleres públicos de OpenStreetMap desde un fichero JSON de Overpass.
 */
class OsmWorkshopData
{
    private const MAX_LENGTHS = [
        'name' => 100,
        'address' => 200,
        'city' => 100,
        'province' => 255,
        'phone' => 20,
        'email' => 150,
        'website' => 255,
        'opening_hours' => 500,
    ];

    public function elements(string $path): array
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            throw new InvalidArgumentException("No se puede leer el fichero: {$path}");
        }

        $decoded = json_decode($contents, true);

        if (! is_array($decoded) || ! is_array($decoded['elements'] ?? null)) {
            throw new InvalidArgumentException('El fichero no es una respuesta JSON de Overpass válida: falta la lista «elements».');
        }

        return array_values($decoded['elements']);
    }

    public function elementId(mixed $element): string
    {
        $type = is_array($element) ? $this->text($element['type'] ?? null) : null;
        $id = is_array($element) && (is_int($element['id'] ?? null) || is_string($element['id'] ?? null))
            ? $this->text((string) $element['id'])
            : null;

        return $type !== null && $id !== null ? "{$type}/{$id}" : '?';
    }

    /**
     * @return array<string, mixed>|string Atributos listos para guardar o el motivo para descartar.
     */
    public function attributes(mixed $element): array|string
    {
        if (! is_array($element) || ! is_array($element['tags'] ?? null)) {
            return 'No es un taller con etiquetas';
        }

        $tags = $element['tags'];
        $name = $this->text($tags['name'] ?? null);

        if ($name === null) {
            return 'Sin nombre';
        }

        $coordinates = $this->coordinates($element);

        if ($coordinates === null) {
            return 'Sin coordenadas';
        }

        $data = [
            'name' => $name,
            'address' => $this->address($tags),
            'city' => $this->limited($this->text($tags['addr:city'] ?? null), 'city'),
            'province' => $this->limited($this->text($tags['addr:province'] ?? null), 'province'),
            'lat' => $coordinates[0],
            'lng' => $coordinates[1],
            'phone' => $this->limited($this->first($tags['phone'] ?? null) ?? $this->first($tags['contact:phone'] ?? null), 'phone'),
            'email' => $this->email($tags),
            'website' => $this->website($tags),
            'opening_hours' => $this->limited($this->text($tags['opening_hours'] ?? null), 'opening_hours'),
            'is_verified' => true,
            'user_id' => null,
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:'.self::MAX_LENGTHS['name']],
            'address' => ['nullable', 'string', 'max:'.self::MAX_LENGTHS['address']],
            'city' => ['nullable', 'string', 'max:'.self::MAX_LENGTHS['city']],
            'province' => ['nullable', 'string', 'max:'.self::MAX_LENGTHS['province']],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:'.self::MAX_LENGTHS['phone']],
            'email' => ['nullable', 'email', 'max:'.self::MAX_LENGTHS['email']],
            'website' => ['nullable', 'url:http,https', 'max:'.self::MAX_LENGTHS['website']],
            'opening_hours' => ['nullable', 'string', 'max:'.self::MAX_LENGTHS['opening_hours']],
        ]);

        if ($validator->fails()) {
            return 'Datos no válidos: '.implode(', ', array_keys($validator->errors()->toArray()));
        }

        return $data;
    }

    /**
     * Datos públicos originales de un taller importado, o null si no está en el fichero.
     *
     * @return array<string, mixed>|null
     */
    public function attributesForSource(string $sourceId, ?string $path = null): ?array
    {
        $path ??= database_path('data/osm-talleres.json');

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        try {
            $elements = $this->elements($path);
        } catch (InvalidArgumentException) {
            return null;
        }

        foreach ($elements as $element) {
            if ($this->elementId($element) !== $sourceId) {
                continue;
            }

            $attributes = $this->attributes($element);

            return is_array($attributes) ? $attributes : null;
        }

        return null;
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    private function coordinates(array $element): ?array
    {
        $source = ($element['type'] ?? null) === 'node' ? $element : ($element['center'] ?? null);

        if (! is_array($source)) {
            return null;
        }

        $lat = $source['lat'] ?? null;
        $lng = $source['lon'] ?? null;

        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }

        $lat = (float) $lat;
        $lng = (float) $lng;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }

        return [round($lat, 7), round($lng, 7)];
    }

    private function address(array $tags): ?string
    {
        $street = $this->text($tags['addr:street'] ?? null);
        $number = $this->text($tags['addr:housenumber'] ?? null);
        $composed = $this->text(trim(($street ?? '').' '.($number ?? '')));

        return $this->limited($composed ?? $this->text($tags['addr:full'] ?? null), 'address');
    }

    private function email(array $tags): ?string
    {
        $email = $this->first($tags['email'] ?? null) ?? $this->first($tags['contact:email'] ?? null);

        if ($email === null || mb_strlen($email) > self::MAX_LENGTHS['email'] || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return $email;
    }

    private function website(array $tags): ?string
    {
        $website = $this->first($tags['website'] ?? null) ?? $this->first($tags['contact:website'] ?? null);

        if ($website === null) {
            return null;
        }

        $url = preg_match('#^https?://#i', $website) === 1 ? $website : 'https://'.$website;

        if (mb_strlen($url) > self::MAX_LENGTHS['website'] || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $url;
    }

    private function limited(?string $value, string $field): ?string
    {
        if ($value === null || mb_strlen($value) > self::MAX_LENGTHS[$field]) {
            return null;
        }

        return $value;
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function first(mixed $value): ?string
    {
        $text = $this->text($value);

        return $text === null ? null : $this->text(explode(';', $text)[0]);
    }
}
