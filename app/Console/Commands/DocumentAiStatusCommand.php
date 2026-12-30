<?php

namespace App\Console\Commands;

use App\Modules\Documents\Support\DocumentAiStats;
use Illuminate\Console\Command;

class DocumentAiStatusCommand extends Command
{
    protected $signature = 'documentos:estado';

    protected $description = 'Muestra los usos y fallos de hoy del lector de documentos por modelo';

    public function handle(DocumentAiStats $stats): int
    {
        $today = $stats->today();

        $this->line('Usos y fallos de hoy ('.now()->toDateString().'):');

        if ($today === []) {
            $this->line('Hoy no hay lecturas registradas.');
        } else {
            foreach ($today as $entry) {
                $this->line("- {$entry['provider']} | {$entry['model']}: {$entry['usos']} usos, {$entry['fallos']} fallos");
            }
        }

        $this->line('DeepSeek usos hoy: '.$stats->deepseekUsesToday());

        return self::SUCCESS;
    }
}
