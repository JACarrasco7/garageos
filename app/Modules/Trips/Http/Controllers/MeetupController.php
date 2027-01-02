<?php

namespace App\Modules\Trips\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Services\CommentService;
use App\Modules\Trips\Actions\AttendMeetupAction;
use App\Modules\Trips\Actions\CancelMeetupAction;
use App\Modules\Trips\Actions\LeaveMeetupAction;
use App\Modules\Trips\Actions\PublishMeetupAction;
use App\Modules\Trips\Actions\UpdateMeetupAction;
use App\Modules\Trips\Http\Controllers\Concerns\StoresPhotos;
use App\Modules\Trips\Http\Requests\AttendMeetupRequest;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Trips\Support\IcsExporter;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\SearchText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MeetupController extends Controller
{
    use StoresPhotos;

    public function __construct(
        private readonly CommentService $comments,
        private readonly PublishMeetupAction $publishMeetup,
        private readonly UpdateMeetupAction $updateMeetup,
        private readonly CancelMeetupAction $cancelMeetup,
        private readonly AttendMeetupAction $attendMeetup,
        private readonly LeaveMeetupAction $leaveMeetup,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in([Meetup::TAB_UPCOMING, Meetup::TAB_PAST])],
            'city' => ['nullable', 'string', 'max:100'],
        ]);
        $tab = $filters['tab'] ?? Meetup::TAB_UPCOMING;
        $city = $filters['city'] ?? null;
        $past = $tab === Meetup::TAB_PAST;
        $userId = $request->user()->id;
        $like = SearchText::likePattern((string) $city);

        $meetups = Meetup::visible()
            ->withVisibleAuthor($request->user())
            ->whereNull('cancelled_at')
            ->when($past, fn ($query) => $query->where('starts_at', '<', now()), fn ($query) => $query->where('starts_at', '>=', now()))
            ->when($city, fn ($query) => $query->whereRaw(SearchText::like('city'), [$like]))
            ->with(['photos' => fn ($query) => $query->whereNull('hidden_at')])
            ->withCount('attendees')
            ->withExists(['attendees as going' => fn ($query) => $query->where('users.id', $userId)])
            ->orderBy('starts_at', $past ? 'desc' : 'asc')
            ->limit(100)
            ->get()
            ->map(fn (Meetup $meetup) => [...$this->present($meetup), 'going' => $meetup->going]);

        return Inertia::render('Trips/Meetups', [
            'meetups' => $meetups,
            'tab' => $tab,
            'city' => $city,
            'cityOptions' => Meetup::visible()
                ->withVisibleAuthor($request->user())
                ->whereNull('cancelled_at')
                ->distinct()
                ->orderBy('city')
                ->pluck('city')
                ->all(),
        ]);
    }

    public function show(Request $request, Meetup $meetup): Response
    {
        $canModerate = Gate::allows('moderate-community');
        abort_if($meetup->hidden_at && ! $canModerate, 404);

        $userId = $request->user()->id;
        $meetup->load(['author:id,name', 'route', 'attendees:id,name', 'photos'])->loadCount('attendees');

        $clubCars = ClubCar::visible()
            ->with('vehicle:id,brand,model')
            ->whereIn('id', $meetup->attendees->pluck('pivot.club_car_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $attendees = $meetup->attendees->map(fn (User $user) => [
            'name' => $user->shortName(),
            'car' => ($car = $clubCars->get($user->pivot->club_car_id))
                ? ['id' => $car->id, 'name' => $car->name(), 'url' => route('club.show', $car)]
                : null,
        ]);
        $carsGoing = $attendees->pluck('car')->filter()->unique('id')->values();

        $going = $meetup->attendees->contains('id', $userId);
        $waitlist = $meetup->waitlist()->orderBy('meetup_waitlist.id')->get();
        $waitlistPosition = $waitlist->search(fn (User $candidate) => $candidate->id === $userId);
        $waitlisted = $waitlistPosition !== false;
        $canChooseCar = ($going || $waitlisted) && ! $meetup->cancelled_at && ! $meetup->starts_at->isPast();
        $myCars = collect();
        $myCarId = null;
        $publishCarUrl = null;

        if ($canChooseCar) {
            $myCars = ClubCar::ownedBy($userId)
                ->with('vehicle:id,brand,model')
                ->get()
                ->map(fn (ClubCar $car) => ['id' => $car->id, 'name' => $car->name()])
                ->values();

            $myCar = $going
                ? $meetup->attendees->firstWhere('id', $userId)?->pivot->club_car_id
                : $waitlist[$waitlistPosition]?->pivot->club_car_id;
            $myCarId = $myCars->firstWhere('id', $myCar)['id'] ?? null;

            if ($myCars->isEmpty()) {
                $vehicle = Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $userId))
                    ->active()
                    ->whereNotIn('id', ClubCar::select('vehicle_id'))
                    ->first(['id']);
                $publishCarUrl = $vehicle ? route('club.edit', $vehicle) : route('vehicles.create');
            }
        }

        return Inertia::render('Trips/MeetupShow', [
            'meetup' => [
                ...$this->present($meetup),
                'description' => $meetup->description,
                'cancelled' => $meetup->cancelled_at !== null,
                'shareable' => $meetup->isShareable(),
                'share_text' => $meetup->shareText(),
                'past' => $meetup->starts_at->isPast(),
                'mine' => $meetup->user_id === $userId,
                'going' => $going,
                'waitlisted' => $waitlisted,
                'waitlist_count' => $waitlist->count(),
                'waitlist_position' => $waitlisted ? $waitlistPosition + 1 : null,
                'author' => $meetup->authorShortName(),
                'attendees' => $attendees,
                'carsGoing' => $carsGoing,
                'myCars' => $myCars,
                'myCarId' => $myCarId,
                'publishCarUrl' => $publishCarUrl,
                'photos' => $meetup->photoList($userId, $canModerate),
                'canUploadPhotos' => $meetup->canUploadPhotosBy($userId),
                'photosLeft' => $meetup->photosLeftFor($userId),
                'photoLimit' => Meetup::MAX_PHOTOS_PER_ATTENDEE,
                'route' => $meetup->route && ! $meetup->route->hidden_at
                    ? $meetup->route->only(['id', 'title', 'points', 'distance_km'])
                    : null,
            ],
            'comments' => $this->comments->listing($meetup, $request->user(), $canModerate),
            'canModerate' => $canModerate,
        ]);
    }

    public function ics(Meetup $meetup): HttpResponse
    {
        abort_if($meetup->hidden_at && ! Gate::allows('moderate-community'), 404);
        abort_if($meetup->cancelled_at !== null, 404);

        return response(IcsExporter::forMeetup($meetup), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.IcsExporter::filename($meetup).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storePhotos(Request $request, Meetup $meetup): RedirectResponse
    {
        abort_if($meetup->hidden_at && ! Gate::allows('moderate-community'), 404);

        if ($request->user()->isSuspended()) {
            return back()->with('error', User::SUSPENDED_ACTION_ERROR);
        }

        $userId = $request->user()->id;
        abort_unless($meetup->canUploadPhotosBy($userId), 403);

        $data = $request->validate(Meetup::photoRules());
        $this->addPhotosWithinLimit(
            $meetup,
            $data['photos'],
            $userId,
            Meetup::MAX_PHOTOS_PER_ATTENDEE,
            $meetup->photosLeftFor($userId),
            'esta quedada',
            'por persona',
        );

        return back()->with('success', 'Fotos añadidas.');
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Trips/MeetupForm', [
            'routes' => $this->availableRoutes(),
            'selectedRoute' => $request->integer('route') ?: null,
        ]);
    }

    public function edit(Meetup $meetup): Response
    {
        Gate::authorize('update-content', $meetup);
        abort_unless($meetup->isEditable(), 403);

        return Inertia::render('Trips/MeetupForm', [
            'routes' => $this->availableRoutes(),
            'selectedRoute' => $meetup->trip_route_id,
            'meetup' => [
                ...$meetup->only(['id', 'title', 'description', 'place', 'city', 'max_attendees']),
                'starts_at' => $meetup->starts_at->format('Y-m-d\TH:i'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->isSuspended()) {
            return back()->with('error', User::SUSPENDED_ACTION_ERROR);
        }

        $meetup = $this->publishMeetup->execute($request->user(), $this->validated($request));

        return redirect()->route('trips.meetups.show', $meetup)->with('success', 'Quedada publicada.');
    }

    public function update(Request $request, Meetup $meetup): RedirectResponse
    {
        Gate::authorize('update-content', $meetup);
        abort_unless($meetup->isEditable(), 403);

        $this->updateMeetup->execute($meetup, $this->validated($request));

        return redirect()->route('trips.meetups.show', $meetup)->with('success', 'Quedada guardada.');
    }

    public function cancel(Meetup $meetup): RedirectResponse
    {
        Gate::authorize('update-content', $meetup);

        $this->cancelMeetup->execute($meetup);

        return back()->with('success', 'Quedada cancelada. Hemos avisado a los apuntados.');
    }

    public function attend(AttendMeetupRequest $request, Meetup $meetup): RedirectResponse
    {
        $result = $this->attendMeetup->execute($request->user(), $meetup, $request->validated());

        return match ($result) {
            'joined' => back()->with('success', 'Te esperan. Si no puedes ir, bórrate para dejar el sitio.'),
            'updated' => back()->with('success', 'Coche guardado.'),
            'closed' => back()->with('error', 'La quedada ya no admite cambios.'),
            'waitlisted' => back()->with('success', 'La quedada está completa. Te hemos apuntado a la lista de espera y te avisamos si queda libre.'),
            'already_waitlisted' => back()->with('success', 'Ya estás en la lista de espera.'),
            'blocked' => back()->with('error', 'No puedes apuntarte a esta quedada.'),
            default => back()->with('error', 'No puedes apuntarte a esta quedada.'),
        };
    }

    public function leave(Request $request, Meetup $meetup): RedirectResponse
    {
        $result = $this->leaveMeetup->execute($request->user(), $meetup);

        if ($result['left_waitlist']) {
            return back()->with('success', 'Ya no estás en la lista de espera.');
        }

        if ($result['promoted'] !== null) {
            return back()->with('success', 'Ya no estás apuntado. Entra '.$result['promoted']->shortName().' en tu lugar.');
        }

        return back()->with('success', 'Ya no estás apuntado.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'place' => ['required', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:100'],
            'starts_at' => ['required', 'date', 'after:now'],
            'max_attendees' => ['nullable', 'integer', 'min:2', 'max:1000'],
            'trip_route_id' => ['nullable', 'integer', 'exists:trip_routes,id'],
        ], ['starts_at.after' => 'La fecha tiene que ser futura.'], [
            'place' => 'el sitio', 'city' => 'la ciudad', 'starts_at' => 'la fecha', 'max_attendees' => 'el máximo de personas',
        ]);
    }

    private function availableRoutes()
    {
        return TripRoute::visible()->latest()->limit(200)->get(['id', 'title', 'region']);
    }

    private function present(Meetup $meetup): array
    {
        return [
            ...$meetup->only(['id', 'title', 'place', 'city', 'max_attendees', 'attendees_count']),
            'starts_at' => $meetup->starts_at->format('Y-m-d\TH:i'),
            'full' => $meetup->isFull(),
            'photo' => $meetup->coverPhotoUrl(),
        ];
    }
}
