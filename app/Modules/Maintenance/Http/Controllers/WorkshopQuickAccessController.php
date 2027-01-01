<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\ConfirmWorkshopJobAction;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Acceso rápido del taller desde el correo: enlace firmado y con caducidad, sin registro.
 * Solo enseña lo justo para reconocer el trabajo: ni dueño, ni matrícula, ni costes, ni notas.
 */
class WorkshopQuickAccessController extends Controller
{
    public function show(Workshop $workshop): Response
    {
        $this->ensureUnowned($workshop);

        $expires = now()->addDays(Workshop::QUICK_ACCESS_DAYS);

        $entries = $workshop->maintenanceEntries()
            ->pendingConfirmation()
            ->with('vehicle:id,brand,model,year')
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (MaintenanceEntry $entry) => [
                'id' => $entry->id,
                'title' => $entry->title,
                'service_date' => $entry->service_date->toDateString(),
                'km' => $entry->km_at_service,
                'vehicle' => trim(implode(' ', array_filter([
                    $entry->vehicle->brand,
                    $entry->vehicle->model,
                    $entry->vehicle->year,
                ]))),
                'confirm_url' => URL::temporarySignedRoute('workshops.quick.confirm', $expires, [
                    'workshop' => $workshop->id, 'entry' => $entry->id, 'done' => 1,
                ]),
                'reject_url' => URL::temporarySignedRoute('workshops.quick.confirm', $expires, [
                    'workshop' => $workshop->id, 'entry' => $entry->id, 'done' => 0,
                ]),
            ])
            ->values()
            ->all();

        return Inertia::render('Workshop/QuickAccess', [
            'meta' => [
                'title' => 'Confirmar trabajos de '.$workshop->name,
                'private' => true,
            ],
            'workshop' => ['id' => $workshop->id, 'name' => $workshop->name],
            'entries' => $entries,
        ]);
    }

    public function confirm(Request $request, Workshop $workshop, MaintenanceEntry $entry, ConfirmWorkshopJobAction $action): RedirectResponse
    {
        $this->ensureUnowned($workshop);

        // Solo trabajos pendientes de confirmar: uno ya confirmado o rechazado no se toca desde el correo.
        abort_unless(
            MaintenanceEntry::whereKey($entry->id)
                ->where('workshop_id', $workshop->id)
                ->pendingConfirmation()
                ->exists(),
            404,
        );

        $done = $request->boolean('done');
        $action->execute($entry, $done);

        return back()->with('success', $done ? 'Trabajo confirmado.' : 'Hecho. Ya no aparece como tuyo.');
    }

    /**
     * Si la ficha ya tiene dueño, el taller entra con su cuenta y este enlace del correo deja de valer.
     */
    private function ensureUnowned(Workshop $workshop): void
    {
        abort_if(! $workshop->isUnowned(), 404);
    }
}
