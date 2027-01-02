<?php

namespace App\Console\Commands;

use App\Modules\Maintenance\Actions\MergeDuplicateWorkshopsAction;
use App\Modules\Maintenance\Models\Workshop;
use Illuminate\Console\Command;

class MergeDuplicateWorkshopsCommand extends Command
{
    protected $signature = 'workshops:merge-duplicates
        {--dry-run : Muestra lo que se uniría sin tocar nada (es el modo por defecto)}
        {--apply : Une de verdad las fichas duplicadas}';

    protected $description = 'Une talleres duplicados (mismo nombre sin tildes y mismo teléfono o menos de 100 m) en la ficha con dueño o más datos';

    public function handle(MergeDuplicateWorkshopsAction $action): int
    {
        if ($this->option('apply') && $this->option('dry-run')) {
            $this->error('Elige una sola opción: --dry-run o --apply.');

            return self::FAILURE;
        }

        $result = $action->execute(apply: (bool) $this->option('apply'));

        if ($result['merges'] === [] && $result['manual'] === []) {
            $this->info('No hay talleres duplicados.');

            return self::SUCCESS;
        }

        foreach ($result['merges'] as $merge) {
            $removed = collect($merge['remove'])
                ->map(fn (Workshop $workshop) => "«{$workshop->name}» (nº {$workshop->id})")
                ->implode(', ');

            $this->line(sprintf(
                '%s «%s» (nº %d), que absorbe a %s: %d opiniones, %d trabajos, %d presupuestos y %d reclamaciones.',
                $result['applied'] ? 'Se ha unido' : 'Se uniría',
                $merge['keep']->name,
                $merge['keep']->id,
                $removed,
                $merge['reviews'],
                $merge['entries'],
                $merge['quotes'],
                $merge['claims'],
            ));
        }

        foreach ($result['manual'] as $group) {
            $listed = collect($group)
                ->map(fn (Workshop $workshop) => sprintf(
                    '«%s» (nº %d%s)',
                    $workshop->name,
                    $workshop->id,
                    $workshop->user ? ', de '.$workshop->user->name : '',
                ))
                ->implode(' y ');

            $this->warn(sprintf('Revisar a mano %s: tienen dueños distintos.', $listed));
        }

        if ($result['merges'] !== []) {
            if ($result['applied']) {
                $this->info(sprintf('Fichas duplicadas unidas: %d.', count($result['merges'])));
            } else {
                $this->info('Simulación sin cambios. Repite el comando con --apply para unir las fichas.');
            }
        }

        return self::SUCCESS;
    }
}
