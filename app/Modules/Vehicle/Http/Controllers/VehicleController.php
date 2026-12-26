<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Alerts\Support\VehicleAlertPanel;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Actions\RecommendServicePackAction;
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
        $vehicles = Vehicle::with(['specs', 'garage'])
            ->whereHas('garage', fn ($q) => $q->where('user_id', auth()->id()))
            ->latest()
            ->get();

        return Inertia::render('Vehicle/Index', [
            'vehicles' => $vehicles,
        ]);
    }

    public function create(): SymfonyResponse
    {
        return redirect()->route('vehicles.wizard');
    }

    public function wizard(): Response
    {
        $garages = Garage::where('user_id', auth()->id())->get(['id', 'name']);

        return Inertia::render('Vehicle/Wizard', [
            'garages' => $garages,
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
        $vehicles = Vehicle::with(['specs', 'garage'])
            ->whereHas('garage', fn ($q) => $q->where('user_id', auth()->id()))
            ->latest()
            ->get();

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

    public function mobileWizard(): Response
    {
        $garages = Garage::where('user_id', auth()->id())->get(['id', 'name']);

        return Inertia::render('Mobile/Vehicle/Wizard', [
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
            'maintenanceEntries' => fn ($q) => $q->latest()->limit(10),
        ]);

        $recommendedPack = app(RecommendServicePackAction::class)->execute($vehicle);

        return Inertia::render('Mobile/Vehicle/Show', [
            'vehicle' => array_merge($vehicle->toArray(), [
                'recommended_service_pack' => $recommendedPack?->load('affiliateLinks'),
            ]),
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
            'maintenanceEntries' => fn ($q) => $q->latest()->limit(10),
        ]);

        $transfer = $vehicle->transfers()->pending()->latest()->first();

        return Inertia::render('Vehicle/Show', [
            'vehicle' => $vehicle,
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
            'vehicle' => $vehicle->load('specs'),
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
