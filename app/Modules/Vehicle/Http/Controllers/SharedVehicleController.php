<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Documents\Actions\ShowDocumentFileAction;
use App\Modules\Documents\Models\Document;
use App\Modules\Maintenance\Actions\SaveIssueAction;
use App\Modules\Maintenance\Actions\SaveMaintenanceEntryAction;
use App\Modules\Maintenance\Actions\ShowInvoiceAction;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Vehicle\Actions\UpdateKmAction;
use App\Modules\Vehicle\Http\Requests\SaveSharedIssueRequest;
use App\Modules\Vehicle\Http\Requests\SaveSharedMaintenanceRequest;
use App\Modules\Vehicle\Http\Requests\StoreSharedKmRequest;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Services\SharedActivityNotifier;
use App\Modules\Vehicle\Support\ShareAccess;
use App\Modules\Vehicle\Support\VehicleSharing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Ficha limitada del coche para quien lo comparte y sus tres acciones permitidas.
 */
class SharedVehicleController extends Controller
{
    public function show(Request $request, Vehicle $vehicle): Response
    {
        $access = $this->access($request, $vehicle);

        return Inertia::render('Vehicle/Shared/Show', [
            ...VehicleSharing::guestVehicle($vehicle, $access, $request->user()),
            'meta' => [
                'title' => "{$vehicle->brand} {$vehicle->model} · compartido",
                'private' => true,
            ],
        ]);
    }

    public function storeKm(StoreSharedKmRequest $request, Vehicle $vehicle, UpdateKmAction $action, SharedActivityNotifier $notifier): RedirectResponse
    {
        $reading = $action->execute($vehicle, $request->validated(), $request->user());
        $notifier->km($vehicle, $request->user(), $reading->km);

        return back()->with('success', 'Kilómetros guardados.');
    }

    public function storeMaintenance(SaveSharedMaintenanceRequest $request, Vehicle $vehicle, SaveMaintenanceEntryAction $action, SharedActivityNotifier $notifier): RedirectResponse
    {
        $data = Arr::only($request->validated(), [
            'type', 'title', 'description', 'km_at_service', 'service_date', 'cost',
        ]);

        $entry = $action->execute($vehicle, $data, null, null, $request->user());
        $notifier->maintenance($vehicle, $request->user(), $entry->title);

        return back()->with('success', 'Mantenimiento guardado.');
    }

    public function storeIssue(SaveSharedIssueRequest $request, Vehicle $vehicle, SaveIssueAction $action, SharedActivityNotifier $notifier): RedirectResponse
    {
        $data = Arr::only($request->validated(), ['title', 'description', 'reported_date', 'km']);

        $issue = $action->execute($vehicle, $data, null, $request->user());
        $notifier->issue($vehicle, $request->user(), $issue->title);

        return back()->with('success', 'Avería apuntada.');
    }

    public function leave(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->access($request, $vehicle);

        $vehicle->members()
            ->accepted()
            ->where('user_id', $request->user()->id)
            ->delete();

        return redirect()->route('vehicles.index')->with('success', 'Ya no compartes este coche.');
    }

    public function invoice(Request $request, Vehicle $vehicle, MaintenanceEntry $entry, ShowInvoiceAction $action): SymfonyResponse
    {
        $access = $this->access($request, $vehicle);
        abort_unless($access->can('invoices'), 403);
        abort_unless($entry->vehicle_id === $vehicle->id, 404);

        return $action->execute($entry);
    }

    public function document(Request $request, Vehicle $vehicle, Document $document, ShowDocumentFileAction $action): SymfonyResponse
    {
        $access = $this->access($request, $vehicle);
        abort_unless($document->vehicle_id === $vehicle->id, 404);

        $allowed = $document->type === 'factura'
            ? $access->can('invoices')
            : $access->can('documents');

        abort_unless($allowed, 403);

        return $action->execute($document);
    }

    public function jobPhoto(Request $request, Vehicle $vehicle, MaintenancePhoto $photo): SymfonyResponse
    {
        $access = $this->access($request, $vehicle);
        abort_unless($access->can('photos') && $access->can('history'), 403);
        abort_unless($photo->entry()->where('vehicle_id', $vehicle->id)->exists(), 404);

        return $photo->response();
    }

    public function photo(Request $request, Vehicle $vehicle, VehiclePhoto $photo): SymfonyResponse
    {
        $access = $this->access($request, $vehicle);
        abort_unless($access->can('photos'), 403);
        abort_unless($photo->vehicle_id === $vehicle->id && ! $photo->isPrivate(), 404);

        return $photo->response();
    }

    private function access(Request $request, Vehicle $vehicle): ShareAccess
    {
        $access = VehicleSharing::accessFor($vehicle, $request->user());

        abort_unless($access !== null, 403);

        return $access;
    }
}
