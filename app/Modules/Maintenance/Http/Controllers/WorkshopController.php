<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Maintenance\Http\Requests\ManageWorkshopReplyRequest;
use App\Modules\Maintenance\Http\Requests\SaveWorkshopRequest;
use App\Modules\Maintenance\Http\Requests\UpdateWorkshopProfileRequest;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Maintenance\Support\WorkshopQuotePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkshopController extends Controller
{
    public function mine(Request $request): Response
    {
        $workshop = $request->user()->workshop;

        return Inertia::render('Workshop/Mine', [
            'workshop' => $workshop ? [
                ...$workshop->only(['id', 'name', 'address', 'city', 'province', 'phone', 'email', 'website', 'opening_hours', 'description', 'is_verified']),
                'lat' => $workshop->lat === null ? null : (float) $workshop->lat,
                'lng' => $workshop->lng === null ? null : (float) $workshop->lng,
                'services' => implode(', ', $workshop->services ?? []),
                'brands' => implode(', ', $workshop->brands ?? []),
            ] : null,
            // El taller solo ve lo necesario para reconocer el trabajo: ni costes, ni notas, ni quién es el dueño.
            'jobs' => $workshop?->is_verified
                ? $workshop->maintenanceEntries()->with('vehicle:id,plate,brand,model')
                    ->orderBy('is_verified')->latest('service_date')->limit(100)->get()
                    ->map(fn (MaintenanceEntry $entry) => [
                        ...$entry->only(['id', 'title', 'km_at_service', 'is_verified']),
                        'service_date' => $entry->service_date->toDateString(),
                        'vehicle' => "{$entry->vehicle->brand} {$entry->vehicle->model}",
                        'plate' => $entry->vehicle->plate,
                    ])
                : [],
            'quotes' => $workshop
                ? $workshop->quotes()->with('user:id,name')->latest()->paginate(20, ['*'], 'quotes_page')
                    ->through(fn (WorkshopQuote $quote) => WorkshopQuotePresenter::workshopView($quote))
                : null,
        ]);
    }

    public function save(SaveWorkshopRequest $request): RedirectResponse
    {
        $validated = $this->withLists($request->validated());

        $workshop = Workshop::firstOrNew(['user_id' => $request->user()->id])->fill($validated);

        // Cambiar de nombre o de sitio obliga a comprobarlo otra vez. Afinar el punto
        // del mapa (menos de 1 km) o ponerlo por primera vez no cuenta como mudanza.
        $moved = $workshop->exists && $workshop->getOriginal('lat') !== null && isset($validated['lat'])
            && (new Workshop(['lat' => $workshop->getOriginal('lat'), 'lng' => $workshop->getOriginal('lng')]))
                ->distanceFrom((float) $validated['lat'], (float) $validated['lng']) > 1;

        if ($workshop->exists && ($moved || $workshop->isDirty(['name', 'address', 'city']))) {
            $workshop->is_verified = false;
        }

        $workshop->save();

        return back()->with('success', $workshop->is_verified ? 'Taller guardado.' : 'Taller guardado. Saldrá en el directorio cuando lo comprobemos.');
    }

    /**
     * El dueño actualiza lo que enseña su ficha sin tocar los datos con los que se dio de alta.
     */
    public function updateProfile(UpdateWorkshopProfileRequest $request, Workshop $workshop): RedirectResponse
    {
        $workshop->update($this->withLists($request->validated()));

        return back()->with('success', 'Ficha actualizada.');
    }

    private function withLists(array $data): array
    {
        foreach (['services', 'brands'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = collect(explode(',', (string) $data[$field]))
                    ->map(fn (string $item) => trim($item))
                    ->filter()
                    ->unique(fn (string $item) => mb_strtolower($item))
                    ->values()
                    ->all();
            }
        }

        return $data;
    }

    /**
     * El taller confirma que hizo ese trabajo, o dice que no es suyo.
     */
    public function confirm(Request $request, MaintenanceEntry $entry): RedirectResponse
    {
        $workshop = $request->user()->workshop;
        abort_unless($workshop?->is_verified && $entry->workshop_id === $workshop->id, 403);
        abort_if($entry->vehicle->garage->user_id === $request->user()->id, 403, 'No puedes confirmar trabajos de tu propio coche.');

        $done = $request->validate(['done' => ['required', 'boolean']])['done'];
        $entry->forceFill($done ? ['is_verified' => true] : ['is_verified' => false, 'workshop_id' => null])->save();

        Notification::create([
            'user_id' => $entry->vehicle->garage->user_id,
            'type' => 'taller',
            'title' => $done ? "{$workshop->name} ha confirmado un trabajo" : "{$workshop->name} no reconoce un trabajo",
            'body' => $entry->title,
            'channel' => 'in_app',
            'data' => ['url' => route('maintenance.vehicle.index', $entry->vehicle_id, false)],
        ]);

        return back()->with('success', $done ? 'Trabajo confirmado.' : 'Hecho. Ya no aparece como tuyo.');
    }

    public function reply(ManageWorkshopReplyRequest $request, Workshop $workshop, WorkshopReview $review): RedirectResponse
    {
        $review->update(['reply' => $request->validated('reply')]);

        return back()->with('success', 'Respuesta guardada.');
    }

    public function deleteReply(ManageWorkshopReplyRequest $request, Workshop $workshop, WorkshopReview $review): RedirectResponse
    {
        $review->update(['reply' => null]);

        return back()->with('success', 'Respuesta borrada.');
    }

    public function verify(Request $request, Workshop $workshop): RedirectResponse
    {
        $verified = $request->validate(['verified' => ['required', 'boolean']])['verified'];
        $workshop->update(['is_verified' => $verified]);

        return back()->with('success', $verified ? 'Taller publicado en el directorio.' : 'Taller retirado del directorio.');
    }
}
