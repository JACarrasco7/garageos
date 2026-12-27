<?php

namespace App\Modules\Trips\Support;

use App\Modules\Trips\Models\TripRoute;
use Illuminate\Support\Str;

class GpxExporter
{
    private const GPX_NAMESPACE = 'http://www.topografix.com/GPX/1/1';

    public static function forRoute(TripRoute $route): string
    {
        $namespace = self::GPX_NAMESPACE;
        $name = self::escape($route->title);
        $description = $route->description ? "\n    <desc>".self::escape($route->description).'</desc>' : '';
        $points = collect($route->points)
            ->map(fn (array $point) => sprintf('      <trkpt lat="%.7F" lon="%.7F"/>', $point[0], $point[1]))
            ->implode("\n");

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<gpx version="1.1" creator="GarageOS" xmlns="{$namespace}">
  <metadata>
    <name>{$name}</name>{$description}
  </metadata>
  <trk>
    <name>{$name}</name>
    <trkseg>
{$points}
    </trkseg>
  </trk>
</gpx>
XML;
    }

    public static function filename(TripRoute $route): string
    {
        $slug = Str::slug($route->title);

        return ($slug !== '' ? $slug : 'ruta').'.gpx';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
