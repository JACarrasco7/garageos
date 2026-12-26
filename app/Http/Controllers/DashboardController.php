<?php

namespace App\Http\Controllers;

use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\HomeSummary;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard', HomeSummary::for(auth()->user()));
    }

    public function stats(): Response
    {
        $user = auth()->user();

        $stats = [
            'total_vehicles' => Vehicle::whereHas('garage', fn ($q) => $q->where('user_id', $user->id))->count(),
            'total_documents' => Document::whereHas('vehicle.garage', fn ($q) => $q->where('user_id', $user->id))->count(),
            'total_maintenance' => MaintenanceEntry::whereHas('vehicle.garage', fn ($q) => $q->where('user_id', $user->id))->count(),
            'total_spent' => (float) MaintenanceEntry::whereHas('vehicle.garage', fn ($q) => $q->where('user_id', $user->id))->sum('cost'),
            'avg_cost_per_km' => $this->calculateAvgCostPerKm($user),
            'monthly_spending' => $this->getMonthlySpending($user),
        ];

        return Inertia::render('Dashboard/Stats', [
            'stats' => $stats,
        ]);
    }

    private function getMonthlySpending($user): array
    {
        // Se agrupa en PHP para no depender de funciones de fecha de cada base de datos.
        return MaintenanceEntry::whereHas('vehicle.garage', fn ($q) => $q->where('user_id', $user->id))
            ->whereNotNull('cost')
            ->where('service_date', '>=', now()->startOfMonth()->subMonths(11))
            ->orderBy('service_date')
            ->get(['service_date', 'cost'])
            ->groupBy(fn (MaintenanceEntry $entry) => $entry->service_date->format('Y-m'))
            ->map(fn ($entries, string $month) => ['month' => $month, 'amount' => round((float) $entries->sum('cost'), 2)])
            ->values()
            ->toArray();
    }

    private function calculateAvgCostPerKm($user): float
    {
        $totalCost = MaintenanceEntry::whereHas('vehicle.garage', fn ($q) => $q->where('user_id', $user->id))->sum('cost');
        $totalKm = Vehicle::whereHas('garage', fn ($q) => $q->where('user_id', $user->id))->sum('current_km');

        return $totalKm > 0 ? round($totalCost / $totalKm, 4) : 0;
    }

    public function mobileIndex(): Response
    {
        return Inertia::render('Mobile/Dashboard/Index', HomeSummary::for(auth()->user()));
    }

    public function mobileProfile(): Response
    {
        $user = auth()->user();

        $garages = Garage::where('user_id', $user->id)->get(['id', 'name']);

        return Inertia::render('Mobile/Profile/Index', [
            'user' => $user,
            'garages' => $garages,
        ]);
    }
}
