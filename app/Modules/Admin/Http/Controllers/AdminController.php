<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Models\StripeConfig;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopClaim;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\Analytics;
use App\Support\BackupStatus;
use App\Support\EmailFailures;
use App\Support\QueueStatus;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    private const USERS_LIMIT = 50;

    public function dashboard(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'users' => User::count(),
                'vehicles' => Vehicle::count(),
                'maintenance' => MaintenanceEntry::count(),
                'topics' => ForumTopic::count(),
                'pending_reports' => ContentReport::whereNull('resolved_at')->count(),
            ],
            'weeklyFunnel' => Analytics::weeklyFunnel(),
            'funnelLabels' => Analytics::LABELS,
            'vehicleChannels' => Analytics::VEHICLE_CHANNELS,
            'users' => User::with('roles:id,name')->latest('id')->limit(self::USERS_LIMIT)
                ->get(['id', 'name', 'email', 'email_verified_at', 'created_at'])
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('name')->values()->all(),
                    'verified' => $user->email_verified_at !== null,
                    'created_at' => $user->created_at?->toDateString(),
                ]),
            'queue' => QueueStatus::summary(),
            'backup' => BackupStatus::latest(),
            'emailErrors' => EmailFailures::recent(10),
            'pendingWorkshops' => Workshop::where('is_verified', false)->oldest()->limit(50)
                ->get(['id', 'name', 'address', 'city', 'phone', 'email']),
            'pendingClaims' => WorkshopClaim::pending()
                ->with(['workshop:id,name,city', 'user:id,name,email'])
                ->oldest()
                ->limit(50)
                ->get()
                ->map(fn (WorkshopClaim $claim) => [
                    'id' => $claim->id,
                    'workshop' => $claim->workshop->only(['id', 'name', 'city']),
                    'claimant' => $claim->user->only(['name', 'email']),
                    'message' => $claim->message,
                    'phone' => $claim->phone,
                    'email' => $claim->email,
                    'date' => $claim->created_at->toDateString(),
                ]),
        ]);
    }

    public function stripeKeys(Request $request): Response
    {
        $this->authorize('manage stripe keys');

        $config = StripeConfig::first();

        // Las claves no vuelven nunca al navegador: solo si están puestas o no.
        return Inertia::render('Admin/StripeKeys', [
            'configured' => [
                'key' => filled($config?->key ?? config('services.stripe.key')),
                'secret' => filled($config?->secret ?? config('services.stripe.secret')),
                'webhook_secret' => filled($config?->webhook_secret ?? config('services.stripe.webhook.secret')),
            ],
        ]);
    }

    public function updateStripeKeys(Request $request)
    {
        $this->authorize('manage stripe keys');

        $validated = $request->validate([
            'stripe_key' => ['nullable', 'string'],
            'stripe_secret' => ['nullable', 'string'],
            'stripe_webhook_secret' => ['nullable', 'string'],
        ]);

        // Lo que se deja en blanco conserva la clave que hubiera.
        StripeConfig::updateKeys(array_filter([
            'key' => $validated['stripe_key'] ?? null,
            'secret' => $validated['stripe_secret'] ?? null,
            'webhook_secret' => $validated['stripe_webhook_secret'] ?? null,
        ]));

        return back()->with('success', 'Claves de Stripe actualizadas correctamente');
    }
}
