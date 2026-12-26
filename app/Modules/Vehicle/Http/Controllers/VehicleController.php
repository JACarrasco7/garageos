<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Alerts\Support\VehicleAlertPanel;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Actions\GenerateVehicleReportAction;
use App\Modules\Vehicle\Actions\RegisterVehicleAction;
use App\Modules\Vehicle\Http\Requests\StoreVehicleRequest;
use App\Modules\Vehicle\Http\Requests\UpdateVehicleRequest;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\KmTimeline;
use App\Modules\Vehicle\Support\ShareQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class VehicleController extends Controller
{
    public function index(): Response
    {
        $vehicles = Vehicle::with('photos')
            ->whereHas('garage', fn ($q) => $q->where('user_id', auth()->id()))
            ->orderByDesc('is_active')
            ->latest()
            ->get()
            ->map(fn (Vehicle $vehicle) => [
                ...$vehicle->only(['id', 'plate', 'brand', 'model', 'year', 'fuel_type', 'current_km', 'is_active']),
                'cover' => $vehicle->photos->firstWhere('category', 'principal')?->thumbnail_url,
            ]);

        return Inertia::render('Vehicle/Index', [
            'vehicles' => $vehicles,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Vehicle/Create', [
            'garages' => Garage::where('user_id', auth()->id())->get(['id', 'name']),
        ]);
    }

    public function store(StoreVehicleRequest $request, RegisterVehicleAction $action): RedirectResponse
    {
        $data = $request->validated();
        $data['garage_id'] ??= $request->user()->defaultGarage()->id;

        $vehicle = $action->execute($data);

        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', 'Vehículo registrado correctamente.');
    }

    public function mobileIndex(): Response
    {
        $vehicles = Vehicle::with('photos')
            ->whereHas('garage', fn ($q) => $q->where('user_id', auth()->id()))
            ->orderByDesc('is_active')
            ->latest()
            ->get()
            ->map(fn (Vehicle $vehicle) => [
                ...$vehicle->only(['id', 'plate', 'brand', 'model', 'year', 'fuel_type', 'current_km', 'is_active']),
                'cover' => $vehicle->photos->firstWhere('category', 'principal')?->thumbnail_url,
            ]);

        return Inertia::render('Mobile/Vehicle/Index', [
            'vehicles' => $vehicles,
        ]);
    }

    public function mobileCreate(): Response
    {
        $garages = Garage::where('user_id', auth()->id())->get(['id', 'name']);

        return Inertia::render('Mobile/Vehicle/Create', [
            'garages' => $garages,
        ]);
    }

    public function mobileShow(Vehicle $vehicle): Response
    {
        Gate::authorize('view', $vehicle->garage);

        $vehicle->load([
            'specs',
            'photos' => fn ($q) => $q->orderBy('sort_order'),
            'documents' => fn ($q) => $q->latest()->limit(10),
            'maintenanceEntries' => fn ($q) => $q->latest('service_date')->latest('id')->limit(10),
        ]);

        return Inertia::render('Mobile/Vehicle/Show', [
            'vehicle' => $vehicle,
            'alertPanel' => VehicleAlertPanel::for($vehicle),
            'kmTimeline' => KmTimeline::for($vehicle)->toArray(),
        ]);
    }

    public function mobilePhotos(Vehicle $vehicle): Response
    {
        Gate::authorize('view', $vehicle->garage);

        $vehicle->load(['photos' => fn ($q) => $q->orderBy('sort_order')]);

        return Inertia::render('Mobile/Vehicle/VehiclePhotos', [
            'vehicle' => $vehicle,
        ]);
    }

    public function show(Vehicle $vehicle): Response
    {
        Gate::authorize('view', $vehicle->garage);

        $vehicle->load([
            'specs',
            'photos',
            'documents' => fn ($q) => $q->latest()->limit(10),
            'maintenanceEntries' => fn ($q) => $q->latest('service_date')->latest('id')->limit(10),
        ]);

        $transfer = $vehicle->transfers()->pending()->latest()->first();

        return Inertia::render('Vehicle/Show', [
            'vehicle' => $vehicle,
            'cover' => $vehicle->photos->firstWhere('category', 'principal')?->thumbnail_url,
            'shareUrl' => route('public.vehicles.show', $vehicle->qr_token),
            'qr' => ShareQr::dataUri($vehicle),
            'transfer' => $transfer ? [
                'url' => route('transfers.show', $transfer->token),
                'include_invoices' => $transfer->include_invoices,
                'expires_at' => $transfer->expires_at->toDateString(),
            ] : null,
            'alertPanel' => VehicleAlertPanel::for($vehicle),
            'kmTimeline' => KmTimeline::for($vehicle)->toArray(),
        ]);
    }

    public function updateShare(Request $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $validated = $request->validate([
            'share_history' => ['required', 'boolean'],
            'share_invoices' => ['required', 'boolean'],
        ]);

        $vehicle->update($validated);

        return back()->with('success', 'Opciones del enlace guardadas');
    }

    public function regenerateShareLink(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $vehicle->update(['qr_token' => Str::random(64)]);

        return back()->with('success', 'Enlace nuevo creado. El anterior ya no funciona.');
    }

    public function shareQr(Vehicle $vehicle): SymfonyResponse
    {
        Gate::authorize('view', $vehicle->garage);

        return response(ShareQr::svg($vehicle), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="qr-'.Str::slug("{$vehicle->brand} {$vehicle->model}").'.svg"',
        ]);
    }

    public function activate(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $vehicle->update(['is_active' => true]);

        return back()->with('success', 'Coche activado de nuevo.');
    }

    public function edit(Vehicle $vehicle): Response
    {
        Gate::authorize('update', $vehicle->garage);

        $garages = Garage::where('user_id', auth()->id())->get(['id', 'name']);

        return Inertia::render('Vehicle/Edit', [
            // Las fechas, como día: al pasar a JSON irían en UTC y saldría el día anterior.
            'vehicle' => [
                ...$vehicle->load('specs')->toArray(),
                'registration_date' => $vehicle->registration_date?->toDateString(),
                'purchase_date' => $vehicle->purchase_date?->toDateString(),
            ],
            'garages' => $garages,
        ]);
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($vehicle, $data) {
            $vehicle->update(Arr::except($data, 'specs'));

            if (! empty($data['specs'])) {
                $vehicle->specs()->updateOrCreate([], $data['specs']);
            }
        });

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Vehículo actualizado');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $vehicle->update(['is_active' => false]);

        return redirect()->route('vehicles.index')->with('success', 'Vehículo desactivado');
    }

    public function generateReport(Vehicle $vehicle, GenerateVehicleReportAction $action): SymfonyResponse
    {
        Gate::authorize('view', $vehicle->garage);

        return response($action->execute($vehicle), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="historial-'.Str::slug("{$vehicle->brand} {$vehicle->model}").'.pdf"',
        ]);
    }
}
