<?php

namespace App\Http\Controllers;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();

        $vehicles = Vehicle::whereHas('garage', fn ($q) => $q->where('user_id', $user->id))
            ->with('specs')
            ->limit(5)
            ->get();

        // Solo lo que toca ahora: dentro del margen de aviso o ya vencido.
        $due = $user->alertRules()->with('vehicle')->active()->configured()->get()
            ->filter(fn (AlertRule $rule) => $rule->stage() !== null)
            ->sortBy(fn (AlertRule $rule) => $rule->stage() === AlertRule::STAGE_OVERDUE ? 0 : 1);

        $alerts = $due->take(5)->map(fn (AlertRule $rule) => [
            'id' => $rule->id,
            'type' => $rule->type,
            'title' => $rule->title(),
            'body' => $rule->message(),
            'overdue' => $rule->stage() === AlertRule::STAGE_OVERDUE,
            'read_at' => null,
        ])->values();

        $notifications = Notification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $stats = [
            'total_vehicles' => Vehicle::whereHas('garage', fn ($q) => $q->where('user_id', $user->id))->count(),
            'total_documents' => Document::whereHas('vehicle.garage', fn ($q) => $q->where('user_id', $user->id))->count(),
            'pending_alerts' => $due->count(),
        ];

        return Inertia::render('Dashboard', [
            'vehicles' => $vehicles,
            'alerts' => $alerts,
            'notifications' => $notifications,
            'stats' => $stats,
            'limits' => [
                'max_vehicles' => $user->getVehicleLimit(),
                'current_vehicles' => $user->garages()->withCount('vehicles')->get()->sum('vehicles_count'),
                'subscribed' => $user->subscribed('default'),
                'plan' => $user->subscription('default')?->stripe_price ?? 'free',
            ],
        ]);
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
        $user = auth()->user();

        $vehicles = Vehicle::whereHas('garage', fn ($q) => $q->where('user_id', $user->id))
            ->with('specs')
            ->get();

        $recentEntries = MaintenanceEntry::whereHas('vehicle.garage', fn ($q) => $q->where('user_id', $user->id))
            ->with('vehicle')
            ->latest()
            ->limit(5)
            ->get();

        $documentsCount = Document::whereHas('vehicle.garage', fn ($q) => $q->where('user_id', $user->id))->count();
        $alertsCount = $user->alertRules()->with('vehicle')->active()->configured()->get()
            ->filter(fn (AlertRule $rule) => $rule->stage() !== null)
            ->count();

        return Inertia::render('Mobile/Dashboard/Index', [
            'vehicles' => $vehicles,
            'recentEntries' => $recentEntries,
            'documentsCount' => $documentsCount,
            'alertsCount' => $alertsCount,
        ]);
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
