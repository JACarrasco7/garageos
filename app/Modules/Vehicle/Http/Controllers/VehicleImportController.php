<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Actions\ImportVehiclesFromCsvAction;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\Analytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleImportController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Vehicle/Import');
    }

    public function store(Request $request, ImportVehiclesFromCsvAction $action): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $hadVehicles = Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $request->user()->id))->exists();
        $result = $action->execute($request->user(), $request->file('file')->getPathname());

        if (! $hadVehicles && $result['imported'] > 0) {
            Analytics::record(Analytics::FIRST_VEHICLE, 'importacion');
        }

        return redirect()->route('vehicles.index')->with(
            $result['imported'] > 0 ? 'success' : 'error',
            "Coches importados: {$result['imported']}. Filas no válidas o repetidas: {$result['skipped']}.",
        );
    }

    public function export(): StreamedResponse
    {
        $vehicles = Vehicle::whereHas('garage', fn ($q) => $q->where('user_id', auth()->id()))
            ->get(['plate', 'brand', 'model', 'year', 'fuel_type', 'current_km']);

        $headers = ['plate', 'brand', 'model', 'year', 'fuel_type', 'current_km'];

        return response()->stream(function () use ($vehicles, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($vehicles as $vehicle) {
                fputcsv($handle, $vehicle->toArray());
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="vehiculos.csv"',
        ]);
    }
}
