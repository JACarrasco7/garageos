<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si el navegador reenvía el mismo formulario (doble clic, recarga), devuelve la primera respuesta
 * sin volver a guardar nada. Solo actúa cuando el formulario trae su clave única.
 */
class PreventDuplicateSubmission
{
    private const TTL_SECONDS = 3600;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->input('_idempotency_key');
        $userId = $request->user()?->id;

        if ($request->isMethod('post') && is_string($key) && $key !== '' && $userId !== null) {
            $cacheKey = "idempotency:{$userId}:".hash('sha256', $key);
            $previousUrl = Cache::get($cacheKey);

            if (is_string($previousUrl)) {
                return redirect($previousUrl)->with('success', 'Ya estaba guardado. No se ha repetido.');
            }

            if (Cache::add($cacheKey.':lock', true, 30)) {
                try {
                    $response = $next($request);
                } catch (\Throwable $exception) {
                    Cache::forget($cacheKey.':lock');
                    throw $exception;
                }

                $hasErrors = method_exists($response, 'getSession') && $response->getSession()?->has('errors');

                if ($response->isRedirection() && ! $hasErrors) {
                    Cache::put($cacheKey, (string) $response->headers->get('Location'), self::TTL_SECONDS);
                }

                Cache::forget($cacheKey.':lock');

                return $response;
            }

            return redirect($request->headers->get('referer') ?? '/')
                ->with('success', 'Ya se está guardando. Espera un momento.');
        }

        return $next($request);
    }
}
