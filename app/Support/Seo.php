<?php

namespace App\Support;

final class Seo
{
    public const DEFAULT_IMAGE = 'images/og-default.png';

    public const DEFAULT_IMAGE_WIDTH = 1200;

    public const DEFAULT_IMAGE_HEIGHT = 630;

    public static function image(?string $image = null): string
    {
        return $image ?: asset(self::DEFAULT_IMAGE);
    }

    public static function json(mixed $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn (array $item, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'url' => $item['url'],
            ])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<int, array<string, mixed>>
     */
    public static function entities(array $meta): array
    {
        $jsonld = $meta['jsonld'] ?? [];

        if ($jsonld === []) {
            return [];
        }

        return array_is_list($jsonld) ? $jsonld : [$jsonld];
    }
}
