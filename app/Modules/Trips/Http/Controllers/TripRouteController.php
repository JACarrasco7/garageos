<?php

namespace App\Modules\Trips\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Trips\Models\TripRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TripRouteController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;
        $like = '%'.mb_strtolower((string) $search).'%';

        return Inertia::render('Trips/Routes', [
            'routes' => TripRoute::visible()
                ->with('author:id,name')
                ->when($search, fn ($query) => $query->where(fn ($q) => $q
                    ->whereRaw('LOWER(title) LIKE ?', [$like])->orWhereRaw('LOWER(region) LIKE ?', [$like])))
                ->latest()
                ->limit(200)
                ->get()
                ->map(fn (TripRoute $route) => $this->present($route)),
            'search' => $search,
        ]);
    }

    public function show(Request $request, TripRoute $route): Response
    {
        abort_if($route->hidden_at && ! Gate::allows('moderate-community'), 404);

        return Inertia::render('Trips/RouteShow', [
            'trip' => [
                ...$this->present($route),
                'description' => $route->description,
                'mine' => $route->user_id === $request->user()->id,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Trips/RouteForm');
    }

    public function edit(TripRoute $route): Response
    {
        Gate::authorize('update-content', $route);

        return Inertia::render('Trips/RouteForm', ['trip' => $route->only(['id', 'title', 'description', 'region', 'points'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $route = TripRoute::create([...$this->validated($request), 'user_id' => $request->user()->id]);

        return redirect()->route('trips.routes.show', $route)->with('success', 'Ruta guardada.');
    }

    public function update(Request $request, TripRoute $route): RedirectResponse
    {
        Gate::authorize('update-content', $route);

        $route->update($this->validated($request));

        return redirect()->route('trips.routes.show', $route)->with('success', 'Ruta guardada.');
    }

    public function destroy(TripRoute $route): RedirectResponse
    {
        Gate::authorize('update-content', $route);

        $route->delete();

        return redirect()->route('trips.routes.index')->with('success', 'Ruta borrada.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'region' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'points' => ['required', 'array', 'list', 'min:2', 'max:'.TripRoute::MAX_POINTS],
            'points.*' => ['required', 'array', 'list', 'size:2'],
            'points.*.0' => ['required', 'numeric', 'between:-90,90'],
            'points.*.1' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'points.*' => 'Marca entre 2 y '.TripRoute::MAX_POINTS.' puntos en el mapa.',
            'points.min' => 'Marca al menos dos puntos en el mapa.',
        ]);
    }

    private function present(TripRoute $route): array
    {
        return [
            ...$route->only(['id', 'title', 'region', 'points', 'distance_km']),
            'author' => $route->authorName(),
        ];
    }
}
