<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Actions\SyncCurrentKmAction;
use App\Modules\Vehicle\Actions\UpdateKmAction;
use App\Modules\Vehicle\Http\Requests\StoreKmRequest;
use App\Modules\Vehicle\Models\KmHistory;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class KmController extends Controller
{
    public function store(StoreKmRequest $request, Vehicle $vehicle, UpdateKmAction $action): RedirectResponse
    {
        $action->execute($vehicle, $request->validated(), $request->user());

        return back()->with('success', 'Kilómetros guardados.');
    }

    public function destroy(KmHistory $reading, SyncCurrentKmAction $sync): RedirectResponse
    {
        $vehicle = $reading->vehicle;
        Gate::authorize('update', $vehicle->garage);

        $reading->delete();
        $sync->execute($vehicle, $reading->km);

        return back()->with('success', 'Lectura borrada.');
    }
}
