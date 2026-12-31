<?php

namespace App\Modules\Expenses\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Expenses\Actions\DeleteExpenseAction;
use App\Modules\Expenses\Actions\SaveExpenseAction;
use App\Modules\Expenses\Http\Requests\SaveExpenseRequest;
use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Expenses\Support\ExpenseSummary;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request, Vehicle $vehicle): Response
    {
        Gate::authorize('view', $vehicle->garage);

        $year = $request->integer('year') ?: now()->year;

        return Inertia::render('Expenses/Index', [
            'vehicle' => $vehicle->only(['id', 'plate', 'brand', 'model', 'current_km', 'fuel_type']),
            'summary' => ExpenseSummary::for($vehicle, $year),
            'categories' => VehicleExpense::CATEGORIES,
            'expenses' => $vehicle->expenses()
                ->whereBetween('spent_at', ["{$year}-01-01 00:00:00", "{$year}-12-31 23:59:59"])
                ->orderByDesc('spent_at')->orderByDesc('id')
                ->paginate(50)
                ->withQueryString()
                ->through(fn (VehicleExpense $expense) => [
                    ...$expense->only(['id', 'category', 'amount', 'km', 'litres', 'notes']),
                    'spent_at' => $expense->spent_at->toDateString(),
                ]),
        ]);
    }

    public function store(SaveExpenseRequest $request, Vehicle $vehicle, SaveExpenseAction $action): RedirectResponse
    {
        $action->execute($vehicle, $request->validated());

        return back()->with('success', 'Gasto guardado.');
    }

    public function update(SaveExpenseRequest $request, VehicleExpense $expense, SaveExpenseAction $action): RedirectResponse
    {
        $action->execute($expense->vehicle, $request->validated(), $expense);

        return back()->with('success', 'Cambios guardados.');
    }

    public function destroy(VehicleExpense $expense, DeleteExpenseAction $action): RedirectResponse
    {
        Gate::authorize('update', $expense->vehicle->garage);

        $action->execute($expense);

        return back()->with('success', 'Gasto borrado.');
    }
}
