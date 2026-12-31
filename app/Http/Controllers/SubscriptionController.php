<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $features = config('subscription.features');

        // Solo lo que de verdad cambia entre planes: el resto de la app es igual para todos.
        $plans = collect(config('subscription.plans'))->map(fn (array $plan, string $key) => [
            'id' => $key,
            'name' => $plan['name'],
            'price' => $plan['price'],
            'vehicle_limit' => $user::vehicleLimitsEnabled() ? ($features['vehicles.create']['limits'][$key] ?? null) : null,
            'can_sell' => in_array($key, $features['marketplace.create']['plans'], true),
            'available' => $plan['stripe_price_id'] && ! str_contains($plan['stripe_price_id'], 'placeholder'),
        ])->values();

        return Inertia::render('Subscription/Index', [
            'plans' => $plans,
            'current' => $user->getPlanKey(),
            'subscribed' => $user->subscribed('default'),
            'onGracePeriod' => (bool) $user->subscription('default')?->onGracePeriod(),
        ]);
    }

    public function checkout(Request $request, string $plan)
    {
        $planConfig = config("subscription.plans.{$plan}");

        if (! $planConfig) {
            abort(404, 'Plan no encontrado');
        }

        $user = $request->user();

        // Si es el plan gratuito, activar directamente
        if ($plan === 'free') {
            // Asegurar que el usuario tenga el rol 'user'
            if (! $user->hasRole('user')) {
                $user->assignRole('user');
            }

            return redirect()->route('subscription.index')
                ->with('success', 'Plan gratuito activado correctamente.');
        }

        // Si ya tiene suscripción activa, no crear otra
        if ($user->subscribed('default')) {
            return redirect()->route('subscription.index')
                ->with('info', 'Ya tienes una suscripción activa.');
        }

        $stripePriceId = $planConfig['stripe_price_id'] ?? null;

        if (! $stripePriceId || str_contains($stripePriceId, 'placeholder')) {
            return redirect()->route('subscription.index')
                ->with('error', 'Las suscripciones no están configuradas aún. Contacta al administrador.');
        }

        return $user->newSubscription('default', $stripePriceId)
            ->checkout([
                'success_url' => route('subscription.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('subscription.index'),
            ]);
    }

    public function success(Request $request)
    {
        $user = $request->user();

        // Asignar rol según el plan suscrito
        $planKey = $user->getPlanKey();
        if ($planKey === 'importer') {
            $user->assignRole('importer');
        }

        return Inertia::render('Subscription/Success');
    }

    public function cancel(Request $request)
    {
        $subscription = $request->user()->subscription('default');

        if ($subscription && $subscription->active()) {
            $subscription->cancel();
        }

        return redirect()->route('subscription.index')
            ->with('success', 'Suscripción cancelada. Seguirá activa hasta el fin del período.');
    }

    public function resume(Request $request)
    {
        $subscription = $request->user()->subscription('default');

        if ($subscription && $subscription->onGracePeriod()) {
            $subscription->resume();
        }

        return redirect()->route('subscription.index')
            ->with('success', 'Suscripción reactivada.');
    }
}
