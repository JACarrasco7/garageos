<?php

namespace App\Http\Middleware;

use App\Support\IdempotencyStore;
use Closure;
use Illuminate\Http\JsonResponse;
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

    private const IN_PROGRESS_MESSAGE = 'Ya se está guardando. Espera un momento.';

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

        if (! Cache::add(IdempotencyStore::lockKey($userId, $key), true, self::LOCK_SECONDS)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => self::IN_PROGRESS_MESSAGE], 409);
            }

            return redirect($request->headers->get('referer') ?? '/')
                ->with('success', self::IN_PROGRESS_MESSAGE);
        }

        try {
            $response = $next($request);
        } catch (\Throwable $exception) {
            Cache::forget(IdempotencyStore::lockKey($userId, $key));
            throw $exception;
        }

        $failure = $this->redirectFailure($response);

        if ($response->isRedirection() && $failure === null) {
            $this->store->remember($userId, $key, (string) $response->headers->get('Location'));
        }

        Cache::forget(IdempotencyStore::lockKey($userId, $key));

        if ($failure !== null && $request->expectsJson()) {
            $response->getSession()?->forget(['errors', 'error']);

            return $this->jsonFailure($failure);
        }

        return $response;
    }

    /**
     * Una redirección con errores o aviso de error no es un guardado: la cola sin conexión
     * no debe darla por buena. Para peticiones JSON se cambia por un código de error.
     *
     * @return array{errors: array<string, array<int, string>>, error: string|null}|null
     */
    private function redirectFailure(Response $response): ?array
    {
        if (! $response->isRedirection() || ! method_exists($response, 'getSession')) {
            return null;
        }

        $session = $response->getSession();
        $errors = $session?->get('errors');
        $error = $session?->get('error');
        $fields = [];

        if (is_object($errors) && method_exists($errors, 'getBags')) {
            foreach ($errors->getBags() as $bag) {
                foreach ($bag->getMessages() as $field => $messages) {
                    $fields[$field] = array_values(array_filter((array) $messages, 'is_string'));
                }
            }
        }

        $hasErrorFlash = is_string($error) && $error !== '';

        if ($fields === [] && ! $hasErrorFlash) {
            return null;
        }

        return ['errors' => $fields, 'error' => $hasErrorFlash ? $error : null];
    }

    /**
     * @param  array{errors: array<string, array<int, string>>, error: string|null}  $failure
     */
    private function jsonFailure(array $failure): JsonResponse
    {
        $messages = [];

        foreach ($failure['errors'] as $fieldMessages) {
            foreach ($fieldMessages as $message) {
                $messages[] = $message;
            }
        }

        if ($failure['error'] !== null) {
            array_unshift($messages, $failure['error']);
        }

        $hasValidationErrors = $failure['errors'] !== [];

        return response()->json(array_filter([
            'message' => $messages[0] ?? null,
            'errors' => $hasValidationErrors ? $failure['errors'] : null,
        ], fn ($value) => $value !== null), $hasValidationErrors ? 422 : 400);
    }
}
