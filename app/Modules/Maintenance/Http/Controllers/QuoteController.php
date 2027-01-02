<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Maintenance\Actions\AcceptWorkshopQuoteAction;
use App\Modules\Maintenance\Actions\CancelWorkshopQuoteAction;
use App\Modules\Maintenance\Actions\CreateWorkshopQuoteAction;
use App\Modules\Maintenance\Actions\DeclineWorkshopQuoteAction;
use App\Modules\Maintenance\Actions\RejectWorkshopQuoteAction;
use App\Modules\Maintenance\Actions\RespondWorkshopQuoteAction;
use App\Modules\Maintenance\Http\Requests\ClientQuoteActionRequest;
use App\Modules\Maintenance\Http\Requests\DeclineWorkshopQuoteRequest;
use App\Modules\Maintenance\Http\Requests\RespondWorkshopQuoteRequest;
use App\Modules\Maintenance\Http\Requests\StoreWorkshopQuoteRequest;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Maintenance\Support\WorkshopQuotePresenter;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuoteController extends Controller
{
    public function index(Request $request): Response
    {
        $quotes = WorkshopQuote::where('user_id', $request->user()->id)
            ->with(['workshop:id,name,city,is_verified', 'vehicle:id,garage_id', 'vehicle.garage:id,user_id'])
            ->latest()
            ->paginate(20)
            ->through(fn (WorkshopQuote $quote) => WorkshopQuotePresenter::clientView($quote));

        return Inertia::render('Quote/Index', ['quotes' => $quotes]);
    }

    public function create(Request $request): Response
    {
        $userId = $request->user()->id;

        $vehicles = Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $userId))
            ->with('specs:id,vehicle_id,engine_cc,power_hp')
            ->orderBy('brand')
            ->orderBy('model')
            ->get(['id', 'brand', 'model', 'year', 'plate', 'fuel_type', 'current_km'])
            ->map(fn (Vehicle $vehicle) => [
                'id' => $vehicle->id,
                'brand' => $vehicle->brand,
                'model' => $vehicle->model,
                'year' => $vehicle->year,
                'plate' => $vehicle->plate,
                'fuel_type' => $vehicle->fuel_type?->value,
                'km' => $vehicle->current_km,
                'engine_cc' => $vehicle->specs?->engine_cc,
                'power_hp' => $vehicle->specs?->power_hp,
            ])
            ->values();

        $workshops = Workshop::receivingQuotes()
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'city'])
            ->map(fn (Workshop $workshop) => $workshop->only(['id', 'name', 'city']))
            ->values();

        $preselectedVehicle = $vehicles->firstWhere('id', $request->integer('vehicle'));
        $preselectedWorkshop = $workshops->firstWhere('id', $request->integer('workshop'));

        return Inertia::render('Quote/Create', [
            'vehicles' => $vehicles,
            'workshops' => $workshops,
            'defaults' => [
                'vehicle_id' => $preselectedVehicle['id'] ?? null,
                'workshop_id' => $preselectedWorkshop['id'] ?? null,
            ],
        ]);
    }

    public function store(StoreWorkshopQuoteRequest $request, CreateWorkshopQuoteAction $action): RedirectResponse
    {
        if ($request->user()->isSuspended()) {
            return back()->with('error', User::SUSPENDED_ACTION_ERROR);
        }

        $data = $request->validated();

        $action->execute(
            $request->user(),
            Workshop::findOrFail($data['workshop_id']),
            Vehicle::findOrFail($data['vehicle_id']),
            $data,
        );

        return redirect()->route('quotes.index')->with('success', 'Presupuesto pedido. Te avisamos cuando el taller responda.');
    }

    public function respond(RespondWorkshopQuoteRequest $request, WorkshopQuote $quote, RespondWorkshopQuoteAction $action): RedirectResponse
    {
        $action->execute($quote, $request->validated());

        return back()->with('success', 'Presupuesto enviado.');
    }

    public function decline(DeclineWorkshopQuoteRequest $request, WorkshopQuote $quote, DeclineWorkshopQuoteAction $action): RedirectResponse
    {
        $action->execute($quote, $request->validated());

        return back()->with('success', 'Le has dicho al cliente que no puedes hacer ese trabajo.');
    }

    public function cancel(ClientQuoteActionRequest $request, WorkshopQuote $quote, CancelWorkshopQuoteAction $action): RedirectResponse
    {
        $action->execute($quote, $request->user());

        return back()->with('success', 'Presupuesto anulado.');
    }

    public function accept(ClientQuoteActionRequest $request, WorkshopQuote $quote, AcceptWorkshopQuoteAction $action): RedirectResponse
    {
        $action->execute($quote, $request->user());

        return back()->with('success', 'Presupuesto aceptado. Ya puedes apuntarlo en el historial de tu coche.');
    }

    public function reject(ClientQuoteActionRequest $request, WorkshopQuote $quote, RejectWorkshopQuoteAction $action): RedirectResponse
    {
        $action->execute($quote, $request->user());

        return back()->with('success', 'Presupuesto rechazado.');
    }
}
