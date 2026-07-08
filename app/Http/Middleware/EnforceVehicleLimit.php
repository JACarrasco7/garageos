<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceVehicleLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $limit = $user->getVehicleLimit();

        if ($limit !== null) {
            $vehicleCount = $user->garages()->withCount('vehicles')->get()->sum('vehicles_count');

            if ($vehicleCount >= $limit) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Has alcanzado el límite de vehículos de tu plan. Actualiza tu suscripción para añadir más.',
                    ], 403);
                }

                return redirect()->route('subscription.index')
                    ->with('error', "Has alcanzado el límite de {$limit} vehículos de tu plan. Actualiza tu suscripción para añadir más.");
            }
        }

        return $next($request);
    }
}
