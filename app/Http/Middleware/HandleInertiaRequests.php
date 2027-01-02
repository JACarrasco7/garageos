<?php

namespace App\Http\Middleware;

use App\Modules\Maintenance\Services\DocumentReaderInterface;
use App\Modules\Messaging\Services\MessagingService;
use App\Services\AiChatService;
use App\Support\ZiggyRoutes;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     *
     * Incluye el grupo de rutas de Ziggy: al entrar, salir o cambiar de rol
     * Inertia responde 409 y el navegador recarga la página con las rutas nuevas.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request).'|'.ZiggyRoutes::current($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // Solo lo que usan las pantallas: nada de identificadores de pago ni del móvil.
            'auth' => [
                'user' => $request->user()?->only(['id', 'name', 'email', 'email_verified_at']),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'assistant' => fn () => app(AiChatService::class)->available(),
            'documentReader' => fn () => app(DocumentReaderInterface::class)->available(),
            'aiDocumentConsentAt' => fn () => $request->user()?->ai_document_consent_at?->toIso8601String(),
            'unreadAlerts' => fn () => $request->user()?->notifications()->inApp()->whereNull('read_at')->count() ?? 0,
            'unreadMessages' => fn () => $request->user() !== null
                ? app(MessagingService::class)->unreadConversationsCount($request->user()->id)
                : 0,
            'suspension' => fn () => $request->user()?->suspensionData(),
            'menu' => [
                'marketEnabled' => (bool) config('features.market_enabled'),
                'importEnabled' => (bool) config('features.import_enabled'),
                'providersEnabled' => (bool) config('features.providers_enabled'),
            ],
            'hasVehicles' => fn () => $request->user()?->hasVehicles() ?? false,
            'primaryVehicleId' => fn () => $request->user()?->primaryVehicleId(),
            'offlineVehicles' => Inertia::defer(fn () => $request->user()?->offlineVehicles() ?? []),
        ];
    }
}
