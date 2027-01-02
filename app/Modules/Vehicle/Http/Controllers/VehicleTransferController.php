<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Vehicle\Actions\AcceptVehicleTransferAction;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleTransfer;
use App\Modules\Vehicle\Support\HistorySummary;
use App\Modules\Vehicle\Support\KmTimeline;
use App\Support\Analytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class VehicleTransferController extends Controller
{
    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $validated = $request->validate([
            'include_invoices' => ['required', 'boolean'],
            'show_open_issues' => ['sometimes', 'boolean'],
        ]);

        $vehicle->transfers()->pending()->delete();
        $vehicle->transfers()->create([
            ...$validated,
            'show_open_issues' => $validated['show_open_issues'] ?? false,
            'from_user_id' => $request->user()->id,
            'token' => Str::random(64),
            'expires_at' => now()->addDays(VehicleTransfer::DAYS_VALID),
        ]);

        return back()->with('success', 'Enlace de traspaso creado. El coche sigue siendo tuyo hasta que lo acepten.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $vehicle->transfers()->pending()->delete();

        return back()->with('success', 'Traspaso cancelado.');
    }

    public function show(Request $request, string $token): Response
    {
        $transfer = VehicleTransfer::pending()->where('token', $token)->with(['vehicle', 'from'])->firstOrFail();
        $vehicle = $transfer->vehicle;

        return Inertia::render('Vehicle/Transfer', [
            'token' => $token,
            'vehicle' => $vehicle->only(['plate', 'brand', 'model', 'year', 'current_km']),
            'from' => $transfer->from->shortName(),
            'isOwner' => $transfer->from_user_id === $request->user()->id,
            'includeInvoices' => $transfer->include_invoices,
            'showOpenIssues' => $transfer->show_open_issues,
            'openIssues' => $transfer->show_open_issues
                ? $vehicle->issues()->open()->orderByDesc('reported_date')->orderByDesc('id')->get()
                    ->map(fn (VehicleIssue $issue) => [
                        'title' => $issue->title,
                        'reported_date' => $issue->reported_date->toDateString(),
                        'km' => $issue->km,
                    ])->values()->all()
                : [],
            'expiresAt' => $transfer->expires_at->toDateString(),
            'summary' => HistorySummary::from(
                $vehicle->maintenanceEntries()->with('document')->get(),
                KmTimeline::for($vehicle),
            ),
        ]);
    }

    public function accept(Request $request, string $token, AcceptVehicleTransferAction $action): RedirectResponse
    {
        $transfer = VehicleTransfer::pending()->where('token', $token)->firstOrFail();
        $hadVehicles = Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $request->user()->id))->exists();

        $action->execute($transfer, $request->user());

        if (! $hadVehicles) {
            Analytics::record(Analytics::FIRST_VEHICLE, 'traspaso');
        }

        return redirect()->route('vehicles.show', $transfer->vehicle_id)->with('success', 'El coche ya está en tu garaje.');
    }
}
