<?php

namespace App\Support;

class DeepSeekKey
{
    /**
     * La clave sale de la variable de entorno o, si falta, del fichero JSON {"deepseek": "..."}.
     */
    public static function resolve(mixed $apiKey, mixed $keyFile): ?string
    {
        if (is_string($apiKey) && trim($apiKey) !== '') {
            return trim($apiKey);
        }

        if (! is_string($keyFile) || $keyFile === '' || ! is_file($keyFile) || ! is_readable($keyFile)) {
            return null;
        }

        $contents = file_get_contents($keyFile);
        $data = $contents === false ? null : json_decode($contents, true);
        $key = is_array($data) ? ($data['deepseek'] ?? null) : null;

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }
}
