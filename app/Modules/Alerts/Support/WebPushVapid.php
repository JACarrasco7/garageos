<?php

namespace App\Modules\Alerts\Support;

/**
 * Claves VAPID y firma del JWT que identifica al servidor ante el servicio de push.
 * Implementación propia para no añadir librerías sin mantener: usa OpenSSL, que ya va
 * con PHP, y ECDSA P-256, que es lo que exige el estándar Web Push.
 */
final class WebPushVapid
{
    private const CURVE = 'prime256v1';

    /**
     * Genera un par de claves: pública en base64url (64 bytes x||y) y privada (32 bytes d).
     *
     * @return array{public_key: string, private_key: string}
     */
    public static function generateKeys(): array
    {
        // Con la forma ['ec' => [...]] OpenSSL no necesita leer openssl.cnf (en Windows fallaría).
        $key = openssl_pkey_new(['ec' => ['curve_name' => self::CURVE]]);
        $details = $key === false ? false : openssl_pkey_get_details($key);

        if ($details === false) {
            throw new \RuntimeException('No se han podido generar las claves VAPID.');
        }

        return [
            'public_key' => self::base64url($details['ec']['x'].$details['ec']['y']),
            'private_key' => self::base64url($details['ec']['d']),
        ];
    }

    /**
     * Pasa la clave privada VAPID (base64url de 32 bytes o PEM) a PEM para OpenSSL.
     */
    public static function privateKeyToPem(string $privateKey): ?string
    {
        if (str_contains($privateKey, 'BEGIN')) {
            return $privateKey;
        }

        $d = self::base64urlDecode($privateKey);

        if ($d === null || strlen($d) !== 32) {
            return null;
        }

        // SEC1 ECPrivateKey: versión, d y curva P-256. OpenSSL firma sin la pública embebida.
        $body = "\x02\x01\x01"."\x04\x20".$d.hex2bin('a00a06082a8648ce3d030107');

        return self::derToPem("\x30".self::derLength(strlen($body)).$body, 'EC PRIVATE KEY');
    }

    /**
     * Firma el JWT con la clave privada VAPID. Si la clave no es válida devuelve null.
     */
    public static function token(string $endpoint, string $privateKey, string $subject, int $ttlSeconds): ?string
    {
        $pem = self::privateKeyToPem($privateKey);

        if ($pem === null) {
            return null;
        }

        $parts = parse_url($endpoint);
        $audience = sprintf('%s://%s', $parts['scheme'] ?? 'https', $parts['host'] ?? '');

        if (! empty($parts['port'])) {
            $audience .= ':'.$parts['port'];
        }

        $header = self::base64url(json_encode(['typ' => 'JWT', 'alg' => 'ES256'], JSON_THROW_ON_ERROR));
        $claims = self::base64url(json_encode([
            'aud' => $audience,
            'exp' => time() + $ttlSeconds,
            'sub' => $subject,
        ], JSON_THROW_ON_ERROR));

        $signingInput = $header.'.'.$claims;
        $signature = '';

        if (! @openssl_sign($signingInput, $signature, $pem, OPENSSL_ALGO_SHA256)) {
            return null;
        }

        return $signingInput.'.'.self::base64url(self::derSignatureToJose($signature));
    }

    /**
     * OpenSSL firma en DER y con relleno de enteros; JWT (JOSE) pide r y s de 32 bytes fijos.
     */
    public static function derSignatureToJose(string $der): string
    {
        $offset = ord($der[1]) === 0x81 ? 3 : 2;

        $rLength = ord($der[$offset + 1]);
        $r = substr($der, $offset + 2, $rLength);
        $offset += 2 + $rLength;

        $sLength = ord($der[$offset + 1]);
        $s = substr($der, $offset + 2, $sLength);

        return str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT)
            .str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
    }

    public static function base64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64urlDecode(string $data): ?string
    {
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }

    private static function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($bytes)).$bytes;
    }

    private static function derToPem(string $der, string $label): string
    {
        return "-----BEGIN {$label}-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END {$label}-----\n";
    }
}
