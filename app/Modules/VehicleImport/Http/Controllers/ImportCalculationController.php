<?php

namespace App\Modules\VehicleImport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\VehicleImport\Http\Requests\ImportCalculationRequest;
use App\Modules\VehicleImport\Models\ImportCalculation;
use App\Modules\VehicleImport\Services\RegistrationTaxCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ImportCalculationController extends Controller
{
    public function __construct(private readonly RegistrationTaxCalculator $calculator) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Import/Calculator', [
            'regions' => RegistrationTaxCalculator::regions(),
            'costLabels' => ImportCalculationRequest::COSTS,
            'calculations' => ImportCalculation::where('user_id', $request->user()->id)
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn (ImportCalculation $calculation) => [
                    'id' => $calculation->id,
                    'label' => $calculation->label ?: 'Sin nombre',
                    'purchase_price' => (float) $calculation->purchase_price,
                    'total' => (float) $calculation->total_landed,
                    'date' => $calculation->created_at->toDateString(),
                ]),
        ]);
    }

    public function preview(ImportCalculationRequest $request): JsonResponse
    {
        return response()->json($this->result($request->validated()));
    }

    public function store(ImportCalculationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $result = $this->result($data);

        ImportCalculation::create([
            'user_id' => $request->user()->id,
            'label' => $data['label'] ?? null,
            'purchase_price' => $data['purchase_price'],
            'co2_emissions' => $data['co2'] ?? null,
            'province' => $data['region'],
            'catalog_price_estimated' => $data['table_price'] ?? null,
            'fiscal_value' => $result['tax']['base'] ?? null,
            'depreciation_factor' => isset($result['tax']) ? $result['tax']['percent'] / 100 : null,
            'iedmt_amount' => $result['tax']['amount'] ?? 0,
            'iedmt_rate' => ($result['tax']['rate'] ?? 0) / 100,
            'fixed_costs_total' => $result['costs'],
            'total_taxes' => $result['tax']['amount'] ?? 0,
            'total_landed' => $result['total'],
            'breakdown' => ['input' => $data, ...$result],
        ]);

        return back()->with('success', 'Cálculo guardado.');
    }

    public function destroy(Request $request, ImportCalculation $calculation): RedirectResponse
    {
        abort_unless($calculation->user_id === $request->user()->id, 403);
        $calculation->delete();

        return back()->with('success', 'Cálculo borrado.');
    }

    /**
     * Sin el precio de las tablas no hay impuesto que calcular: se dice, no se estima.
     */
    private function result(array $data): array
    {
        $tax = isset($data['table_price'], $data['first_registration'], $data['co2'])
            ? $this->calculator->calculate(
                (float) $data['table_price'],
                Carbon::parse($data['first_registration']),
                (int) $data['co2'],
                $data['region'],
                isset($data['own_rate']) ? (float) $data['own_rate'] : null,
            )
            : null;

        $costs = round(array_sum(array_map('floatval', $data['costs'] ?? [])), 2);

        return [
            'tax' => $tax,
            'costs' => $costs,
            'total' => round($data['purchase_price'] + ($tax['amount'] ?? 0) + $costs, 2),
        ];
    }
}
