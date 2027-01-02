<?php

namespace App\Http\Middleware;

use App\Support\IdempotencyStore;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si el navegador reenvía el mismo formulario (doble clic, recarga, cola sin conexión), devuelve
 * la primera respuesta sin volver a guardar nada. El recuerdo sobrevive a la caché.
 */
class PreventDuplicateSubmission
{
    private const LOCK_SECONDS = 30;

    public function __construct(private readonly IdempotencyStore $store) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->input('_idempotency_key');
        $userId = $request->user()?->id;

        if (! $request->isMethod('post') || ! is_string($key) || $key === '' || $userId === null) {
            return $next($request);
        }

        $previousUrl = $this->store->remembered($userId, $key);

        if ($previousUrl !== null) {
            return redirect($previousUrl)->with('success', 'Ya estaba guardado. No se ha repetido.');
        }

        if (Cache::add(IdempotencyStore::lockKey($userId, $key), true, self::LOCK_SECONDS)) {
            try {
                $response = $next($request);
            } catch (\Throwable $exception) {
                Cache::forget(IdempotencyStore::lockKey($userId, $key));
                throw $exception;
            }

            $hasErrors = method_exists($response, 'getSession') && $response->getSession()?->has('errors');

            if ($response->isRedirection() && ! $hasErrors) {
                $this->store->remember($userId, $key, (string) $response->headers->get('Location'));
            }

            Cache::forget(IdempotencyStore::lockKey($userId, $key));

            return $response;
        }

        return redirect($request->headers->get('referer') ?? '/')
            ->with('success', 'Ya se está guardando. Espera un momento.');
    }
}
