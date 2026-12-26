<?php

namespace App\Modules\VehicleImport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\VehicleImport\Actions\FinishImportAction;
use App\Modules\VehicleImport\Enums\ImportStep;
use App\Modules\VehicleImport\Http\Requests\FinishImportRequest;
use App\Modules\VehicleImport\Http\Requests\StoreImportRequest;
use App\Modules\VehicleImport\Models\ImportDocument;
use App\Modules\VehicleImport\Models\TemporaryPlate;
use App\Modules\VehicleImport\Models\VehicleImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class VehicleImportController extends Controller
{
    public function index(Request $request): Response
    {
        $imports = VehicleImport::where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(fn (VehicleImport $import) => [
                'id' => $import->id,
                'brand' => $import->brand,
                'model' => $import->model,
                'year' => $import->year,
                'step' => $import->current_step->label(),
                'done' => count($import->step_completion ?? []),
                'finished' => $import->isFinished(),
                'deadline' => $import->isFinished() ? null : $import->registrationDeadline()?->toDateString(),
            ]);

        return Inertia::render('Import/Index', [
            'imports' => $imports,
            'stepCount' => count(ImportStep::checklist()),
        ]);
    }

    public function store(StoreImportRequest $request): RedirectResponse
    {
        $import = VehicleImport::create([...$request->validated(), 'user_id' => $request->user()->id]);

        return redirect()->route('imports.show', $import);
    }

    public function show(VehicleImport $import): Response
    {
        $this->authorize('view', $import);

        $documents = $import->importDocuments()->oldest('id')->get();
        $plate = $import->temporaryPlates()->latest('id')->first();

        return Inertia::render('Import/Show', [
            'import' => [
                ...$import->only(['id', 'brand', 'model', 'year', 'link', 'vin', 'plate_original', 'plate_new', 'vehicle_id']),
                'purchase_date' => $import->purchase_date?->toDateString(),
                'arrival_date' => $import->arrival_date?->toDateString(),
                'deadline' => $import->registrationDeadline()?->toDateString(),
                'finished' => $import->isFinished(),
                'temporary_plate' => $plate ? [
                    'plate_number' => $plate->plate_number,
                    'expires_at' => $plate->expires_at->toDateString(),
                ] : null,
            ],
            'steps' => collect(ImportStep::checklist())->map(fn (ImportStep $step) => [
                'id' => $step->value,
                'label' => $step->label(),
                'help' => $step->help(),
                'done_at' => $import->step_completion[$step->value] ?? null,
                'expected' => $step->documents(),
                'documents' => $documents->where('step', $step)->values()->map(fn (ImportDocument $document) => [
                    'id' => $document->id,
                    'type' => $document->type,
                    'url' => route('import.documents.show', $document),
                ]),
            ]),
            'documentLabels' => ImportDocument::LABELS,
        ]);
    }

    public function update(StoreImportRequest $request, VehicleImport $import): RedirectResponse
    {
        $import->update($request->validated());

        return back()->with('success', 'Datos guardados.');
    }

    public function toggleStep(Request $request, VehicleImport $import, string $step): RedirectResponse
    {
        $this->authorize('update', $import);

        $step = ImportStep::tryFrom($step);
        abort_if(! $step || $step === ImportStep::COMPLETED || $import->isFinished(), 422);

        $import->toggleStep($step);

        return back();
    }

    public function temporaryPlate(Request $request, VehicleImport $import): RedirectResponse
    {
        $this->authorize('update', $import);

        $data = $request->validate([
            'plate_number' => ['required', 'string', 'max:20'],
            'expires_at' => ['required', 'date'],
        ], [], ['plate_number' => 'matrícula temporal', 'expires_at' => 'caducidad']);

        TemporaryPlate::updateOrCreate(['import_id' => $import->id], [...$data, 'issued_at' => now()]);

        return back()->with('success', 'Guardado. Te avisaremos por correo una semana antes y el día anterior.');
    }

    public function finish(FinishImportRequest $request, VehicleImport $import, FinishImportAction $action): RedirectResponse
    {
        abort_if($import->isFinished(), 422);

        $vehicle = $action->execute($import, $request->validated());

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Ya está en tu garaje, con sus papeles.');
    }

    public function confirmDelivery(VehicleImport $import): JsonResponse
    {
        $this->authorize('update', $import);

        $import->update(['delivery_confirmed_at' => now()]);

        // Auto-release H3 milestone if exists
        $h3Milestone = $import->paymentMilestones()
            ->where('milestone', 'H3_entrega')
            ->where('status', 'paid')
            ->first();

        if ($h3Milestone) {
            $h3Milestone->update([
                'status' => 'released',
                'released_at' => now(),
            ]);
        }

        return response()->json(['message' => 'Entrega confirmada. Fondos H3 liberados al importador.']);
    }

    public function destroy(VehicleImport $import): RedirectResponse
    {
        $this->authorize('delete', $import);

        $paths = $import->importDocuments()->pluck('file_path')->all();
        $import->delete();
        Storage::disk('local')->delete($paths);

        return redirect()->route('imports.index')->with('success', 'Importación borrada.');
    }
}
