<?php

namespace App\Modules\Marketplace\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Actions\CreatePaymentIntentAction;
use App\Modules\Marketplace\Http\Requests\SaveListingRequest;
use App\Modules\Marketplace\Models\MarketplaceFavorite;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Marketplace\Support\ListingPresenter;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Support\HistorySummary;
use App\Modules\Vehicle\Support\KmTimeline;
use App\Support\SearchText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Stripe\StripeClient;

class MarketplaceController extends Controller
{
    private const DAYS_ACTIVE = 60;

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'max_km' => ['nullable', 'integer', 'min:0'],
            'year_from' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'with_history' => ['nullable', 'boolean'],
        ]);

        $like = SearchText::likePattern($filters['search'] ?? null);

        $listings = MarketplaceListing::query()
            ->active()
            ->with('vehicle.photos')
            ->when($filters['search'] ?? null, fn ($query) => $query->where(fn ($q) => $q
                ->whereRaw(SearchText::like('title'), [$like])
                ->orWhereRaw(SearchText::like('location_city'), [$like])
                ->orWhereRaw(SearchText::like('location_region'), [$like])
                ->orWhereHas('vehicle', fn ($v) => $v->whereRaw(SearchText::like('brand'), [$like])->orWhereRaw(SearchText::like('model'), [$like]))))
            ->when($filters['max_price'] ?? null, fn ($query, $price) => $query->where('price', '<=', $price))
            ->when($filters['max_km'] ?? null, fn ($query, $km) => $query->whereHas('vehicle', fn ($v) => $v->where('current_km', '<=', $km)))
            ->when($filters['year_from'] ?? null, fn ($query, $year) => $query->whereHas('vehicle', fn ($v) => $v->where('year', '>=', $year)))
            ->when($filters['with_history'] ?? null, fn ($query) => $query->whereHas('vehicle', fn ($v) => $v->where('share_history', true)))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(ListingPresenter::card(...));

        return Inertia::render('Marketplace/Index', [
            'listings' => $listings,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, MarketplaceListing $listing): Response
    {
        $isOwner = $listing->user_id === $request->user()->id;
        $isPublic = $listing->status === 'active' && $listing->expires_at?->isFuture();
        abort_unless($isOwner || $isPublic, 404);

        if (! $isOwner) {
            $listing->increment('views');
        }

        $vehicle = $listing->vehicle?->load(['photos', 'specs']);
        $shared = $vehicle?->share_history;

        return Inertia::render('Marketplace/Listing', [
            'listing' => [
                ...ListingPresenter::card($listing),
                'description' => $listing->description,
                'seller' => $listing->user->shortName(),
                'photos' => $vehicle?->photos
                    ->reject(fn (VehiclePhoto $photo) => $photo->isPrivate())
                    ->take(12)->map->url->values() ?? [],
                'power_hp' => $vehicle?->specs?->power_hp,
                'transmission' => $vehicle?->specs?->transmission,
            ],
            'isOwner' => $isOwner,
            'isFavorite' => $listing->isFavoritedBy($request->user()),
            'historyUrl' => $shared ? route('public.vehicles.show', $vehicle->qr_token) : null,
            'summary' => $shared ? HistorySummary::from(
                $vehicle->maintenanceEntries()->with('document')->get(),
                KmTimeline::for($vehicle),
            ) : null,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Marketplace/Form', [
            'vehicles' => Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $request->user()->id))
                ->withCount('photos')
                ->orderBy('brand')
                ->get(['id', 'garage_id', 'brand', 'model', 'year', 'plate', 'share_history']),
            'selected' => $request->integer('vehicle') ?: null,
        ]);
    }

    public function store(SaveListingRequest $request): RedirectResponse
    {
        $listing = MarketplaceListing::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'currency' => 'EUR',
            'status' => 'active',
            'expires_at' => now()->addDays(self::DAYS_ACTIVE),
        ]);

        return redirect()->route('marketplace.show-listing', $listing)->with('success', 'Anuncio publicado.');
    }

    public function edit(MarketplaceListing $listing): Response
    {
        $this->authorize('update', $listing);

        return Inertia::render('Marketplace/Form', [
            'vehicles' => [],
            'selected' => null,
            'listing' => $listing->only([
                'id', 'title', 'description', 'price', 'is_negotiable', 'location_city', 'location_region', 'status',
            ]),
        ]);
    }

    public function update(SaveListingRequest $request, MarketplaceListing $listing): RedirectResponse
    {
        $data = $request->validated();

        if (($data['status'] ?? null) === 'active') {
            $data['expires_at'] = now()->addDays(self::DAYS_ACTIVE);
        }

        $listing->update($data);

        return redirect()->route('marketplace.show-listing', $listing)->with('success', 'Anuncio guardado.');
    }

    public function destroy(MarketplaceListing $listing): RedirectResponse
    {
        $this->authorize('delete', $listing);

        $listing->delete();

        return redirect()->route('marketplace.my-listings')->with('success', 'Anuncio borrado.');
    }

    public function toggleFavorite(Request $request, MarketplaceListing $listing): RedirectResponse
    {
        $isOwner = $listing->user_id === $request->user()->id;
        $isPublic = $listing->status === 'active' && $listing->expires_at?->isFuture();
        abort_unless($isOwner || $isPublic, 404);

        $favorite = ['user_id' => $request->user()->id, 'listing_id' => $listing->id];

        if (MarketplaceFavorite::where($favorite)->delete()) {
            return back()->with('success', 'Quitado de favoritos.');
        }

        MarketplaceFavorite::create($favorite);

        return back()->with('success', 'Guardado en favoritos.');
    }

    public function myListings(Request $request): Response
    {
        $userId = $request->user()->id;

        return Inertia::render('Marketplace/MyListings', [
            'listings' => MarketplaceListing::where('user_id', $userId)->with('vehicle.photos')->latest()
                ->paginate(12, ['*'], 'listings_page')
                ->withQueryString()
                ->through(fn (MarketplaceListing $listing) => [...ListingPresenter::card($listing), 'views' => $listing->views]),
            'favorites' => MarketplaceListing::active()
                ->whereHas('favorites', fn ($query) => $query->where('user_id', $userId))
                ->with('vehicle.photos')->latest()
                ->paginate(12, ['*'], 'favorites_page')
                ->withQueryString()
                ->through(ListingPresenter::card(...)),
        ]);
    }

    public function createPayment(MarketplaceListing $listing)
    {
        $this->authorize('purchase', $listing);

        $action = new CreatePaymentIntentAction(
            app(StripeClient::class)
        );

        $intent = $action->execute(
            (float) $listing->price,
            $listing->currency,
            "Compra {$listing->title}",
            $listing->user_id,
            ['listing_id' => $listing->id]
        );

        return response()->json([
            'client_secret' => $intent->metadata['client_secret'] ?? null,
            'amount' => $intent->amount,
            'currency' => $intent->currency,
        ]);
    }

    public function checkout(MarketplaceListing $listing)
    {
        $this->authorize('purchase', $listing);

        $clientSecret = (string) request('client_secret');

        return Inertia::render('Listings/Checkout', [
            'listing' => $listing->only(['id', 'title', 'price', 'currency']),
            'client_secret' => $clientSecret,
        ]);
    }
}
