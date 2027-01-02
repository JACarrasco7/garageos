<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Maintenance\Http\Requests\SaveWorkshopReviewRequest;
use App\Modules\Maintenance\Http\Requests\SearchWorkshopPickerRequest;
use App\Modules\Maintenance\Http\Requests\SearchWorkshopRequest;
use App\Modules\Maintenance\Http\Requests\ShowWorkshopRequest;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopClaim;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Maintenance\Services\GooglePlacesReviews;
use App\Modules\Maintenance\Support\WorkshopFilterOptions;
use App\Modules\Maintenance\Support\WorkshopPicker;
use App\Modules\Maintenance\Support\WorkshopSearch;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PublicWorkshopController extends Controller
{
    public function index(SearchWorkshopRequest $request): Response
    {
        $criteria = $request->criteria();
        $search = new WorkshopSearch($criteria);
        $places = $search->places();
        $workshops = $search->workshops();
        $hasFilters = filled($criteria['search']) || filled($criteria['service']) || filled($criteria['brand'])
            || $criteria['min_rating'] !== null || $criteria['distance'] !== null || $criteria['lat'] !== null
            || $criteria['sort'] !== 'rating';

        return Inertia::render('Workshop/Index', [
            'meta' => [
                'title' => 'Talleres de coche',
                'description' => 'Directorio de talleres que confirman en tu historial los trabajos que te hacen, con opiniones de sus clientes.',
                'canonical' => route('workshops.public'),
                // Las búsquedas con filtros o sin resultados no se indexan.
                'private' => $hasFilters || $workshops->total() === 0,
                'jsonld' => [
                    Seo::breadcrumbs([
                        ['name' => 'Inicio', 'url' => url('/')],
                        ['name' => 'Talleres', 'url' => route('workshops.public')],
                    ]),
                    ...($workshops->isEmpty() ? [] : [[
                        '@context' => 'https://schema.org',
                        '@type' => 'ItemList',
                        'itemListElement' => collect($workshops->items())->values()->map(fn (array $workshop, int $index) => [
                            '@type' => 'ListItem',
                            'position' => $index + 1,
                            'url' => route('workshops.public.show', $workshop['id']),
                            'name' => $workshop['name'],
                        ])->all(),
                    ]]),
                ],
            ],
            // El mapa enseña todos los que salen en la búsqueda, no solo los de esta página.
            'places' => $places['items'],
            'placesTruncated' => $places['truncated'],
            'workshops' => $workshops,
            'filters' => $criteria,
            ...WorkshopFilterOptions::all(),
        ]);
    }

    public function search(SearchWorkshopPickerRequest $request, WorkshopPicker $picker): JsonResponse
    {
        return response()->json([
            'workshops' => $picker->search($request->validated('q')),
        ]);
    }

    public function show(ShowWorkshopRequest $request, Workshop $workshop, GooglePlacesReviews $googlePlaces): Response
    {
        $userId = $request->user()?->id;
        abort_unless($workshop->is_verified || ($userId !== null && $workshop->user_id === $userId) || $request->user()?->isSuperAdmin(), 404);

        $filter = $request->validated('type');

        $workshop->loadAvg('visibleReviews as reviews_avg_rating', 'rating')
            ->loadCount('visibleReviews as reviews_count');
        $clients = $this->confirmedClients($workshop);
        $reviews = $workshop->visibleReviews()
            ->with(['user:id,name', 'vehicle:id,brand,model'])
            ->when($filter, fn ($query) => $query->where('work_type', $filter))
            // Primero las opiniones de clientes cuyo trabajo confirmó el taller.
            ->when($clients !== [], fn ($query) => $query->orderByRaw(
                'CASE WHEN user_id IN ('.implode(',', array_fill(0, count($clients), '?')).') THEN 0 ELSE 1 END',
                $clients,
            ))
            ->latest()
            ->limit(50)
            ->get();
        $myReview = $userId ? $workshop->reviews()->where('user_id', $userId)->first(['rating', 'comment', 'work_type', 'vehicle_id', 'cost']) : null;
        $canReview = $userId !== null && $userId !== $workshop->user_id && $workshop->is_verified;
        $isUnowned = $workshop->isUnowned();
        $myClaim = $isUnowned && $userId !== null
            ? $workshop->claims()->where('user_id', $userId)->latest('id')->first(['status', 'created_at'])
            : null;
        $canClaim = $userId !== null
            && $isUnowned
            && $request->user()->workshop === null
            && $myClaim?->status !== WorkshopClaim::STATUS_PENDING;

        $url = route('workshops.public.show', $workshop);
        $presented = $this->present($workshop);

        return Inertia::render('Workshop/Show', [
            'meta' => [
                'title' => $workshop->name,
                'description' => filled($workshop->description)
                    ? Str::limit(Str::squish($workshop->description), 155)
                    : trim("Taller en {$workshop->city}".($workshop->province && $workshop->province !== $workshop->city ? ", {$workshop->province}" : '').'. Datos de contacto, servicios y opiniones de clientes.'),
                'canonical' => $url,
                // Una ficha sin comprobar solo la ve su dueño o un administrador.
                'private' => ! $workshop->is_verified,
                'jsonld' => $workshop->is_verified ? $this->workshopSchema($workshop, $presented, $reviews, $url) : [],
            ],
            'workshop' => [
                ...$this->present($workshop),
                ...$workshop->only(['address', 'phone', 'email', 'website', 'opening_hours', 'description', 'is_verified']),
                'services' => $workshop->services ?? [],
                'brands' => $workshop->brands ?? [],
                'place' => $workshop->lat === null ? null : $this->place($workshop),
                'is_unowned' => $isUnowned,
                'attribution' => $workshop->attribution(),
            ],
            'reviews' => $reviews->map(fn (WorkshopReview $review) => [
                ...$review->only(['id', 'rating', 'comment', 'work_type', 'reply']),
                'cost' => $review->cost === null ? null : (float) $review->cost,
                'vehicle' => $review->vehicle ? $review->vehicle->only(['brand', 'model']) : null,
                'author' => $review->user->shortName(),
                'date' => $review->updated_at->toDateString(),
                'is_client' => in_array($review->user_id, $clients, true),
                'is_mine' => $userId !== null && $userId === $review->user_id,
            ]),
            'typeCounts' => $workshop->visibleReviews()
                ->whereNotNull('work_type')
                ->selectRaw('work_type, COUNT(*) as total')
                ->groupBy('work_type')
                ->pluck('total', 'work_type')
                ->map(fn ($total, $type) => ['work_type' => $type, 'count' => (int) $total])
                ->sortBy('work_type')
                ->values(),
            'filter' => $filter,
            'myReview' => $myReview ? [
                ...$myReview->only(['rating', 'comment', 'work_type', 'vehicle_id']),
                'cost' => $myReview->cost === null ? null : (float) $myReview->cost,
            ] : null,
            'myVehicles' => $canReview ? Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $userId))
                ->orderBy('brand')->orderBy('model')->get(['id', 'brand', 'model'])
                ->map(fn (Vehicle $vehicle) => $vehicle->only(['id', 'brand', 'model'])) : [],
            'canReview' => $canReview,
            'isOwner' => $userId !== null && $userId === $workshop->user_id,
            'canClaim' => $canClaim,
            'myClaim' => $myClaim ? [
                'status' => $myClaim->status,
                'date' => $myClaim->created_at->toDateString(),
            ] : null,
            'googleReviewsEnabled' => $googlePlaces->configured(),
        ]);
    }

    public function googleReviews(Request $request, Workshop $workshop, GooglePlacesReviews $googlePlaces): JsonResponse
    {
        $userId = $request->user()?->id;
        abort_unless($workshop->is_verified || ($userId !== null && $workshop->user_id === $userId) || $request->user()?->isSuperAdmin(), 404);

        $result = $googlePlaces->reviewsFor($workshop);

        return match ($result['status']) {
            'unavailable' => response()->json(['message' => 'Las reseñas de Google no están disponibles.'], 503),
            'not_found' => response()->json(['message' => 'No hemos encontrado este taller en Google.'], 404),
            'limit_reached' => response()->json(['message' => 'Hoy ya no podemos consultar más reseñas de Google. Inténtalo mañana.'], 429),
            'error' => response()->json(['message' => 'Google no ha respondido. Inténtalo un poco más tarde.'], 502),
            default => response()->json($result),
        };
    }

    public function review(SaveWorkshopReviewRequest $request, Workshop $workshop): RedirectResponse
    {
        if ($request->user()->isSuspended()) {
            return back()->with('error', User::SUSPENDED_ACTION_ERROR);
        }

        $workshop->reviews()->updateOrCreate(['user_id' => $request->user()->id], $request->validated());

        return back()->with('success', 'Gracias por tu opinión.');
    }

    /**
     * Datos estructurados reales del taller: contacto y opiniones que se ven en la ficha.
     *
     * @param  array<string, mixed>  $presented
     * @param  Collection<int, WorkshopReview>  $reviews
     * @return array<int, array<string, mixed>>
     */
    private function workshopSchema(Workshop $workshop, array $presented, $reviews, string $url): array
    {
        $address = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $workshop->address,
            'addressLocality' => $workshop->city,
            'addressRegion' => $workshop->province,
        ], fn ($value) => filled($value));

        $schema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'AutoRepair',
            'name' => $workshop->name,
            'url' => $url,
            'description' => $workshop->description,
            'telephone' => $workshop->phone,
            'email' => $workshop->email,
            'openingHours' => $workshop->opening_hours,
            'address' => count($address) > 1 ? $address : null,
        ], fn ($value) => $value !== null && $value !== '');

        if ($presented['reviews_count'] > 0 && $presented['rating'] !== null) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => $presented['rating'],
                'reviewCount' => $presented['reviews_count'],
                'bestRating' => 5,
            ];
        }

        $opinions = $reviews
            ->filter(fn (WorkshopReview $review) => filled($review->comment))
            ->map(fn (WorkshopReview $review) => [
                '@type' => 'Review',
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $review->rating, 'bestRating' => 5],
                'author' => ['@type' => 'Person', 'name' => $review->user?->shortName() ?? 'Cliente'],
                'reviewBody' => $review->comment,
                'datePublished' => $review->updated_at->toDateString(),
            ])
            ->values()
            ->all();

        if ($opinions !== []) {
            $schema['review'] = $opinions;
        }

        return [
            $schema,
            Seo::breadcrumbs([
                ['name' => 'Inicio', 'url' => url('/')],
                ['name' => 'Talleres', 'url' => route('workshops.public')],
                ['name' => $workshop->name, 'url' => $url],
            ]),
        ];
    }

    /**
     * Clientes que tienen un trabajo confirmado por ese taller.
     */
    private function confirmedClients(Workshop $workshop): array
    {
        return MaintenanceEntry::where('workshop_id', $workshop->id)
            ->where('maintenance_entries.is_verified', true)
            ->join('vehicles', 'vehicles.id', '=', 'maintenance_entries.vehicle_id')
            ->join('garages', 'garages.id', '=', 'vehicles.garage_id')
            ->distinct()
            ->pluck('garages.user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function place(Workshop $workshop): array
    {
        return [
            ...$workshop->only(['id', 'name', 'city']),
            'lat' => (float) $workshop->lat,
            'lng' => (float) $workshop->lng,
            'attribution' => $workshop->attribution(),
        ];
    }

    private function present(Workshop $workshop): array
    {
        return [
            ...$workshop->only(['id', 'name', 'city', 'province']),
            'rating' => $workshop->reviews_avg_rating === null ? null : round((float) $workshop->reviews_avg_rating, 1),
            'reviews_count' => $workshop->reviews_count,
        ];
    }
}
