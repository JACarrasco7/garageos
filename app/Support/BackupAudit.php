<?php

namespace App\Support;

class BackupAudit
{
    /**
     * Avisos de configuración de copias que en producción dejarían los datos sin proteger.
     *
     * @param  array<int, string>  $disks
     * @return array<int, string>
     */
    public static function warnings(array $disks, ?string $password): array
    {
        $warnings = [];

        if (array_values($disks) === ['local']) {
            $warnings[] = 'Copias: en producción el único disco de copia es local; añade un disco fuera del servidor.';
        }

        if (blank($password)) {
            $warnings[] = 'Copias: en producción falta BACKUP_ARCHIVE_PASSWORD; las copias no van cifradas.';
        }

        return $warnings;
    }
}
