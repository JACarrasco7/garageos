<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\DeleteMaintenanceEntryAction;
use App\Modules\Maintenance\Actions\SaveMaintenanceEntryAction;
use App\Modules\Maintenance\Actions\ShowInvoiceAction;
use App\Modules\Maintenance\Http\Requests\SaveMaintenanceRequest;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class MaintenanceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $vehicleIds = Vehicle::query()
            ->whereHas('garage', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->pluck('id');

        $vehicles = Vehicle::whereIn('id', $vehicleIds)->get();
        $entries = MaintenanceEntry::whereIn('vehicle_id', $vehicleIds)
            ->with(['workshop:id,name', 'photos:id,maintenance_entry_id'])
            ->orderByDesc('service_date')
            ->get();

        return Inertia::render('Maintenance/Index', [
            'vehicle' => $vehicles->first(),
            'vehicles' => $vehicles,
            'entries' => $entries,
            'stats' => $this->stats($entries, $vehicles->sum('current_km')),
        ]);
    }

    public function indexForVehicle(Vehicle $vehicle): Response
    {
        $this->authorize('view', $vehicle->garage);

        $entries = $vehicle->maintenanceEntries()
            ->with(['workshop:id,name', 'photos:id,maintenance_entry_id'])
            ->orderByDesc('service_date')
            ->get();

        return Inertia::render('Maintenance/Index', [
            'vehicle' => $vehicle,
            'vehicles' => collect([$vehicle]),
            'entries' => $entries,
            'stats' => $this->stats($entries, $vehicle->current_km),
        ]);
    }

    private function stats(Collection $entries, int $km): array
    {
        $totalCost = (float) $entries->sum('cost');

        return [
            'total_cost' => $totalCost,
            'cost_per_km' => $km > 0 ? round($totalCost / $km, 2) : null,
            'entries_count' => $entries->count(),
        ];
    }

    public function create(Vehicle $vehicle): Response
    {
        $this->authorize('update', $vehicle->garage);

        return Inertia::render('Maintenance/Create', ['vehicle' => $vehicle, 'workshops' => $this->workshops()]);
    }

    public function store(SaveMaintenanceRequest $request, Vehicle $vehicle, SaveMaintenanceEntryAction $action): RedirectResponse
    {
        $action->execute($vehicle, $request->validated(), $request->file('invoice'));

        return $this->toList($request, $vehicle)->with('success', 'Mantenimiento guardado.');
    }

    public function edit(Request $request, MaintenanceEntry $entry): Response
    {
        $this->authorize('update', $entry->vehicle->garage);

        return Inertia::render($request->routeIs('mobile.*') ? 'Mobile/Maintenance/Create' : 'Maintenance/Create', [
            'vehicle' => $entry->vehicle,
            'workshops' => $this->workshops(),
            'entry' => [
                ...$entry->only(['id', 'type', 'title', 'description', 'km_at_service', 'cost', 'notes', 'workshop_id']),
                'service_date' => $entry->service_date->toDateString(),
                'has_invoice' => $entry->hasInvoice(),
                'photos' => $entry->photos()->pluck('id'),
            ],
        ]);
    }

    public function update(SaveMaintenanceRequest $request, MaintenanceEntry $entry, SaveMaintenanceEntryAction $action): RedirectResponse
    {
        $action->execute($entry->vehicle, $request->validated(), $request->file('invoice'), $entry);

        return $this->toList($request, $entry->vehicle)->with('success', 'Cambios guardados.');
    }

    public function destroy(Request $request, MaintenanceEntry $entry, DeleteMaintenanceEntryAction $action): RedirectResponse
    {
        $this->authorize('update', $entry->vehicle->garage);

        $action->execute($entry);

        return $this->toList($request, $entry->vehicle)->with('success', 'Mantenimiento borrado.');
    }

    private function workshops(): Collection
    {
        return Workshop::where('is_verified', true)->orderBy('name')->limit(500)->get(['id', 'name', 'city']);
    }

    private function toList(Request $request, Vehicle $vehicle): RedirectResponse
    {
        return redirect()->route($request->routeIs('mobile.*') ? 'mobile.maintenance.index' : 'maintenance.vehicle.index', $vehicle);
    }

    public function photo(MaintenancePhoto $photo): SymfonyResponse
    {
        $this->authorize('view', $photo->entry->vehicle->garage);

        return $photo->response();
    }

    public function invoice(MaintenanceEntry $entry, ShowInvoiceAction $action): SymfonyResponse
    {
        $this->authorize('view', $entry->vehicle->garage);

        return $action->execute($entry);
    }

    public function mobileIndex(Vehicle $vehicle): Response
    {
        $this->authorize('view', $vehicle->garage);

        $entries = $vehicle->maintenanceEntries()
            ->with(['workshop:id,name', 'photos:id,maintenance_entry_id'])
            ->orderByDesc('service_date')
            ->get();

        return Inertia::render('Mobile/Maintenance/Index', [
            'vehicle' => $vehicle,
            'entries' => $entries,
        ]);
    }

    public function mobileCreate(Vehicle $vehicle): Response
    {
        $this->authorize('update', $vehicle->garage);

        return Inertia::render('Mobile/Maintenance/Create', ['vehicle' => $vehicle, 'workshops' => $this->workshops()]);
    }
}
