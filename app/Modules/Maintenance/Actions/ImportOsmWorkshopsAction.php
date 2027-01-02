<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Support\WorkshopMatching;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * Importa talleres desde un fichero JSON de Overpass (OpenStreetMap) ya descargado.
 * Las fichas quedan sin dueño y las que ya ha reclamado un taller no se tocan.
 */
class ImportOsmWorkshopsAction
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

    /**
     * @return array{created: int, updated: int, claimed: int, skipped: list<array{id: string, reason: string}>}
     */
    public function execute(string $path): array
    {
        $elements = $this->elements($path);
        $known = Workshop::query()->get();
        $existing = $known
            ->filter(fn (Workshop $workshop) => $workshop->source === Workshop::SOURCE_OSM && $workshop->source_id !== null)
            ->keyBy('source_id');
        $byName = [];

        foreach ($known as $workshop) {
            $byName[WorkshopMatching::normalizedName((string) $workshop->name)][] = $workshop;
        }

        $result = ['created' => 0, 'updated' => 0, 'claimed' => 0, 'skipped' => []];

        foreach ($elements as $element) {
            $id = $this->elementId($element);
            $attributes = $this->attributes($element);

            if (is_string($attributes)) {
                $result['skipped'][] = ['id' => $id, 'reason' => $attributes];

                continue;
            }

            $name = WorkshopMatching::normalizedName((string) $attributes['name']);
            $current = $existing->get($id) ?? WorkshopMatching::matchingWorkshop($attributes, $byName[$name] ?? []);

            if ($current !== null) {
                if ($current->user_id !== null) {
                    $result['claimed']++;

                    continue;
                }

                $current->fill([
                    ...$attributes,
                    'source' => Workshop::SOURCE_OSM,
                    'source_id' => $id,
                ])->save();
                $existing->put($id, $current);
                $result['updated']++;

                continue;
            }

            $workshop = Workshop::query()->create([
                ...$attributes,
                'source' => Workshop::SOURCE_OSM,
                'source_id' => $id,
            ]);
            $existing->put($id, $workshop);
            $byName[$name][] = $workshop;
            $result['created']++;
        }

        return $result;
    }

    /**
     * @return list<mixed>
     */
    private function elements(string $path): array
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

    private function elementId(mixed $element): string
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
    private function attributes(mixed $element): array|string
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
