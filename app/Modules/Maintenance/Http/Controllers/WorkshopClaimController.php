<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\ResolveWorkshopClaimAction;
use App\Modules\Maintenance\Actions\SubmitWorkshopClaimAction;
use App\Modules\Maintenance\Http\Requests\StoreWorkshopClaimRequest;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopClaim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkshopClaimController extends Controller
{
    public function store(StoreWorkshopClaimRequest $request, Workshop $workshop, SubmitWorkshopClaimAction $action): RedirectResponse
    {
        $action->execute($workshop, $request->user(), $request->validated());

        return back()->with('success', 'Reclamación enviada. Te avisaremos cuando la revisemos.');
    }

    public function approve(Request $request, WorkshopClaim $claim, ResolveWorkshopClaimAction $action): RedirectResponse
    {
        $action->approve($claim, $request->user());

        return back()->with('success', 'Reclamación aprobada.');
    }

    public function reject(Request $request, WorkshopClaim $claim, ResolveWorkshopClaimAction $action): RedirectResponse
    {
        $action->reject($claim, $request->user());

        return back()->with('success', 'Reclamación rechazada.');
    }
}
