<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Http\Requests\SaveVehicleShareLinkRequest;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleShareLink;
use App\Modules\Vehicle\Support\SharePermissions;
use App\Support\Analytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VehicleShareLinkController extends Controller
{
    public function store(SaveVehicleShareLinkRequest $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        if ($vehicle->shareLinks()->active()->count() >= VehicleShareLink::MAX_ACTIVE) {
            throw ValidationException::withMessages([
                'name' => 'Puedes tener hasta '.VehicleShareLink::MAX_ACTIVE.' enlaces públicos activos.',
            ]);
        }

        $validated = $request->validated();
        $permissions = SharePermissions::forLink($validated);

        $vehicle->shareLinks()->create([
            'name' => $validated['name'],
            'token' => Str::random(64),
            'expires_at' => $validated['expires_at'] ?? null,
            ...SharePermissions::toColumns($permissions, false),
        ]);
        Analytics::record(Analytics::SHARE_LINK_CREATED);

        return back()->with('success', 'Enlace público creado.');
    }

    public function destroy(Vehicle $vehicle, VehicleShareLink $link): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        abort_unless($link->vehicle_id === $vehicle->id, 404);

        $link->update(['revoked_at' => now()]);

        return back()->with('success', 'Enlace revocado. Ya no funciona.');
    }
}
