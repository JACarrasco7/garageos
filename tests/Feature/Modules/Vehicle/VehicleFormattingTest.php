<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Actions\GenerateVehicleReportAction;
use App\Modules\Vehicle\Models\Vehicle;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create([
        'current_km' => 260000,
        'official_consumption' => 5.6,
    ]);
});

test('la ficha del coche escribe el consumo con coma decimal y la unidad en español', function () {
    $show = file_get_contents(resource_path('js/Pages/Vehicle/Show.vue'));

    expect($show)
        ->toContain('formatConsumption(props.vehicle.official_consumption)')
        ->toContain('formatNumber(props.vehicle.emissions_co2)')
        ->not->toContain('}} l/100km');
});

test('el informe en PDF escribe cilindrada, potencia y km con el formato español', function () {
    $this->vehicle->specs()->create(['engine_cc' => 1896, 'power_hp' => 105]);

    $html = view('pdf.vehicle-report', app(GenerateVehicleReportAction::class)->viewData($this->vehicle))->render();

    expect($html)
        ->toContain('1.896 cc')
        ->toContain('105 CV')
        ->toContain('260.000 km');
});

test('el enlace público escribe cilindrada y potencia con el formato español', function () {
    $public = file_get_contents(resource_path('js/Pages/Vehicle/Public.vue'));

    expect($public)
        ->toContain('formatNumber(vehicle.engine_cc)')
        ->toContain('formatNumber(vehicle.power_hp)');
});
