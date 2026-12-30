<?php

namespace App\Modules\Documents\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Documents\Actions\AnalyzeDocumentAction;
use App\Modules\Documents\Http\Requests\AnalyzeVehicleDocumentRequest;
use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use Illuminate\Http\JsonResponse;

class VehicleDocumentReaderController extends Controller
{
    public function analyze(AnalyzeVehicleDocumentRequest $request, AnalyzeDocumentAction $action): JsonResponse
    {
        try {
            $result = $action->executeForNewVehicle(
                $request->file('file'),
                'ficha',
                (int) $request->user()->id,
                $request->file('file_back'),
            );
        } catch (DocumentReadingException $exception) {
            return response()->json(['message' => $exception->getMessage()], $exception->status);
        }

        return response()->json($result);
    }
}
