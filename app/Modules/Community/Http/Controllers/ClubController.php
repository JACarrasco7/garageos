<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Services\CommentService;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Support\SearchText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClubController extends Controller
{
    private const MAX_PHOTOS = 12;

    public function __construct(private readonly CommentService $comments) {}

    public function index(Request $request): Response
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;
        $like = SearchText::likePattern((string) $search);

        return Inertia::render('Club/Index', [
            'cars' => ClubCar::visible()
                ->with(['author:id,name', 'vehicle.photos'])
                ->withCount('likes')
                ->when($search, fn ($query) => $query->whereHas('vehicle', fn ($vehicle) => $vehicle
                    ->whereRaw(SearchText::like("brand || ' ' || model"), [$like])))
                ->latest()
                ->latest('id')
                ->paginate(24)
                ->withQueryString()
                ->through(fn (ClubCar $car) => [
                    'id' => $car->id,
                    'name' => $car->name(),
                    'year' => $car->vehicle->year,
                    'author' => $car->authorShortName(),
                    'photo' => $this->photos($car->vehicle)->first()?->url,
                    'likes' => $car->likes_count,
                ]),
            'search' => $search,
            'mine' => Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $request->user()->id))
                ->active()
                ->whereNotIn('id', ClubCar::select('vehicle_id'))
                ->get(['id', 'brand', 'model']),
        ]);
    }

    public function show(Request $request, ClubCar $car): Response
    {
        $canModerate = Gate::allows('moderate-community');
        abort_if($car->hidden_at && ! $canModerate, 404);

        $vehicle = $car->vehicle->load(['photos', 'specs']);
        $user = $request->user();

        // Solo lo que el dueño ha elegido enseñar: ni matrícula, ni kilómetros, ni costes, ni bastidor.
        return Inertia::render('Club/Show', [
            'car' => [
                'id' => $car->id,
                'vehicle_id' => $car->user_id === $user->id ? $vehicle->id : null,
                'name' => $car->name(),
                'version' => $vehicle->commercial_name,
                'brand' => $vehicle->brand,
                'year' => $vehicle->year,
                'fuel_type' => $vehicle->fuel_type,
                'power_hp' => $vehicle->specs?->power_hp,
                'body' => $car->body,
                'author' => $car->authorShortName(),
                'author_id' => $car->user_id,
                'photos' => $this->photos($vehicle)->map->url->values(),
                'mods' => $this->mods($vehicle),
                'likes' => $car->likes()->count(),
                'liked' => $car->likes()->whereKey($user->id)->exists(),
                'mine' => $car->user_id === $user->id,
                'hidden' => $car->hidden_at !== null,
            ],
            'comments' => $this->comments->listing($car, $user, $canModerate),
            'canModerate' => $canModerate,
        ]);
    }

    public function edit(Vehicle $vehicle): Response
    {
        Gate::authorize('update', $vehicle->garage);

        return Inertia::render('Club/Form', [
            'vehicle' => $vehicle->only(['id', 'brand', 'model']),
            'car' => ClubCar::where('vehicle_id', $vehicle->id)->first(['id', 'body', 'hidden_at']),
            'photos' => $this->photos($vehicle)->map->thumbnail_url->values(),
            'mods' => $this->mods($vehicle),
        ]);
    }

    public function save(Request $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        if ($request->user()->isSuspended()) {
            return back()->with('error', User::SUSPENDED_ACTION_ERROR);
        }

        $data = $request->validate(['body' => ['nullable', 'string', 'max:3000']]);
        $car = ClubCar::firstOrNew(['vehicle_id' => $vehicle->id]);

        abort_if($car->hidden_at, 403);

        if ($this->photos($vehicle)->isEmpty()) {
            return back()->withErrors(['photos' => 'Sube antes una foto del coche.']);
        }

        $car->fill([...$data, 'user_id' => $request->user()->id])->save();

        return redirect()->route('club.show', $car)->with('success', $car->wasRecentlyCreated ? 'Tu coche ya está en el club.' : 'Cambios guardados.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        // Lo que ha ocultado un moderador no se puede quitar y volver a publicar.
        ClubCar::visible()->where('vehicle_id', $vehicle->id)->first()?->delete();

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Tu coche ya no se ve en el club.');
    }

    public function like(Request $request, ClubCar $car): RedirectResponse
    {
        abort_if($car->hidden_at || $car->user_id === $request->user()->id, 403);

        $car->likes()->toggle($request->user()->id);

        return back();
    }

    private function photos(Vehicle $vehicle): Collection
    {
        return $vehicle->photos->reject(fn (VehiclePhoto $photo) => $photo->isPrivate())->take(self::MAX_PHOTOS)->values();
    }

    private function mods(Vehicle $vehicle): Collection
    {
        return $vehicle->maintenanceEntries()
            ->where('type', 'modificacion')
            ->oldest('service_date')
            ->get()
            ->map(fn (MaintenanceEntry $entry) => [
                'id' => $entry->id,
                'title' => $entry->title,
                'description' => $entry->description,
                'year' => $entry->service_date->year,
            ]);
    }
}
