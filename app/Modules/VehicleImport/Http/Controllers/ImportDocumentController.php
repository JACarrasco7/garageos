<?php

namespace App\Modules\VehicleImport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\VehicleImport\Enums\ImportStep;
use App\Modules\VehicleImport\Models\ImportDocument;
use App\Modules\VehicleImport\Models\VehicleImport;
use App\Support\PhotoStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ImportDocumentController extends Controller
{
    public function store(Request $request, VehicleImport $import): RedirectResponse
    {
        $this->authorize('update', $import);
        abort_if($import->isFinished(), 422);

        $data = $request->validate([
            'step' => ['required', Rule::in(array_column(ImportStep::checklist(), 'value'))],
            'type' => ['required', Rule::in(array_keys(ImportDocument::LABELS))],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ], ['file.max' => 'El fichero no puede pasar de 10 MB.']);

        $import->importDocuments()->create([
            'step' => $data['step'],
            'type' => $data['type'],
            'file_path' => PhotoStore::storeDocument($request->file('file'), "import-documents/{$import->id}"),
        ]);

        return back()->with('success', 'Papel guardado.');
    }

    public function show(ImportDocument $document): Response
    {
        $this->authorize('view', $document->vehicleImport);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->response($document->file_path, basename($document->file_path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(ImportDocument $document): RedirectResponse
    {
        $this->authorize('update', $document->vehicleImport);

        $document->delete();
        Storage::disk('local')->delete($document->file_path);

        return back()->with('success', 'Papel borrado.');
    }
}
