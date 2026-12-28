<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicWorkshopController extends Controller
{
    public function index(SearchWorkshopRequest $request): Response
    {
        $criteria = $request->criteria();
        $search = new WorkshopSearch($criteria);
        $places = $search->places();

        return Inertia::render('Workshop/Index', [
            // El mapa enseña todos los que salen en la búsqueda, no solo los de esta página.
            'places' => $places['items'],
            'placesTruncated' => $places['truncated'],
            'workshops' => $search->workshops(),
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

        return Inertia::render('Workshop/Show', [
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
        $workshop->reviews()->updateOrCreate(['user_id' => $request->user()->id], $request->validated());

        return back()->with('success', 'Gracias por tu opinión.');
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
