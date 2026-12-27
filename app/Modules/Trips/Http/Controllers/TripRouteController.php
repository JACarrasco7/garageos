<?php

namespace App\Modules\Trips\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Services\CommentService;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Trips\Models\TripRouteMark;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TripRouteController extends Controller
{
    public function __construct(private readonly CommentService $comments) {}

    public function index(Request $request): Response
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;
        $onlySaved = $request->boolean('saved');
        $like = '%'.mb_strtolower((string) $search).'%';

        return Inertia::render('Trips/Routes', [
            'routes' => TripRoute::visible()
                ->with('author:id,name')
                ->withCount('recommendations')
                ->when($onlySaved, fn ($query) => $query->whereHas('marks', fn ($q) => $q
                    ->where('user_id', $request->user()->id)->where('kind', TripRouteMark::SAVED)))
                ->when($search, fn ($query) => $query->where(fn ($q) => $q
                    ->whereRaw('LOWER(title) LIKE ?', [$like])->orWhereRaw('LOWER(region) LIKE ?', [$like])))
                ->orderByDesc('recommendations_count')
                ->latest()
                ->limit(200)
                ->get()
                ->map(fn (TripRoute $route) => $this->present($route)),
            'search' => $search,
            'onlySaved' => $onlySaved,
        ]);
    }

    public function show(Request $request, TripRoute $route): Response
    {
        $canModerate = Gate::allows('moderate-community');
        abort_if($route->hidden_at && ! $canModerate, 404);

        $user = $request->user();
        $kinds = $user ? $route->marks()->where('user_id', $user->id)->pluck('kind') : collect();

        return Inertia::render('Trips/RouteShow', [
            'meta' => [
                'title' => "{$route->title}: ruta en coche por {$route->region}",
                'description' => Str::limit($route->description ?: 'Mírala en el mapa y ábrela en Google Maps.', 160),
            ],
            'trip' => [
                ...$this->present($route->loadCount('recommendations')),
                'description' => $route->description,
                'shareable' => $route->hidden_at === null,
                'mine' => $user !== null && $route->user_id === $user->id,
                'saved' => $kinds->contains(TripRouteMark::SAVED),
                'recommended' => $kinds->contains(TripRouteMark::RECOMMENDED),
            ],
            'comments' => $this->comments->listing($route, $user, $canModerate),
            'canModerate' => $canModerate,
        ]);
    }

    /**
     * Pone o quita la marca del usuario.
     */
    public function mark(Request $request, TripRoute $route): RedirectResponse
    {
        abort_if($route->hidden_at, 404);

        $kind = $request->validate(['kind' => ['required', Rule::in([TripRouteMark::SAVED, TripRouteMark::RECOMMENDED])]])['kind'];
        abort_if($kind === TripRouteMark::RECOMMENDED && $route->user_id === $request->user()->id, 403);

        $mark = $route->marks()->where('user_id', $request->user()->id)->where('kind', $kind)->first();
        $mark ? $mark->delete() : $route->marks()->create(['user_id' => $request->user()->id, 'kind' => $kind]);

        return back();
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
            // El nombre solo lo ve quien tiene cuenta.
            'author' => auth()->check() ? $route->authorName() : null,
            'author_id' => auth()->check() ? $route->user_id : null,
            'recommendations' => $route->recommendations_count,
        ];
    }
}
