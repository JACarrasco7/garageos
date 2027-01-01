<?php

namespace App\Support;

use Spatie\Backup\BackupDestination\BackupDestination;
use Throwable;

/**
 * Última copia disponible en los discos configurados, sin enseñar rutas ni claves.
 */
final class BackupStatus
{
    private const STALE_AFTER_DAYS = 2;

    /** @return array{date: ?string, disk: ?string, size_mb: ?float, stale: bool} */
    public static function latest(): array
    {
        $name = (string) config('backup.backup.name', 'garageos');
        $newest = null;
        $newestDisk = null;

        foreach ((array) config('backup.backup.destination.disks', []) as $disk) {
            try {
                $destination = BackupDestination::create((string) $disk, $name);

                if (! $destination->isReachable()) {
                    continue;
                }

                $backup = $destination->newestBackup();

                if ($backup === null) {
                    continue;
                }

                if ($newest === null || $backup->date()->greaterThan($newest->date())) {
                    $newest = $backup;
                    $newestDisk = (string) $disk;
                }
            } catch (Throwable) {
                continue;
            }
        }

        if ($newest === null) {
            return ['date' => null, 'disk' => null, 'size_mb' => null, 'stale' => true];
        }

        return [
            'date' => $newest->date()->toIso8601String(),
            'disk' => $newestDisk,
            'size_mb' => round($newest->sizeInBytes() / 1_048_576, 1),
            'stale' => $newest->date()->lt(now()->subDays(self::STALE_AFTER_DAYS)),
        ];
    }
}
