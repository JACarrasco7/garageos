<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\Garage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GarageController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Garage/Index', [
            'garages' => $request->user()->garages()->withCount('vehicles')->oldest('id')->get(['id', 'name']),
        ]);
    }

    public function show(Garage $garage): Response
    {
        $this->authorize('view', $garage);

        return Inertia::render('Garage/Show', [
            'garage' => $garage->only(['id', 'name']),
            'vehicles' => $garage->vehicles()->orderBy('brand')->get(['id', 'plate', 'brand', 'model', 'year', 'current_km', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->garages()->create($this->validated($request));

        return back()->with('success', 'Garaje creado.');
    }

    public function update(Request $request, Garage $garage): RedirectResponse
    {
        $this->authorize('update', $garage);

        $garage->update($this->validated($request));

        return back()->with('success', 'Nombre guardado.');
    }

    public function destroy(Garage $garage): RedirectResponse
    {
        $this->authorize('delete', $garage);

        if ($garage->vehicles()->exists()) {
            return back()->with('error', 'Antes mueve los coches a otro garaje: solo se borran los vacíos.');
        }

        $garage->delete();

        return redirect()->route('garages.index')->with('success', 'Garaje borrado.');
    }

    private function validated(Request $request): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:80']]);
    }
}
