<?php

namespace App\Modules\Documents\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Documents\Actions\ShowDocumentFileAction;
use App\Modules\Documents\Actions\UploadDocumentAction;
use App\Modules\Documents\Http\Requests\StoreDocumentRequest;
use App\Modules\Documents\Models\Document;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class DocumentController extends Controller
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
        $documents = Document::whereIn('vehicle_id', $vehicleIds)
            ->latest()
            ->get()
            ->groupBy('type');

        return Inertia::render('Documents/Index', [
            'vehicle' => $vehicles->first(),
            'vehicles' => $vehicles,
            'documents' => $documents,
        ]);
    }

    public function indexForVehicle(Vehicle $vehicle): Response
    {
        $this->authorize('view', $vehicle->garage);

        $documents = $vehicle->documents()
            ->latest()
            ->get()
            ->groupBy('type');

        return Inertia::render('Documents/Index', [
            'vehicle' => $vehicle,
            'vehicles' => collect([$vehicle]),
            'documents' => $documents,
        ]);
    }

    public function create(Vehicle $vehicle): Response
    {
        $this->authorize('update', $vehicle->garage);

        return Inertia::render('Documents/Upload', ['vehicle' => $vehicle]);
    }

    public function store(StoreDocumentRequest $request, Vehicle $vehicle, UploadDocumentAction $action): RedirectResponse
    {
        $this->authorize('update', $vehicle->garage);

        $action->execute($vehicle, $request->validated(), $request->file('file'));

        return redirect()->route('documents.vehicle.index', $vehicle)
            ->with('success', 'Documento subido correctamente.');
    }

    public function show(Document $document): Response
    {
        $this->authorize('view', $document->vehicle->garage);

        return Inertia::render('Documents/Show', [
            'document' => $document,
        ]);
    }

    public function file(Document $document, ShowDocumentFileAction $action): SymfonyResponse
    {
        $this->authorize('view', $document->vehicle->garage);

        return $action->execute($document);
    }

    public function destroy(Document $document): RedirectResponse
    {
        $vehicle = $document->vehicle;
        $this->authorize('update', $vehicle->garage);

        $document->delete();

        return redirect()->route('documents.vehicle.index', $vehicle)->with('success', 'Documento borrado.');
    }

    public function mobileIndex(Vehicle $vehicle): Response
    {
        $this->authorize('view', $vehicle->garage);

        $documents = $vehicle->documents()
            ->latest()
            ->get();

        return Inertia::render('Mobile/Documents/Index', [
            'vehicle' => $vehicle,
            'documents' => $documents,
        ]);
    }

    public function mobileCreate(Vehicle $vehicle): Response
    {
        $this->authorize('update', $vehicle->garage);

        return Inertia::render('Mobile/Documents/Upload', ['vehicle' => $vehicle]);
    }

    public function mobileStore(StoreDocumentRequest $request, Vehicle $vehicle, UploadDocumentAction $action): RedirectResponse
    {
        $this->authorize('update', $vehicle->garage);

        $action->execute($vehicle, $request->validated(), $request->file('file'));

        return redirect()->route('mobile.documents.index', $vehicle)
            ->with('success', 'Documento subido correctamente.');
    }
}
