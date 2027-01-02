<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\SaveIssueAction;
use App\Modules\Maintenance\Http\Requests\SaveIssueRequest;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class VehicleIssueController extends Controller
{
    public function store(SaveIssueRequest $request, Vehicle $vehicle, SaveIssueAction $action): RedirectResponse
    {
        $action->execute($vehicle, $request->validated(), $request->file('photo'), $request->user());

        return back()->with('success', 'Avería apuntada.');
    }

    public function close(VehicleIssue $issue): RedirectResponse
    {
        $this->authorize('update', $issue);

        $issue->close();

        return back()->with('success', 'Avería cerrada.');
    }

    public function reopen(VehicleIssue $issue): RedirectResponse
    {
        $this->authorize('update', $issue);

        $issue->reopen();

        return back()->with('success', 'Avería reabierta.');
    }

    public function destroy(VehicleIssue $issue): RedirectResponse
    {
        $this->authorize('delete', $issue);

        $vehicle = $issue->vehicle;
        $issue->delete();

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Avería borrada.');
    }

    public function photo(VehicleIssue $issue): Response
    {
        $this->authorize('view', $issue);

        return $issue->photoResponse();
    }
}
