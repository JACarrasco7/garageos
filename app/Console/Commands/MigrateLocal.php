<?php

namespace App\Console\Commands;

use Database\Seeders\GuideSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Aplica las migraciones pendientes en el PC de desarrollo, siempre con una copia de la base antes.
 */
class MigrateLocal extends Command
{
    protected $signature = 'app:migrate-local {--guides : Carga también las guías iniciales como borrador}';

    protected $description = 'Copia la base de datos local y aplica las migraciones pendientes';

    public function handle(): int
    {
        $connection = DB::connection();
        $config = $connection->getConfig();

        if (! app()->isLocal() || ! in_array($config['host'] ?? '', ['127.0.0.1', 'localhost', '::1'], true)) {
            $this->error('Solo funciona con APP_ENV=local y una base de datos en este mismo equipo.');

            return self::FAILURE;
        }

        if ($connection->getDriverName() !== 'pgsql') {
            $this->error('La copia previa solo está preparada para PostgreSQL.');

            return self::FAILURE;
        }

        $dump = $this->backup($config);

        if ($dump === null) {
            $this->error('No se ha podido hacer la copia, así que no se ha tocado nada.');

            return self::FAILURE;
        }

        $this->info('Copia hecha: '.$dump.' ('.number_format(filesize($dump) / 1024, 0, ',', '.').' KB)');

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        return $this->option('guides')
            ? $this->call('db:seed', ['--class' => GuideSeeder::class, '--force' => true])
            : self::SUCCESS;
    }

    private function backup(array $config): ?string
    {
        $binary = $this->pgDump();

        if ($binary === null) {
            $this->error('No encuentro pg_dump. Indica su carpeta en PG_DUMP_DIR.');

            return null;
        }

        $directory = storage_path('app/private/backups-local');
        File::ensureDirectoryExists($directory);
        $file = $directory.DIRECTORY_SEPARATOR.now()->format('Y-m-d_His').'.dump';

        $result = Process::timeout(300)
            ->env(['PGPASSWORD' => (string) $config['password']])
            ->run([
                $binary, '--format=custom', '--no-password',
                '--host='.$config['host'], '--port='.$config['port'], '--username='.$config['username'],
                '--file='.$file, $config['database'],
            ]);

        if ($result->failed() || ! is_file($file) || filesize($file) === 0) {
            $this->line($result->errorOutput());

            return null;
        }

        return $file;
    }

    private function pgDump(): ?string
    {
        $folder = rtrim((string) config('database.connections.pgsql.dump.dump_binary_path'), '/\\');

        $candidates = [
            $folder ? $folder.'/pg_dump.exe' : null,
            $folder ? $folder.'/pg_dump' : null,
            ...(glob('C:/laragon/bin/postgresql/*/bin/pg_dump.exe') ?: []),
            ...(glob('C:/Program Files/PostgreSQL/*/bin/pg_dump.exe') ?: []),
            '/usr/bin/pg_dump',
        ];

        // La versión más nueva: pg_dump puede copiar servidores más antiguos, pero no al revés.
        return collect($candidates)->filter(fn ($path) => $path && is_file($path))->sort(SORT_NATURAL)->last();
    }
}
