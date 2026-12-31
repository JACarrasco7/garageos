<?php

namespace App\Http\Middleware;

use App\Modules\Maintenance\Services\DocumentReaderInterface;
use App\Services\AiChatService;
use Illuminate\Http\Request;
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
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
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
            'invoiceReader' => filled(config('services.deepseek.api_key')),
            'documentReader' => fn () => app(DocumentReaderInterface::class)->available(),
            'aiInvoiceConsentAt' => fn () => $request->user()?->ai_invoice_consent_at?->toIso8601String(),
            'aiDocumentConsentAt' => fn () => $request->user()?->ai_document_consent_at?->toIso8601String(),
            'unreadAlerts' => fn () => $request->user()?->notifications()->inApp()->whereNull('read_at')->count() ?? 0,
            'menu' => [
                'marketEnabled' => (bool) config('features.market_enabled'),
                'importEnabled' => (bool) config('features.import_enabled'),
                'providersEnabled' => (bool) config('features.providers_enabled'),
            ],
            'hasVehicles' => fn () => $request->user()?->hasVehicles() ?? false,
        ];
    }
}
