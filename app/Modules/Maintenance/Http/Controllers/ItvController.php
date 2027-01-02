<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\RecordItvInspectionAction;
use App\Modules\Maintenance\Http\Requests\SaveItvInspectionRequest;
use App\Modules\Maintenance\Http\Requests\UpdateItvSettingsRequest;
use App\Modules\Maintenance\Support\ItvInspection;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;

class ItvController extends Controller
{
    public function store(SaveItvInspectionRequest $request, Vehicle $vehicle, RecordItvInspectionAction $action): RedirectResponse
    {
        $data = $request->validated();

        $action->execute($vehicle, [
            'service_date' => $data['service_date'],
            'km' => $data['km'] ?? null,
            'station' => $data['station'] ?? null,
            'result' => $data['result'],
            'defects' => ItvInspection::defectsFromLines($data['defectos_leves'] ?? [], $data['defectos_graves'] ?? []),
            'next_date' => $data['next_date'] ?? null,
        ], null, $request->file('document'), $request->user());

        return back()->with('success', 'ITV apuntada.');
    }

    public function updateSettings(UpdateItvSettingsRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update(['itv_is_turismo' => $request->boolean('itv_is_turismo')]);

        return back()->with('success', 'Preferencia de ITV guardada.');
    }
}
