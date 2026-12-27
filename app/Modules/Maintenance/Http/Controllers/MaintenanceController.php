<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\DeleteMaintenanceEntryAction;
use App\Modules\Maintenance\Actions\SaveMaintenanceEntryAction;
use App\Modules\Maintenance\Actions\ShowInvoiceAction;
use App\Modules\Maintenance\Http\Requests\SaveBulkMaintenanceRequest;
use App\Modules\Maintenance\Http\Requests\SaveMaintenanceRequest;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Support\IssueJobDraft;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
            'stats' => $this->stats($entries),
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
            'stats' => $this->stats($entries),
        ]);
    }

    private function stats(Collection $entries): array
    {
        return [
            'total_cost' => (float) $entries->sum('cost'),
            'with_invoice' => $entries->whereNotNull('document_id')->count(),
            'entries_count' => $entries->count(),
        ];
    }

    public function create(Request $request, Vehicle $vehicle): Response
    {
        $this->authorize('update', $vehicle->garage);

        $asked = $request->validate(['issue' => ['nullable', 'integer', 'min:1']]);

        return Inertia::render('Maintenance/Create', [
            'vehicle' => $vehicle,
            'workshops' => $this->workshops(),
            'issues' => $this->issueOptions($vehicle),
            'initial' => IssueJobDraft::forVehicle($vehicle, $asked['issue'] ?? null),
        ]);
    }

    public function store(SaveMaintenanceRequest $request, Vehicle $vehicle, SaveMaintenanceEntryAction $action): RedirectResponse
    {
        $action->execute($vehicle, $request->validated(), $request->file('invoice'));

        return $this->toList($vehicle)->with('success', 'Mantenimiento guardado.');
    }

    public function bulk(Vehicle $vehicle): Response
    {
        $this->authorize('update', $vehicle->garage);

        return Inertia::render('Maintenance/Bulk', ['vehicle' => $vehicle->only(['id', 'brand', 'model', 'current_km'])]);
    }

    public function storeBulk(SaveBulkMaintenanceRequest $request, Vehicle $vehicle, SaveMaintenanceEntryAction $action): RedirectResponse
    {
        // De más antiguo a más nuevo: así los km actuales y el aviso del aceite acaban bien.
        $entries = collect($request->validated('entries'))->sortBy('service_date');

        DB::transaction(fn () => $entries->each(fn (array $entry) => $action->execute($vehicle, $entry, null)));

        return redirect()->route('maintenance.vehicle.index', $vehicle)
            ->with('success', $entries->count() === 1 ? 'Trabajo guardado.' : "{$entries->count()} trabajos guardados.");
    }

    public function edit(MaintenanceEntry $entry): Response
    {
        $this->authorize('update', $entry->vehicle->garage);

        $issue = VehicleIssue::where('maintenance_entry_id', $entry->id)->first();

        return Inertia::render('Maintenance/Create', [
            'vehicle' => $entry->vehicle,
            'workshops' => $this->workshops(),
            'issues' => $this->issueOptions($entry->vehicle, $issue?->id),
            'entry' => [
                ...$entry->only(['id', 'type', 'title', 'description', 'km_at_service', 'cost', 'notes', 'workshop_id']),
                'service_date' => $entry->service_date->toDateString(),
                'has_invoice' => $entry->hasInvoice(),
                'issue_id' => $issue?->id,
                'photos' => $entry->photos()->pluck('id'),
            ],
        ]);
    }

    public function update(SaveMaintenanceRequest $request, MaintenanceEntry $entry, SaveMaintenanceEntryAction $action): RedirectResponse
    {
        $action->execute($entry->vehicle, $request->validated(), $request->file('invoice'), $entry);

        return $this->toList($entry->vehicle)->with('success', 'Cambios guardados.');
    }

    public function destroy(Request $request, MaintenanceEntry $entry, DeleteMaintenanceEntryAction $action): RedirectResponse
    {
        $this->authorize('update', $entry->vehicle->garage);

        $action->execute($entry);

        return $this->toList($entry->vehicle)->with('success', 'Mantenimiento borrado.');
    }

    private function workshops(): Collection
    {
        return Workshop::where('is_verified', true)->orderBy('name')->limit(500)->get(['id', 'name', 'city']);
    }

    /**
     * Averías que puede arreglar este trabajo: las abiertas y, al editar, la que ya tenía enlazada.
     */
    private function issueOptions(Vehicle $vehicle, ?int $includeId = null): Collection
    {
        return $vehicle->issues()
            ->where(function ($query) use ($includeId) {
                $query->whereNull('closed_at');

                if ($includeId) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->orderByDesc('reported_date')
            ->orderByDesc('id')
            ->get(['id', 'title', 'reported_date'])
            ->map(fn (VehicleIssue $issue) => [
                'id' => $issue->id,
                'title' => $issue->title,
                'reported_date' => $issue->reported_date->toDateString(),
            ]);
    }

    private function toList(Vehicle $vehicle): RedirectResponse
    {
        return redirect()->route('maintenance.vehicle.index', $vehicle);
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
}
