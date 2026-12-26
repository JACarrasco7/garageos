<?php

use App\Models\User;
use App\Modules\Guides\Models\Guide;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

test('el enlace del historial lleva vista previa, sin matrícula y fuera de los buscadores', function () {
    $garage = Garage::factory()->create(['user_id' => User::factory()]);
    $vehicle = Vehicle::factory()->create([
        'garage_id' => $garage->id, 'brand' => 'Seat', 'model' => 'León', 'year' => 2018, 'plate' => '9876ZZZ', 'current_km' => 90500, 'share_history' => true,
    ]);
    $vehicle->maintenanceEntries()->create(['type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2025-01-01', 'km_at_service' => 80000]);

    $head = str($this->get(route('public.vehicles.show', $vehicle->qr_token))->assertOk()->getContent())->before('</head>');

    expect((string) $head)
        ->toContain('<meta property="og:title" content="Seat León de 2018: historial">')
        ->toContain('90.500 km. 1 trabajo apuntado.')
        ->toContain('<meta name="robots" content="noindex">')
        ->not->toContain('9876ZZZ');
});

test('el mapa del sitio solo lleva guías publicadas', function () {
    Guide::create(['title' => 'Lista', 'slug' => 'lista', 'summary' => 'x', 'body' => 'x', 'published_at' => now()->subDay()]);
    Guide::create(['title' => 'Borrador', 'slug' => 'borrador', 'summary' => 'x', 'body' => 'x']);

    $this->get('/sitemap.xml')->assertOk()->assertSee(route('guides.show', 'lista'))->assertDontSee('borrador');
});
