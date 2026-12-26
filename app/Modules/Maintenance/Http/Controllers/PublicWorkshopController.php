<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Http\Requests\SaveWorkshopReviewRequest;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PublicWorkshopController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;
        $like = '%'.mb_strtolower((string) $search).'%';

        $found = fn () => Workshop::where('is_verified', true)
            ->when($search, fn ($query) => $query->where(fn ($q) => $q
                ->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(city) LIKE ?', [$like])
                ->orWhereRaw('LOWER(province) LIKE ?', [$like])));

        return Inertia::render('Workshop/Index', [
            // El mapa enseña todos los que salen en la búsqueda, no solo los de esta página.
            'places' => $found()->whereNotNull('lat')->whereNotNull('lng')->limit(500)
                ->get(['id', 'name', 'city', 'lat', 'lng'])
                ->map(fn (Workshop $workshop) => $this->place($workshop)),
            'workshops' => $found()
                ->withAvg('reviews', 'rating')
                ->withCount('reviews')
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Workshop $workshop) => $this->present($workshop)),
            'search' => $search,
        ]);
    }

    public function show(Request $request, Workshop $workshop): Response
    {
        $userId = $request->user()?->id;
        abort_unless($workshop->is_verified || $workshop->user_id === $userId || $request->user()?->isSuperAdmin(), 404);

        $filter = $request->validate(['type' => ['nullable', Rule::in(MaintenanceEntry::TYPES)]])['type'] ?? null;

        $workshop->loadAvg('reviews', 'rating')->loadCount('reviews');
        $reviews = $workshop->reviews()
            ->with(['user:id,name', 'vehicle:id,brand,model'])
            ->when($filter, fn ($query) => $query->where('work_type', $filter))
            ->latest()
            ->limit(50)
            ->get();
        $clients = $this->clientsAmong($workshop, $reviews->pluck('user_id')->all());
        $myReview = $userId ? $workshop->reviews()->where('user_id', $userId)->first(['rating', 'comment', 'work_type', 'vehicle_id', 'cost']) : null;
        $canReview = $userId !== null && $userId !== $workshop->user_id && $workshop->is_verified;

        return Inertia::render('Workshop/Show', [
            'workshop' => [
                ...$this->present($workshop),
                ...$workshop->only(['address', 'phone', 'email', 'description', 'is_verified']),
                'services' => $workshop->services ?? [],
                'place' => $workshop->lat === null ? null : $this->place($workshop),
            ],
            'reviews' => $reviews->map(fn (WorkshopReview $review) => [
                ...$review->only(['id', 'rating', 'comment', 'work_type', 'reply']),
                'cost' => $review->cost === null ? null : (float) $review->cost,
                'vehicle' => $review->vehicle ? $review->vehicle->only(['brand', 'model']) : null,
                'author' => $review->user->name,
                'date' => $review->updated_at->toDateString(),
                'is_client' => in_array($review->user_id, $clients, true),
            ]),
            'typeCounts' => $workshop->reviews()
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
        ]);
    }

    public function review(SaveWorkshopReviewRequest $request, Workshop $workshop): RedirectResponse
    {
        $workshop->reviews()->updateOrCreate(['user_id' => $request->user()->id], $request->validated());

        return back()->with('success', 'Gracias por tu opinión.');
    }

    /**
     * De quienes opinan, los que tienen un trabajo confirmado por ese taller.
     */
    private function clientsAmong(Workshop $workshop, array $userIds): array
    {
        return MaintenanceEntry::where('workshop_id', $workshop->id)
            ->where('maintenance_entries.is_verified', true)
            ->join('vehicles', 'vehicles.id', '=', 'maintenance_entries.vehicle_id')
            ->join('garages', 'garages.id', '=', 'vehicles.garage_id')
            ->whereIn('garages.user_id', $userIds)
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
