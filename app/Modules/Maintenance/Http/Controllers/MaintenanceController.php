<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\ShowInvoiceAction;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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
            ->with('workshop')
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
            ->with('workshop')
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

        return Inertia::render('Maintenance/Create', ['vehicle' => $vehicle]);
    }

    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->authorize('update', $vehicle->garage);

        $validated = $request->validate([
            'type' => ['required', 'in:aceite,filtros,neumaticos,frenos,distribucion,embrague,bateria,itv,revision_general,otro'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'km_at_service' => ['required', 'integer', 'min:0'],
            'service_date' => ['required', 'date'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        DB::transaction(function () use ($request, $vehicle, $validated) {
            $data = Arr::except($validated, 'invoice');

            if ($file = $request->file('invoice')) {
                // Disco privado. No se lanza DocumentUploaded para que el OCR
                // no cree una segunda entrada con la misma factura.
                $data['document_id'] = $vehicle->documents()->create([
                    'type' => 'factura',
                    'title' => $validated['title'],
                    'file_path' => $file->store('documents/'.$vehicle->id, 'local'),
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                    'km_at_time' => $validated['km_at_service'],
                    'document_date' => $validated['service_date'],
                    'amount' => $validated['cost'] ?? null,
                ])->id;
            }

            $vehicle->maintenanceEntries()->create($data);
        });

        if ($validated['km_at_service'] > $vehicle->current_km) {
            $vehicle->update(['current_km' => $validated['km_at_service']]);
        }

        return back()->with('success', 'Entrada de mantenimiento añadida');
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
            ->with('workshop')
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

        return Inertia::render('Mobile/Maintenance/Create', ['vehicle' => $vehicle]);
    }
}
