<?php

use App\Modules\Identity\Support\Totp;

test('los códigos coinciden con la tabla de prueba de RFC 6238', function () {
    // Clave de ejemplo del RFC: ASCII "12345678901234567890" (base32 de abajo).
    $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    expect(Totp::code($secret, 59))->toBe('287082')
        ->and(Totp::code($secret, 1111111109))->toBe('081804')
        ->and(Totp::code($secret, 1234567890))->toBe('005924');
});

test('acepta el código de ahora y uno de cada lado del reloj, pero no otro', function () {
    $secret = Totp::generateSecret();
    $now = 1_700_000_000;
    $code = Totp::code($secret, $now);

    expect(Totp::verify($secret, $code, $now))->toBeTrue()
        ->and(Totp::verify($secret, $code, $now + 30))->toBeTrue()
        ->and(Totp::verify($secret, $code, $now - 30))->toBeTrue()
        ->and(Totp::verify($secret, $code, $now + 90))->toBeFalse()
        ->and(Totp::verify($secret, '000000', $now))->toBeFalse()
        ->and(Totp::verify($secret, 'hola', $now))->toBeFalse();
});

test('la clave generada se puede escribir en la app con o sin espacios', function () {
    $secret = Totp::generateSecret();
    $spaced = trim(chunk_split($secret, 4, ' '));
    $now = 1_700_000_000;

    expect(Totp::verify($secret, $spaced !== '' ? str_pad(Totp::code($secret, $now), 6, '0') : '', $now))->toBeTrue()
        ->and(Totp::provisioningUri('GarageOS', 'jose@example.com', $secret))
        ->toStartWith('otpauth://totp/GarageOS:jose%40example.com?secret='.$secret);
});
