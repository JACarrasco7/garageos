<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Support\OsmWorkshopData;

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
        $existing = Workshop::query()
            ->where('source', Workshop::SOURCE_OSM)
            ->whereNotNull('source_id')
            ->get(['id', 'source_id', 'user_id'])
            ->keyBy('source_id');
        $result = ['created' => 0, 'updated' => 0, 'claimed' => 0, 'skipped' => []];

        foreach ($elements as $element) {
            $id = $this->data->elementId($element);
            $attributes = $this->data->attributes($element);

            if (is_string($attributes)) {
                $result['skipped'][] = ['id' => $id, 'reason' => $attributes];

                continue;
            }

            $current = $existing->get($id);

            if ($current !== null) {
                if ($current->user_id !== null) {
                    $result['claimed']++;

                    continue;
                }

                Workshop::query()->whereKey($current->id)->update($attributes);
                $result['updated']++;

                continue;
            }

            $workshop = Workshop::query()->create([
                ...$attributes,
                'source' => Workshop::SOURCE_OSM,
                'source_id' => $id,
            ]);
            $existing->put($id, $workshop);
            $result['created']++;
        }

        return $result;
    }
}
