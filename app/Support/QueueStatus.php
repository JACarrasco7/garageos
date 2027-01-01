<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Trabajos pendientes y fallidos de la cola, sin exponer el payload (puede llevar datos privados).
 */
final class QueueStatus
{
    private const LIMIT = 20;

    /**
     * @return array{
     *     pending_count: int,
     *     failed_count: int,
     *     pending: array<int, array<string, mixed>>,
     *     failed: array<int, array<string, mixed>>
     * }
     */
    public static function summary(): array
    {
        return [
            'pending_count' => self::count('jobs'),
            'failed_count' => self::count('failed_jobs'),
            'pending' => self::pending(),
            'failed' => self::failed(),
        ];
    }

    private static function count(string $table): int
    {
        try {
            return (int) DB::table($table)->count();
        } catch (Throwable) {
            return 0;
        }
    }

    /** @return array<int, array<string, mixed>> */
    private static function pending(): array
    {
        try {
            return DB::table('jobs')
                ->orderBy('id')
                ->limit(self::LIMIT)
                ->get(['id', 'queue', 'payload', 'attempts', 'available_at', 'created_at'])
                ->map(fn ($job) => [
                    'id' => (int) $job->id,
                    'name' => self::jobName((string) $job->payload),
                    'queue' => (string) $job->queue,
                    'attempts' => (int) $job->attempts,
                    'available_at' => self::date($job->available_at),
                    'created_at' => self::date($job->created_at),
                ])
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    private static function failed(): array
    {
        try {
            return DB::table('failed_jobs')
                ->orderByDesc('failed_at')
                ->orderByDesc('id')
                ->limit(self::LIMIT)
                ->get(['id', 'queue', 'payload', 'exception', 'failed_at'])
                ->map(fn ($job) => [
                    'id' => (int) $job->id,
                    'name' => self::jobName((string) $job->payload),
                    'queue' => (string) $job->queue,
                    'error' => SafeText::firstLine((string) $job->exception),
                    'failed_at' => $job->failed_at ? Carbon::parse((string) $job->failed_at)->toIso8601String() : null,
                ])
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    private static function jobName(string $payload): string
    {
        $decoded = json_decode($payload, true);
        $name = is_array($decoded) ? ($decoded['displayName'] ?? null) : null;

        return is_string($name) && $name !== '' ? SafeText::clean($name, 140) : 'Trabajo';
    }

    private static function date(mixed $timestamp): ?string
    {
        return is_numeric($timestamp)
            ? Carbon::createFromTimestamp((int) $timestamp)->toIso8601String()
            : null;
    }
}
