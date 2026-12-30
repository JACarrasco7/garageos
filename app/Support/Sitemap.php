<?php

namespace App\Support;

use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Guides\Models\Guide;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use Illuminate\Support\Collection;

/**
 * Direcciones públicas que merecen estar en el mapa del sitio: solo con contenido real.
 */
final class Sitemap
{
    /** @return Collection<int, array{loc: string, lastmod?: string}> */
    public static function urls(): Collection
    {
        $urls = collect([
            ['loc' => url('/')],
            ['loc' => route('guides.index')],
        ]);

        Guide::published()
            ->latest('updated_at')
            ->get(['slug', 'updated_at'])
            ->each(fn (Guide $guide) => $urls->push([
                'loc' => route('guides.show', $guide->slug),
                'lastmod' => $guide->updated_at->toDateString(),
            ]));

        $urls->push(['loc' => route('community.index')]);

        ForumTopic::visible()
            ->latest('last_activity_at')
            ->get(['slug', 'last_activity_at'])
            ->each(fn (ForumTopic $topic) => $urls->push([
                'loc' => route('community.show', $topic->slug),
                'lastmod' => $topic->last_activity_at?->toDateString(),
            ]));

        foreach (self::modelUrls() as $url) {
            $urls->push(['loc' => $url]);
        }

        $urls->push(['loc' => route('workshops.public')]);

        foreach (self::workshopsWithContent() as $workshop) {
            $urls->push([
                'loc' => route('workshops.public.show', $workshop),
                'lastmod' => $workshop->updated_at?->toDateString(),
            ]);
        }

        $urls->push(['loc' => route('privacy')]);
        $urls->push(['loc' => route('terms')]);

        return $urls->unique('loc')->values();
    }

    /** @return array<int, string> */
    private static function modelUrls(): array
    {
        $pairs = collect();

        ForumTopic::visible()
            ->whereNotNull('brand')
            ->whereNotNull('model')
            ->get(['brand', 'model'])
            ->each(fn (ForumTopic $topic) => $pairs->push([$topic->brand, $topic->model]));

        ClubCar::visible()
            ->with('vehicle:id,brand,model')
            ->get()
            ->each(fn (ClubCar $car) => $car->vehicle && $pairs->push([$car->vehicle->brand, $car->vehicle->model]));

        MaintenanceEntry::where('is_verified', true)
            ->whereHas('workshop', fn ($query) => $query->where('is_verified', true))
            ->whereHas('vehicle')
            ->with('vehicle:id,brand,model')
            ->get()
            ->each(fn (MaintenanceEntry $entry) => $entry->vehicle && $pairs->push([$entry->vehicle->brand, $entry->vehicle->model]));

        return $pairs
            ->map(fn (array $pair) => VehicleModelPage::url($pair[0], $pair[1]))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** @return Collection<int, Workshop> */
    private static function workshopsWithContent(): Collection
    {
        return Workshop::query()
            ->where('is_verified', true)
            ->withCount([
                'visibleReviews as visible_reviews_count',
                'maintenanceEntries as confirmed_jobs_count' => fn ($query) => $query->where('is_verified', true),
            ])
            ->get()
            ->filter(fn (Workshop $workshop) => $workshop->visible_reviews_count > 0
                || $workshop->confirmed_jobs_count > 0
                || filled($workshop->description)
                || filled($workshop->address)
                || filled($workshop->phone)
                || filled($workshop->email)
                || filled($workshop->website)
                || filled($workshop->opening_hours)
                || ! empty($workshop->services)
                || ! empty($workshop->brands))
            ->values();
    }
}
