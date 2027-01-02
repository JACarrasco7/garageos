<?php

namespace App\Modules\Alerts\Support;

use App\Modules\Alerts\Models\PushSubscription;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Envío de un Web Push estándar (RFC 8030) con el contenido cifrado en aes128gcm (RFC 8291) y
 * firmado con VAPID (RFC 8292). No usa Firebase ni claves del navegador: cada suscripción trae
 * su endpoint y sus claves p256dh/auth.
 */
final class WebPush
{
    /** Márgenes de un aviso en bytes; el navegador limita el contenido a unos 4 KB. */
    private const MAX_BODY = 300;

    /** @return array{ok: bool, status: int|null, error: string|null} */
    public function send(PushSubscription $subscription, string $title, string $body, string $url): array
    {
        if (! $subscription->hasKeys()) {
            return ['ok' => false, 'status' => 400, 'error' => 'La suscripción no tiene claves p256dh y auth.'];
        }

        // Se vuelve a comprobar aquí aunque ya se validó al apuntarse: una fila vieja o retocada
        // en la base de datos no puede llevar la petición a una dirección ajena (SSRF).
        if (! PushEndpoint::isAllowed((string) $subscription->endpoint)) {
            return ['ok' => false, 'status' => 400, 'error' => 'La dirección del dispositivo no es un servicio de avisos conocido.'];
        }

        $payload = [
            'title' => mb_substr($title, 0, 120),
            'body' => mb_substr($body, 0, self::MAX_BODY),
            'url' => $url,
            'icon' => (string) config('webpush.icon'),
        ];

        $encrypted = $this->encrypt(json_encode($payload, JSON_THROW_ON_ERROR), $subscription);

        if ($encrypted === null) {
            return ['ok' => false, 'status' => null, 'error' => 'No se ha podido cifrar el aviso.'];
        }

        $jwt = WebPushVapid::token(
            $subscription->endpoint,
            (string) config('webpush.vapid.private_key'),
            (string) config('webpush.vapid.subject'),
            (int) config('webpush.jwt_ttl_hours') * 3600,
        );

        if ($jwt === null) {
            return ['ok' => false, 'status' => null, 'error' => 'La clave privada VAPID no es válida.'];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => "vapid t={$jwt}, k=".config('webpush.vapid.public_key'),
                'Content-Encoding' => 'aes128gcm',
                'TTL' => '86400',
                'Urgency' => 'normal',
            ])->withBody($encrypted, 'application/octet-stream')
                ->timeout((int) config('webpush.timeout', 10))
                ->withoutRedirecting()
                ->post($subscription->endpoint);
        } catch (Throwable $e) {
            return ['ok' => false, 'status' => null, 'error' => $e->getMessage()];
        }

        return [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'error' => $response->successful() ? null : 'El servicio de push ha respondido '.$response->status().'.',
        ];
    }

    /**
     * Cifra el aviso según RFC 8291 (aes128gcm): clave y sal efímeras nuevas en cada envío.
     */
    private function encrypt(string $plaintext, PushSubscription $subscription): ?string
    {
        $local = openssl_pkey_new(['ec' => ['curve_name' => 'prime256v1']]);

        if ($local === false) {
            return null;
        }

        $localDetails = openssl_pkey_get_details($local);
        // Punto sin comprimir (0x04 || x || y, 65 bytes): OpenSSL quita los ceros de delante.
        $ephemeralPublic = "\x04"
            .str_pad($localDetails['ec']['x'], 32, "\x00", STR_PAD_LEFT)
            .str_pad($localDetails['ec']['y'], 32, "\x00", STR_PAD_LEFT);
        $userPublic = WebPushVapid::base64urlDecode((string) $subscription->p256dh);
        $auth = WebPushVapid::base64urlDecode((string) $subscription->auth);

        if ($userPublic === null || strlen($userPublic) !== 65 || $auth === null || strlen($auth) < 16) {
            return null;
        }

        $peerPem = "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$userPublic), 64, "\n")
            ."-----END PUBLIC KEY-----\n";
        $peer = openssl_pkey_get_public($peerPem);

        if ($peer === false) {
            return null;
        }

        $shared = @openssl_pkey_derive($peer, $local);

        if ($shared === false) {
            return null;
        }

        $salt = random_bytes(16);

        // RFC 8291: primero el secreto compartido con el info de Web Push y el auth del navegador;
        // de ahí salen la clave y el nonce del contenido, con la sal de este envío.
        $keyInfo = "WebPush: info\x00".$userPublic."\x00".$ephemeralPublic;
        $ikm = hash_hkdf('sha256', $shared, 32, $keyInfo, $auth);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);

        $tag = '';
        $ciphertext = openssl_encrypt($plaintext."\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);

        if ($ciphertext === false) {
            return null;
        }

        $recordSize = pack('N', 4096);
        $header = $salt.$recordSize.chr(65).$ephemeralPublic;

        return $header.$ciphertext.$tag;
    }
}
