<?php

namespace App\Console\Commands;

use App\Modules\Maintenance\Actions\ImportOsmWorkshopsAction;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportOsmWorkshopsCommand extends Command
{
    protected $signature = 'workshops:import-osm {file : Fichero JSON de Overpass ya descargado}';

    protected $description = 'Importa talleres de OpenStreetMap desde un fichero JSON de Overpass';

    public function handle(ImportOsmWorkshopsAction $importer): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path) || ! is_readable($path)) {
            $this->error("No se puede leer el fichero: {$path}");

            return self::FAILURE;
        }

        try {
            $result = $importer->execute($path);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($result['skipped'] as $skip) {
            $this->warn("Elemento {$skip['id']}: {$skip['reason']}");
        }

        $this->info(sprintf(
            'Talleres creados: %d. Actualizados: %d. Reclamados sin tocar: %d. Descartados: %d.',
            $result['created'],
            $result['updated'],
            $result['claimed'],
            count($result['skipped']),
        ));

        return self::SUCCESS;
    }
}
