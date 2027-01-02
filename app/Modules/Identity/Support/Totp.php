<?php

namespace App\Modules\Identity\Support;

/**
 * Códigos de un solo uso basados en tiempo (RFC 6238) para las apps de autenticación.
 * 30 segundos y 6 dígitos, lo que entienden todas (Google Authenticator, Authy, 1Password...).
 */
final class Totp
{
    public const PERIOD = 30;

    public const DIGITS = 6;

    /** Margen de reloj aceptado: un código antes y otro después (hasta 90 s). */
    public const WINDOW = 1;

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** Clave aleatoria en base32 (20 bytes = 160 bits, lo habitual). */
    public static function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    /** Código de 6 dígitos para el momento dado. */
    public static function code(string $secret, ?int $timestamp = null): string
    {
        $counter = intdiv($timestamp ?? self::now(), self::PERIOD);
        $key = self::base32Decode($secret);
        $hash = hash_hmac('sha1', pack('J', $counter), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($binary % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /** Comprueba un código con el margen de reloj; ignora espacios y guiones. */
    public static function verify(string $secret, string $code, ?int $timestamp = null): bool
    {
        return self::matchingCounter($secret, $code, $timestamp) !== null;
    }

    /**
     * Número de tramo (cada 30 s) al que pertenece el código, o null si no vale.
     * Sirve para no aceptar dos veces el mismo código.
     */
    public static function matchingCounter(string $secret, string $code, ?int $timestamp = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';

        if (! preg_match('/^\d{'.self::DIGITS.'}$/', $code)) {
            return null;
        }

        $now = $timestamp ?? self::now();

        for ($i = -self::WINDOW; $i <= self::WINDOW; $i++) {
            $seconds = $now + $i * self::PERIOD;

            if (hash_equals(self::code($secret, $seconds), $code)) {
                return intdiv($seconds, self::PERIOD);
            }
        }

        return null;
    }

    private static function now(): int
    {
        return now()->timestamp;
    }

    /** URI de otpauth para el QR que lee la app de autenticación. */
    public static function provisioningUri(string $issuer, string $account, string $secret): string
    {
        return 'otpauth://totp/'.rawurlencode($issuer).':'.rawurlencode($account)
            .'?secret='.$secret.'&issuer='.rawurlencode($issuer)
            .'&algorithm=SHA1&digits='.self::DIGITS.'&period='.self::PERIOD;
    }

    public static function base32Encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret) ?? '');
        $bits = '';
        foreach (str_split($secret) as $char) {
            $pos = strpos(self::ALPHABET, $char);
            if ($pos === false) {
                continue;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $out .= chr(bindec($chunk));
            }
        }

        return $out;
    }
}
