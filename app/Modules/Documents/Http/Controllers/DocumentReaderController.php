<?php

namespace App\Modules\Documents\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Documents\Actions\AnalyzeDocumentAction;
use App\Modules\Documents\Actions\StoreReviewedDocumentAction;
use App\Modules\Documents\Http\Requests\AnalyzeDocumentRequest;
use App\Modules\Documents\Http\Requests\StoreReviewedDocumentRequest;
use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use App\Modules\Maintenance\Services\DocumentReaderInterface;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentReaderController extends Controller
{
    public function create(Request $request, Vehicle $vehicle, DocumentReaderInterface $reader): Response
    {
        $this->authorize('update', $vehicle->garage);

        return Inertia::render('Documents/Read', [
            'vehicle' => $vehicle->only(['id', 'brand', 'model', 'plate', 'vin']),
            'hasConsent' => $request->user()->hasAiDocumentConsent(),
            'documentReaderAvailable' => $reader->available(),
        ]);
    }

    public function analyze(AnalyzeDocumentRequest $request, Vehicle $vehicle, AnalyzeDocumentAction $action): JsonResponse
    {
        try {
            $result = $action->execute(
                $vehicle,
                $request->file('file'),
                (string) $request->validated('tipo'),
                (int) $request->user()->id,
                $request->file('file_back'),
            );
        } catch (DocumentReadingException $exception) {
            return response()->json(['message' => $exception->getMessage()], $exception->status);
        }

        return response()->json($result);
    }

    public function store(StoreReviewedDocumentRequest $request, Vehicle $vehicle, StoreReviewedDocumentAction $action): RedirectResponse
    {
        $validated = $request->validated();
        $result = $action->execute(
            $vehicle,
            $validated['tipo'],
            $validated['datos'],
            $request->file('file'),
            $validated['title'] ?? null,
            (bool) ($validated['apply_to_vehicle'] ?? true),
            is_array($validated['confirmar'] ?? null) ? $validated['confirmar'] : [],
            $request->user(),
        );

        $message = match (true) {
            $result['avisos'] !== [] => 'Documento guardado, pero no se han aplicado los datos a la ficha técnica porque el bastidor o la matrícula no coinciden con este coche.',
            $result['specs_applied'] => 'Documento guardado y ficha técnica actualizada.',
            default => 'Documento guardado.',
        };

        return redirect()->route('documents.show', $result['document'])->with('success', $message);
    }
}
