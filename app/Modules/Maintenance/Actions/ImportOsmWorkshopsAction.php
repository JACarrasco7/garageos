<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Support\OsmWorkshopData;
use App\Modules\Maintenance\Support\WorkshopMatching;

/**
 * Importa talleres desde un fichero JSON de Overpass (OpenStreetMap) ya descargado.
 * Las fichas quedan sin dueño y las que ya ha reclamado un taller no se tocan.
 */
class ImportOsmWorkshopsAction
{
    public function __construct(private readonly OsmWorkshopData $data) {}

    /**
     * @return array{created: int, updated: int, claimed: int, skipped: list<array{id: string, reason: string}>}
     */
    public function execute(string $path): array
    {
        $elements = $this->data->elements($path);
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
            $id = $this->data->elementId($element);
            $attributes = $this->data->attributes($element);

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
}
