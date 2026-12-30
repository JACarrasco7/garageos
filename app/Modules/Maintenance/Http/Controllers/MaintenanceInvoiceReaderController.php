<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\ReadInvoiceAction;
use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use App\Modules\Maintenance\Http\Requests\ReadInvoiceRequest;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\JsonResponse;

class MaintenanceInvoiceReaderController extends Controller
{
    public function __invoke(ReadInvoiceRequest $request, Vehicle $vehicle, ReadInvoiceAction $action): JsonResponse
    {
        try {
            $data = $action->execute($request->file('invoice'));
        } catch (DocumentReadingException $exception) {
            return response()->json(['message' => $exception->getMessage()], $exception->status);
        }

        return response()->json($data);
    }
}
