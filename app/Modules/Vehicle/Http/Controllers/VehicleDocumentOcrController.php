<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Services\VehicleDocumentOcrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class VehicleDocumentOcrController extends Controller
{
    public function __construct(
        protected VehicleDocumentOcrService $ocrService
    ) {}

    public function create()
    {
        return Inertia::render('Vehicle/ImportDocument');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'document' => ['required', 'file', 'image', 'max:10240'],
        ]);

        $file = $validated['document'];
        $name = 'ocr_'.uniqid().'.'.$file->extension();
        $content = file_get_contents($file->getRealPath() ?: $file->getPathname());
        Storage::put('temp/'.$name, $content);
        $fullPath = Storage::path('temp/'.$name);

        $data = $this->ocrService->extractVehicleData($fullPath);

        Storage::delete('temp/'.$name);

        if ($request->expectsJson()) {
            return response()->json([
                'extracted_data' => $data,
            ]);
        }

        return back()->with([
            'extracted_data' => $data,
            'document_path' => 'temp/'.$name,
        ]);
    }
}
