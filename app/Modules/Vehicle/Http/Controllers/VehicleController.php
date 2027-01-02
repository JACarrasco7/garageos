<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Alerts\Support\VehicleAlertPanel;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Services\DocumentReaderInterface;
use App\Modules\Maintenance\Support\MaintenancePlan;
use App\Modules\Vehicle\Actions\DeleteVehicleAction;
use App\Modules\Vehicle\Actions\GenerateVehicleReportAction;
use App\Modules\Vehicle\Actions\RegisterVehicleAction;
use App\Modules\Vehicle\Http\Requests\DeleteVehicleRequest;
use App\Modules\Vehicle\Http\Requests\StoreVehicleRequest;
use App\Modules\Vehicle\Http\Requests\UpdateVehicleRequest;
use App\Modules\Vehicle\Http\Requests\UpdateVehicleShareRequest;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Services\NullVehicleDataLookup;
use App\Modules\Vehicle\Services\VehicleDataLookup;
use App\Modules\Vehicle\Support\ItvPanel;
use App\Modules\Vehicle\Support\KmTimeline;
use App\Modules\Vehicle\Support\ShareQr;
use App\Modules\Vehicle\Support\VehicleDataOrigin;
use App\Modules\Vehicle\Support\VehicleSharing;
use App\Support\Analytics;
use App\Support\VehicleModelPage;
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
                'cover' => $vehicle->coverUrl(),
            ]);

        return Inertia::render('Vehicle/Index', [
            'vehicles' => $vehicles,
            'sharedVehicles' => VehicleSharing::sharedWith(auth()->user()),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Vehicle/Create', [
            'garages' => Garage::where('user_id', auth()->id())->get(['id', 'name']),
            'lookupEnabled' => $this->lookupEnabled(),
            'hasConsent' => $request->user()?->hasAiDocumentConsent() ?? false,
            'documentReaderAvailable' => app(DocumentReaderInterface::class)->available(),
        ]);
    }

    private function lookupEnabled(): bool
    {
        return ! app(VehicleDataLookup::class) instanceof NullVehicleDataLookup;
    }

    public function store(StoreVehicleRequest $request, RegisterVehicleAction $action): RedirectResponse
    {
        $data = $request->validated();
        $data['garage_id'] ??= $request->user()->defaultGarage()->id;

        $vehicle = $action->execute($data);
        $isFirstVehicle = Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $request->user()->id))->count() === 1;

        if ($isFirstVehicle) {
            $channel = collect($data['data_origin'] ?? [])->contains(VehicleDataOrigin::PLATE) ? 'matricula' : 'formulario';
            Analytics::record(Analytics::FIRST_VEHICLE, $channel);

            return redirect()->route('maintenance.create', $vehicle)
                ->with('success', 'Vehículo registrado. Ahora apunta su primer trabajo.');
        }

        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', 'Vehículo registrado correctamente.');
    }

    public function show(Vehicle $vehicle): Response
    {
        Gate::authorize('view', $vehicle->garage);

        $vehicle->load([
            'garage',
            'specs',
            'photos',
            'documents' => fn ($q) => $q->latest()->limit(10),
            'maintenanceEntries' => fn ($q) => $q->with('creator:id,name')->latest('service_date')->latest('id')->limit(10),
        ]);

        $ownerId = (int) $vehicle->garage->user_id;

        $vehicle->maintenanceEntries->each(function ($entry) use ($ownerId) {
            $entry->setAttribute(
                'created_by_name',
                $entry->created_by && $entry->created_by !== $ownerId ? $entry->creator?->attributionName() : null,
            );
        });

        $transfer = $vehicle->transfers()->pending()->latest()->first();
        $timeline = KmTimeline::for($vehicle);
        $vehicle->loadCount('maintenanceEntries');

        return Inertia::render('Vehicle/Show', [
            'vehicle' => [
                ...$vehicle->toArray(),
                'share_expires_at' => $vehicle->share_expires_at?->toDateString(),
            ],
            'maintenanceTotal' => $vehicle->maintenance_entries_count,
            'cover' => $vehicle->coverUrl(),
            'modelPageUrl' => VehicleModelPage::url($vehicle->brand, $vehicle->model),
            'shareUrl' => route('public.vehicles.show', $vehicle->qr_token),
            'shareStats' => VehicleSharing::shareStats($vehicle),
            'qr' => ShareQr::dataUri($vehicle),
            'transfer' => $transfer ? [
                'url' => route('transfers.show', $transfer->token),
                'include_invoices' => $transfer->include_invoices,
                'show_open_issues' => $transfer->show_open_issues,
                'expires_at' => $transfer->expires_at->toDateString(),
            ] : null,
            'alertPanel' => VehicleAlertPanel::for($vehicle),
            'itvPanel' => ItvPanel::for($vehicle),
            'kmTimeline' => $this->kmTimeline($vehicle, $timeline, $ownerId),
            'maintenancePlan' => MaintenancePlan::forVehicle($vehicle, $timeline),
            'issues' => $this->issues($vehicle),
            'members' => VehicleSharing::ownerPanel($vehicle),
            'shareLinks' => VehicleSharing::shareLinksPanel($vehicle),
        ]);
    }

    /**
     * Las averías solo se enseñan al dueño: ni enlace público ni informe.
     */
    private function issues(Vehicle $vehicle): array
    {
        $ownerId = $vehicle->garage->user_id;

        return $vehicle->issues()
            ->with(['maintenanceEntry:id,title,service_date', 'creator:id,name'])
            ->orderBy('closed_at')
            ->orderByDesc('reported_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (VehicleIssue $issue) => [
                'id' => $issue->id,
                'title' => $issue->title,
                'description' => $issue->description,
                'reported_date' => $issue->reported_date->toDateString(),
                'km' => $issue->km,
                'is_open' => $issue->isOpen(),
                'closed_at' => $issue->closed_at?->toDateString(),
                'photo_url' => $issue->photo_path ? route('issues.photo', $issue) : null,
                'created_by_name' => $issue->created_by && $issue->created_by !== $ownerId
                    ? $issue->creator?->attributionName()
                    : null,
                'entry' => $issue->maintenanceEntry ? [
                    'id' => $issue->maintenanceEntry->id,
                    'title' => $issue->maintenanceEntry->title,
                    'service_date' => $issue->maintenanceEntry->service_date->toDateString(),
                ] : null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function kmTimeline(Vehicle $vehicle, KmTimeline $timeline, int $ownerId): array
    {
        $data = $timeline->toArray();
        $creators = User::whereIn('id', collect($data['readings'])->pluck('created_by')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        $data['readings'] = collect($data['readings'])->map(function (array $reading) use ($creators, $ownerId) {
            $creatorId = $reading['created_by'] ?? null;
            unset($reading['created_by']);

            return [
                ...$reading,
                'created_by_name' => $creatorId && $creatorId !== $ownerId
                    ? $creators->get($creatorId)?->attributionName()
                    : null,
            ];
        })->all();

        return $data;
    }

    public function updateShare(UpdateVehicleShareRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validated();

        $wasShared = $vehicle->share_enabled;
        $vehicle->update($validated);

        if (! $wasShared && $vehicle->share_enabled) {
            Analytics::record(Analytics::SHARE_LINK_CREATED);
        }

        return back()->with('success', 'Opciones del enlace guardadas');
    }

    public function regenerateShareLink(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $vehicle->update(['qr_token' => Str::random(64)]);
        Analytics::record(Analytics::SHARE_LINK_CREATED);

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
            'lookupEnabled' => $this->lookupEnabled(),
        ]);
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validated();
        $origins = $data['data_origin'] ?? [];
        unset($data['data_origin']);

        DB::transaction(function () use ($vehicle, $data, $origins) {
            $vehicle->loadMissing('specs');
            $resolved = VehicleDataOrigin::forUpdate($vehicle, $data, $origins);

            $vehicle->update([
                ...Arr::except($resolved['data'], 'specs'),
                'data_origin' => $resolved['origins'],
            ]);

            if (! empty($resolved['data']['specs'])) {
                $vehicle->specs()->updateOrCreate([], $resolved['data']['specs']);
            }
        });

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Vehículo actualizado');
    }

    public function deactivate(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $vehicle->update(['is_active' => false]);

        return redirect()->route('vehicles.index')->with('success', 'Vehículo desactivado');
    }

    public function destroy(DeleteVehicleRequest $request, Vehicle $vehicle, DeleteVehicleAction $action): RedirectResponse
    {
        $action->execute($vehicle);

        return redirect()->route('vehicles.index')->with('success', 'Coche borrado definitivamente.');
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
