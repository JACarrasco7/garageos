<?php

namespace App\Modules\Vehicle\Support;

/**
 * Qué se puede ver y hacer al compartir un coche, tanto con una invitación como con un enlace público.
 */
class SharePermissions
{
    public const VIEW = [
        'history',
        'photos',
        'invoices',
        'documents',
        'expenses',
        'private',
        'issues',
        'alerts',
        'km',
    ];

    public const ACTIONS = [
        'add_maintenance',
        'update_km',
        'add_issues',
    ];

    public const COLUMNS = [
        'history' => 'can_view_history',
        'photos' => 'can_view_photos',
        'invoices' => 'can_view_invoices',
        'documents' => 'can_view_documents',
        'expenses' => 'can_view_expenses',
        'private' => 'can_view_private',
        'issues' => 'can_view_issues',
        'alerts' => 'can_view_alerts',
        'km' => 'can_view_km',
        'add_maintenance' => 'can_add_maintenance',
        'update_km' => 'can_update_km',
        'add_issues' => 'can_add_issues',
    ];

    public const MEMBER_PRESETS = [
        'casa' => [
            'history' => true,
            'photos' => true,
            'invoices' => true,
            'documents' => true,
            'expenses' => true,
            'private' => true,
            'issues' => true,
            'alerts' => true,
            'km' => true,
            'add_maintenance' => true,
            'update_km' => true,
            'add_issues' => true,
        ],
        'mirar' => [
            'history' => true,
            'photos' => false,
            'invoices' => false,
            'documents' => false,
            'expenses' => false,
            'private' => false,
            'issues' => true,
            'alerts' => true,
            'km' => true,
            'add_maintenance' => false,
            'update_km' => false,
            'add_issues' => false,
        ],
    ];

    public const LINK_PRESETS = [
        'comprador' => [
            'history' => true,
            'photos' => true,
            'invoices' => false,
            'documents' => false,
            'expenses' => false,
            'private' => false,
            'issues' => false,
            'alerts' => false,
            'km' => true,
        ],
    ];

    /** @return array<string, bool> */
    public static function blank(bool $withActions = true): array
    {
        $keys = $withActions ? [...self::VIEW, ...self::ACTIONS] : self::VIEW;

        return array_fill_keys($keys, false);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, array<string, bool>>  $presets
     * @return array<string, bool>
     */
    public static function resolve(array $input, array $presets, string $defaultPreset, ?array $base = null): array
    {
        $withActions = self::hasActions($presets);
        $preset = $input['preset'] ?? null;

        if ($preset !== null && isset($presets[$preset])) {
            $resolved = $presets[$preset];
        } elseif ($base !== null) {
            $resolved = $base;
        } else {
            $resolved = $presets[$defaultPreset] ?? self::blank($withActions);
        }

        $given = $input['permissions'] ?? [];
        $keys = $withActions ? [...self::VIEW, ...self::ACTIONS] : self::VIEW;

        foreach ($keys as $key) {
            if (is_array($given) && array_key_exists($key, $given)) {
                $resolved[$key] = (bool) $given[$key];
            }
        }

        return array_intersect_key($resolved, array_flip($keys));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, bool>
     */
    public static function forMember(array $input, ?array $base = null): array
    {
        return self::resolve($input, self::MEMBER_PRESETS, 'mirar', $base);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, bool>
     */
    public static function forLink(array $input, ?array $base = null): array
    {
        return self::resolve($input, self::LINK_PRESETS, 'comprador', $base);
    }

    /**
     * @param  array<string, bool>  $permissions
     * @return array<string, bool>
     */
    public static function toColumns(array $permissions, bool $withActions = true): array
    {
        $columns = [];

        foreach (self::COLUMNS as $key => $column) {
            if (! $withActions && in_array($key, self::ACTIONS, true)) {
                continue;
            }

            $columns[$column] = (bool) ($permissions[$key] ?? false);
        }

        return $columns;
    }

    /**
     * @return array<string, bool>
     */
    public static function fromModel(object $model, bool $withActions = true): array
    {
        $permissions = [];

        foreach (self::COLUMNS as $key => $column) {
            if (! $withActions && in_array($key, self::ACTIONS, true)) {
                continue;
            }

            $permissions[$key] = (bool) ($model->{$column} ?? false);
        }

        return $permissions;
    }

    public static function maskPlate(string $plate): string
    {
        $clean = preg_replace('/[\s-]+/', '', trim($plate)) ?? '';

        if ($clean === '') {
            return '';
        }

        $length = mb_strlen($clean);

        if ($length <= 2) {
            return str_repeat('•', $length);
        }

        if ($length <= 4) {
            return mb_substr($clean, 0, 1).str_repeat('•', $length - 2).mb_substr($clean, -1);
        }

        $middle = max(2, $length - 4);

        return mb_substr($clean, 0, 2).str_repeat('•', $middle - 1).' •'.mb_substr($clean, -2);
    }

    /** @param array<string, array<string, bool>> $presets */
    private static function hasActions(array $presets): bool
    {
        $first = reset($presets);

        return is_array($first) && array_key_exists('add_maintenance', $first);
    }
}
