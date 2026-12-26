<?php

namespace App\Console\Commands;

use App\Modules\Vehicle\Actions\ImportEngineVariantsAction;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportEngineVariantsCommand extends Command
{
    protected $signature = 'engines:import {file : Fichero CSV con los motores}';

    protected $description = 'Importa el catálogo de motores desde un CSV oficial (DGT o BOE)';

    public function handle(ImportEngineVariantsAction $importer): int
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
            $this->warn("Línea {$skip['line']}: {$skip['reason']}");
        }

        $this->info(sprintf(
            'Motores creados: %d. Actualizados: %d. Descartados: %d.',
            $result['created'],
            $result['updated'],
            count($result['skipped']),
        ));

        return self::SUCCESS;
    }
}
