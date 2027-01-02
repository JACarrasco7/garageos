<?php

namespace App\Modules\Trips\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Services\CommentService;
use App\Modules\Community\Services\UserFollowNotifier;
use App\Modules\Trips\Http\Controllers\Concerns\StoresPhotos;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Trips\Models\TripRouteMark;
use App\Modules\Trips\Support\GpxExporter;
use App\Support\SearchText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TripRouteController extends Controller
{
    use StoresPhotos;

    public function __construct(
        private readonly CommentService $comments,
        private readonly UserFollowNotifier $followNotifier,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'length' => ['nullable', Rule::in(array_keys(TripRoute::LENGTH_FILTERS))],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', Rule::in(TripRoute::TAGS)],
        ]);
        $search = $filters['search'] ?? null;
        $length = $filters['length'] ?? null;
        $tags = array_values(array_unique($filters['tags'] ?? []));
        $onlySaved = $request->boolean('saved');
        $like = SearchText::likePattern((string) $search);

        return Inertia::render('Trips/Routes', [
            'routes' => TripRoute::visible()
                ->with(['author:id,name', 'photos' => fn ($query) => $query->whereNull('hidden_at')])
                ->withCount('recommendations')
                ->when($onlySaved, fn ($query) => $query->whereHas('marks', fn ($q) => $q
                    ->where('user_id', $request->user()->id)->where('kind', TripRouteMark::SAVED)))
                ->when($search, fn ($query) => $query->where(fn ($q) => $q
                    ->whereRaw(SearchText::like('title'), [$like])->orWhereRaw(SearchText::like('region'), [$like])))
                ->when($length, fn ($query) => $query->ofLength($length))
                ->when($tags, fn ($query) => $query->withTags($tags))
                ->orderByDesc('recommendations_count')
                ->latest()
                ->limit(200)
                ->get()
                ->map(fn (TripRoute $route) => $this->present($route)),
            'search' => $search,
            'onlySaved' => $onlySaved,
            'length' => $length,
            'tags' => $tags,
            'tagOptions' => TripRoute::TAGS,
            'lengthOptions' => TripRoute::LENGTH_FILTERS,
        ]);
    }

    public function show(Request $request, TripRoute $route): Response
    {
        $canModerate = Gate::allows('moderate-community');
        abort_if($route->hidden_at && ! $canModerate, 404);

        $user = $request->user();
        $kinds = $user ? $route->marks()->where('user_id', $user->id)->pluck('kind') : collect();
        $route->load('photos')->loadCount('recommendations');
        $canUploadPhotos = $user !== null && $route->canUploadPhotosBy($user->id);

        return Inertia::render('Trips/RouteShow', [
            'meta' => [
                'title' => "{$route->title}: ruta en coche por {$route->region}",
                'description' => Str::limit($route->description ?: 'Mírala en el mapa y ábrela en Google Maps.', 160),
            ],
            'trip' => [
                ...$this->present($route),
                'description' => $route->description,
                'shareable' => $route->hidden_at === null,
                'mine' => $user !== null && $route->user_id === $user->id,
                'saved' => $kinds->contains(TripRouteMark::SAVED),
                'recommended' => $kinds->contains(TripRouteMark::RECOMMENDED),
                'photos' => $route->photoList($user?->id, $canModerate),
                'canUploadPhotos' => $canUploadPhotos,
                'photosLeft' => $canUploadPhotos ? $route->photosLeft() : 0,
                'photoLimit' => TripRoute::MAX_PHOTOS_PER_ROUTE,
            ],
            'comments' => $this->comments->listing($route, $user, $canModerate),
            'canModerate' => $canModerate,
        ]);
    }

    public function gpx(TripRoute $route): HttpResponse
    {
        abort_if($route->hidden_at, 404);

        return response(GpxExporter::forRoute($route), 200, [
            'Content-Type' => 'application/gpx+xml; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.GpxExporter::filename($route).'"',
            'X-Content-Type-Options' => 'nosniff',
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
        return Inertia::render('Trips/RouteForm', ['tagOptions' => TripRoute::TAGS]);
    }

    public function edit(TripRoute $route): Response
    {
        Gate::authorize('update-content', $route);

        return Inertia::render('Trips/RouteForm', [
            'trip' => [
                ...$route->only(['id', 'title', 'description', 'region', 'points']),
                'tags' => $route->tags ?? [],
            ],
            'tagOptions' => TripRoute::TAGS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->isSuspended()) {
            return back()->with('error', User::SUSPENDED_ACTION_ERROR);
        }

        $route = TripRoute::create([...$this->validated($request), 'user_id' => $request->user()->id]);
        $this->followNotifier->notifyRoute($route);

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

    public function storePhotos(Request $request, TripRoute $route): RedirectResponse
    {
        abort_if($route->hidden_at && ! Gate::allows('moderate-community'), 404);

        if ($request->user()->isSuspended()) {
            return back()->with('error', User::SUSPENDED_ACTION_ERROR);
        }

        $userId = $request->user()->id;
        abort_unless($route->canUploadPhotosBy($userId), 403);

        $data = $request->validate(TripRoute::photoRules());
        $this->addPhotosWithinLimit(
            $route,
            $data['photos'],
            $userId,
            TripRoute::MAX_PHOTOS_PER_ROUTE,
            $route->photosLeft(),
            'esta ruta',
            'por ruta',
        );

        return back()->with('success', 'Fotos añadidas.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'region' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'points' => ['required', 'array', 'list', 'min:2', 'max:'.TripRoute::MAX_POINTS],
            'points.*' => ['required', 'array', 'list', 'size:2'],
            'points.*.0' => ['required', 'numeric', 'between:-90,90'],
            'points.*.1' => ['required', 'numeric', 'between:-180,180'],
            'tags' => ['nullable', 'array', 'max:'.count(TripRoute::TAGS)],
            'tags.*' => ['string', 'distinct', Rule::in(TripRoute::TAGS)],
        ], [
            'points.*' => 'Marca entre 2 y '.TripRoute::MAX_POINTS.' puntos en el mapa.',
            'points.min' => 'Marca al menos dos puntos en el mapa.',
            'tags.*' => 'Esa etiqueta no existe.',
        ]);

        if (array_key_exists('tags', $data)) {
            $data['tags'] = array_values($data['tags'] ?? []);
        }

        return $data;
    }

    private function present(TripRoute $route): array
    {
        return [
            ...$route->only(['id', 'title', 'region', 'points', 'distance_km']),
            'tags' => $route->tags ?? [],
            // El nombre solo lo ve quien tiene cuenta.
            'author' => auth()->check() ? $route->authorShortName() : null,
            'author_id' => auth()->check() ? $route->user_id : null,
            'recommendations' => $route->recommendations_count,
            'photo' => $route->coverPhotoUrl(),
        ];
    }
}
