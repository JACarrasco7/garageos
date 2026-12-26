<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $workshop->loadAvg('reviews', 'rating')->loadCount('reviews');
        $reviews = $workshop->reviews()->with('user:id,name')->latest()->limit(50)->get();
        $clients = $this->clientsAmong($workshop, $reviews->pluck('user_id')->all());

        return Inertia::render('Workshop/Show', [
            'workshop' => [
                ...$this->present($workshop),
                ...$workshop->only(['address', 'phone', 'email', 'description', 'is_verified']),
                'services' => $workshop->services ?? [],
                'place' => $workshop->lat === null ? null : $this->place($workshop),
            ],
            'reviews' => $reviews->map(fn (WorkshopReview $review) => [
                ...$review->only(['id', 'rating', 'comment']),
                'author' => $review->user->name,
                'date' => $review->updated_at->toDateString(),
                'is_client' => in_array($review->user_id, $clients, true),
            ]),
            'myReview' => $userId ? $reviews->firstWhere('user_id', $userId)?->only(['rating', 'comment']) : null,
            'canReview' => $userId !== null && $userId !== $workshop->user_id && $workshop->is_verified,
        ]);
    }

    public function review(Request $request, Workshop $workshop): RedirectResponse
    {
        abort_if($workshop->user_id === $request->user()->id, 403);
        abort_unless($workshop->is_verified, 404);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $workshop->reviews()->updateOrCreate(['user_id' => $request->user()->id], $validated);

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
