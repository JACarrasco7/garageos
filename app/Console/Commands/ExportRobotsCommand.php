<?php

namespace App\Console\Commands;

use App\Support\RobotsTxt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportRobotsCommand extends Command
{
    protected $signature = 'robots:export {--path= : Ruta de salida (por defecto public/robots.txt)}';

    protected $description = 'Genera el robots.txt físico con la dirección de APP_URL';

    public function handle(): int
    {
        $path = (string) ($this->option('path') ?: RobotsTxt::path());
        File::ensureDirectoryExists(dirname($path));
        File::put($path, RobotsTxt::content(RobotsTxt::sitemapUrlFromAppUrl()));

        $this->info("robots.txt generado en {$path}");

        return self::SUCCESS;
    }
}
