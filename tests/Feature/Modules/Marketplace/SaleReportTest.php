<?php

use App\Modules\Marketplace\Models\SaleReport;
use App\Modules\Vehicle\Models\Vehicle;

test('un informe de venta antiguo lleva al enlace del historial', function () {
    $vehicle = Vehicle::factory()->create();
    $report = SaleReport::create([
        'vehicle_id' => $vehicle->id, 'token' => 'antiguo', 'score' => 85, 'is_active' => true, 'expires_at' => now()->addDays(30),
    ]);

    $this->get('/r/antiguo')->assertRedirect(route('public.vehicles.show', $vehicle->qr_token));

    $report->update(['expires_at' => now()->subDay()]);
    $this->get('/r/antiguo')->assertNotFound();
});

test('el informe de venta escribe los kilómetros y el coste en formato español', function () {
    $vehicle = Vehicle::factory()->create(['current_km' => 260000]);
    $vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2026-01-01', 'cost' => 1234.5,
    ]);

    $html = view('pdf.sale-report', [
        'vehicle' => $vehicle->load('specs', 'maintenanceEntries', 'documents'),
        'score' => 80,
    ])->render();

    expect($html)
        ->toContain('260.000 km')
        ->toContain('1.234,50 €');
});
