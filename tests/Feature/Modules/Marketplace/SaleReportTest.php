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
