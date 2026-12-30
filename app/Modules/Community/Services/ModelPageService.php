<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Guides\Models\Guide;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Support\VehicleModelPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Todo lo que hay en GarageOS sobre un modelo: temas, coches del club, guías y talleres.
 * Solo lee contenido visible o publicado y nunca enseña matrículas, gastos ni datos privados.
 */
class ModelPageService
{
    private const TOPICS_PER_PAGE = 10;

    private const CARS_PER_PAGE = 12;

    private const GUIDES_PER_PAGE = 6;

    private const WORKSHOPS_PER_PAGE = 10;

    public function build(string $brand, string $model, ?User $user): ?array
    {
        $brandKey = VehicleModelPage::key($brand);
        $modelKey = VehicleModelPage::key($model);

        if ($brandKey === '' || $modelKey === '') {
            return null;
        }

        $ownVehicle = $user ? $this->ownVehicle($brandKey, $modelKey, $user) : null;
        [$brandName, $modelName] = $this->names($brandKey, $modelKey, $ownVehicle);

        return [
            'brand' => $brandName,
            'model' => $modelName,
            'url' => VehicleModelPage::url($brandName, $modelName),
            'forum_url' => route('community.index', ['brand' => $brandName, 'search' => $modelName]),
            'categories' => ForumTopic::CATEGORIES,
            'topics' => $this->topics($brandKey, $modelKey),
            'cars' => $this->cars($brandKey, $modelKey),
            'guides' => $this->guides($brandKey, $modelKey),
            'workshops' => $this->workshops($brandKey, $modelKey),
            'start' => $this->startLinks($brandName, $modelName, $ownVehicle),
        ];
    }

    private function topics(string $brandKey, string $modelKey): LengthAwarePaginator
    {
        return $this->whereModel(ForumTopic::visible()->with('author:id,name'), 'forum_topics', $brandKey, $modelKey)
            ->orderByRaw('CASE WHEN solution_reply_id IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id')
            ->paginate(self::TOPICS_PER_PAGE, ['*'], 'temas')
            ->withQueryString()
            ->through(fn (ForumTopic $topic) => $topic->summaryData());
    }

    private function cars(string $brandKey, string $modelKey): LengthAwarePaginator
    {
        return ClubCar::visible()
            ->with(['author:id,name', 'vehicle.photos'])
            ->withCount('likes')
            ->whereHas('vehicle', fn (Builder $query) => $this->whereModel($query, 'vehicles', $brandKey, $modelKey))
            ->latest()
            ->latest('id')
            ->paginate(self::CARS_PER_PAGE, ['*'], 'coches')
            ->withQueryString()
            ->through(function (ClubCar $car) {
                $photo = $car->vehicle->photos->first(fn (VehiclePhoto $photo) => ! $photo->isPrivate());

                return [
                    'id' => $car->id,
                    'name' => $car->name(),
                    'year' => $car->vehicle->year,
                    'author' => $car->authorShortName(),
                    'photo' => $photo?->url,
                    'likes' => $car->likes_count,
                ];
            });
    }

    private function guides(string $brandKey, string $modelKey): LengthAwarePaginator
    {
        $phrase = '%'.Str::slug($brandKey.' '.$modelKey).'%';

        return Guide::published()
            ->where(function (Builder $query) use ($phrase) {
                foreach (['title', 'summary', 'body'] as $column) {
                    $query->orWhereRaw(VehicleModelPage::column("guides.{$column}").' LIKE ?', [$phrase]);
                }
            })
            ->latest('published_at')
            ->latest('id')
            ->paginate(self::GUIDES_PER_PAGE, ['*'], 'guias')
            ->withQueryString()
            ->through(fn (Guide $guide) => [
                ...$guide->only(['id', 'title', 'slug', 'summary']),
                'updated_at' => $guide->updated_at->toIso8601String(),
            ]);
    }

    private function workshops(string $brandKey, string $modelKey): LengthAwarePaginator
    {
        $confirmedForModel = function (Builder $query) use ($brandKey, $modelKey) {
            $query->where('maintenance_entries.is_verified', true)
                ->whereHas('vehicle', fn (Builder $vehicle) => $this->whereModel($vehicle, 'vehicles', $brandKey, $modelKey));
        };

        return Workshop::query()
            ->where('is_verified', true)
            ->whereHas('maintenanceEntries', $confirmedForModel)
            ->withAvg('visibleReviews as reviews_avg_rating', 'rating')
            ->withCount('visibleReviews as reviews_count')
            ->withCount(['maintenanceEntries as model_jobs_count' => $confirmedForModel])
            ->orderByDesc('model_jobs_count')
            ->orderBy('name')
            ->paginate(self::WORKSHOPS_PER_PAGE, ['*'], 'talleres')
            ->withQueryString()
            ->through(fn (Workshop $workshop) => [
                ...$workshop->only(['id', 'name', 'city', 'province']),
                'rating' => $workshop->reviews_avg_rating === null ? null : round((float) $workshop->reviews_avg_rating, 1),
                'reviews_count' => (int) $workshop->reviews_count,
                'jobs' => (int) $workshop->model_jobs_count,
            ]);
    }

    /** @return array{0: string, 1: string} */
    private function names(string $brandKey, string $modelKey, ?Vehicle $ownVehicle): array
    {
        $topic = $this->whereModel(ForumTopic::visible(), 'forum_topics', $brandKey, $modelKey)->first(['brand', 'model']);

        if ($topic !== null) {
            return [$topic->brand, $topic->model];
        }

        $car = ClubCar::visible()
            ->whereHas('vehicle', fn (Builder $query) => $this->whereModel($query, 'vehicles', $brandKey, $modelKey))
            ->with('vehicle:id,brand,model')
            ->first();

        if ($car?->vehicle !== null) {
            return [$car->vehicle->brand, $car->vehicle->model];
        }

        if ($ownVehicle !== null) {
            return [$ownVehicle->brand, $ownVehicle->model];
        }

        return [
            Str::title(str_replace('-', ' ', $brandKey)),
            Str::title(str_replace('-', ' ', $modelKey)),
        ];
    }

    private function ownVehicle(string $brandKey, string $modelKey, User $user): ?Vehicle
    {
        return $this->whereModel(
            Vehicle::query()
                ->whereHas('garage', fn (Builder $query) => $query->where('user_id', $user->id))
                ->active(),
            'vehicles',
            $brandKey,
            $modelKey,
        )->first(['id', 'brand', 'model']);
    }

    private function startLinks(string $brand, string $model, ?Vehicle $ownVehicle): array
    {
        $newTopic = [
            'label' => 'Abrir un tema',
            'href' => route('community.create', ['brand' => $brand, 'model' => $model]),
        ];

        return [
            'topics' => $newTopic,
            'cars' => $ownVehicle !== null
                ? ['label' => 'Enseñar mi coche en el club', 'href' => route('club.edit', $ownVehicle)]
                : ['label' => 'Ver el club', 'href' => route('club.index')],
            'guides' => ['label' => 'Preguntar en el foro', 'href' => $newTopic['href']],
            'workshops' => $ownVehicle !== null
                ? ['label' => 'Pedir presupuesto', 'href' => route('quotes.create', ['vehicle' => $ownVehicle->id])]
                : ['label' => 'Buscar talleres', 'href' => route('workshops.public')],
        ];
    }

    private function whereModel(Builder $query, string $table, string $brandKey, string $modelKey): Builder
    {
        return $query
            ->whereRaw(VehicleModelPage::column("{$table}.brand").' = ?', [$brandKey])
            ->whereRaw(VehicleModelPage::column("{$table}.model").' = ?', [$modelKey]);
    }
}
