<?php

use App\Models\User;
use App\Modules\VehicleImport\Enums\ImportStep;
use App\Modules\VehicleImport\Models\TemporaryPlate;
use App\Modules\VehicleImport\Models\VehicleImport;
use App\Modules\VehicleImport\Models\VehicleImportOffer;
use App\Modules\VehicleImport\Models\VehicleImportRequest;
use App\Modules\VehicleImport\Services\RegistrationTaxCalculator;
use App\Notifications\TemporaryPlateExpiringNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
    actingAs($this->user);
});

test('una importación va de la compra al garaje con sus papeles', function () {
    $this->post(route('imports.store'), ['brand' => 'Audi', 'model' => 'A3'])->assertSessionHasNoErrors();
    $import = VehicleImport::sole();

    $this->post(route('import.documents.store', $import), [
        'step' => 'purchase', 'type' => 'compraventa', 'file' => UploadedFile::fake()->create('contrato.pdf', 50, 'application/pdf'),
    ])->assertSessionHasNoErrors();
    $document = $import->importDocuments()->sole();
    Storage::disk('local')->assertExists($document->file_path);
    $this->get(route('import.documents.show', $document))->assertOk();

    $this->post(route('imports.steps.toggle', [$import, 'purchase']));
    expect($import->fresh()->current_step)->toBe(ImportStep::TRANSPORT);
    $this->post(route('imports.steps.toggle', [$import, 'purchase']));
    expect($import->fresh()->current_step)->toBe(ImportStep::PURCHASE);

    $this->put(route('imports.update', $import), ['brand' => 'Audi', 'model' => 'A3', 'purchase_date' => '2026-05-01', 'arrival_date' => '2026-05-10']);
    expect($import->fresh()->registrationDeadline()->toDateString())->toBe('2026-06-09');
    $this->get(route('imports.show', $import))->assertOk();
    $this->get(route('imports.index'))->assertOk();

    $this->post(route('imports.finish', $import), [
        'plate' => '1234LMN', 'vin' => 'WAUZZZ8V5KA000001', 'year' => 2019, 'fuel_type' => 'gasolina', 'current_km' => 82000,
    ])->assertSessionHasNoErrors()->assertRedirect();

    $vehicle = $import->fresh()->vehicle;
    expect($vehicle->garage->user_id)->toBe($this->user->id)
        ->and($vehicle->purchase_date->toDateString())->toBe('2026-05-01')
        ->and($vehicle->documents()->sole()->type)->toBe('factura')
        ->and($vehicle->documents()->sole()->file_path)->toBe($document->file_path)
        ->and($import->fresh()->isFinished())->toBeTrue()
        ->and($import->importDocuments()->count())->toBe(0);

    $this->delete(route('imports.destroy', $import));
    Storage::disk('local')->assertExists($document->file_path);
});

test('nadie entra en la importación de otro', function () {
    $import = VehicleImport::factory()->create();
    $document = $import->importDocuments()->create(['step' => 'purchase', 'type' => 'coc', 'file_path' => 'import-documents/x.pdf']);

    $this->get(route('imports.show', $import))->assertForbidden();
    $this->put(route('imports.update', $import), ['brand' => 'x', 'model' => 'x'])->assertForbidden();
    $this->post(route('imports.steps.toggle', [$import, 'purchase']))->assertForbidden();
    $this->post(route('imports.finish', $import), [])->assertForbidden();
    $this->delete(route('imports.destroy', $import))->assertForbidden();
    $this->get(route('import.documents.show', $document))->assertForbidden();
    $this->delete(route('import.documents.destroy', $document))->assertForbidden();
    $this->getJson(route('import.tracking.index', $import))->assertForbidden();
});

test('solo quien pide el coche acepta una oferta', function () {
    $request = VehicleImportRequest::factory()->create(['user_id' => User::factory(), 'status' => 'open']);
    $offer = VehicleImportOffer::factory()->create(['vehicle_import_request_id' => $request->id, 'status' => 'pending']);

    $this->post(route('vehicle-import.offers.accept', $offer))->assertForbidden();
    expect($offer->fresh()->status)->toBe('pending');
});

test('el impuesto de matriculación sigue el método de Hacienda', function () {
    travelTo('2026-06-15');
    $calculator = new RegistrationTaxCalculator;

    // 40.000 € de tablas, más de 6 y hasta 7 años (34 %), 170 g/km (9,75 %), IVA del 21 %.
    $tax = $calculator->calculate(40000, Carbon::parse('2020-03-01'), 170, 'madrid');
    expect($tax)->toMatchArray(['percent' => 34, 'market_value' => 13600.0, 'rate' => 9.75, 'vat' => 21.0, 'base' => 10401.53, 'amount' => 1014.15]);

    expect($calculator->calculate(40000, Carbon::parse('2025-06-15'), 100, 'madrid'))->toMatchArray(['percent' => 100, 'amount' => 0.0])
        ->and($calculator->calculate(40000, Carbon::parse('2025-06-14'), 100, 'madrid')['percent'])->toBe(84)
        ->and($calculator->calculate(40000, Carbon::parse('2010-06-30'), 210, 'andalucia'))->toMatchArray(['percent' => 10, 'rate' => 16.9, 'vat' => 16.0])
        ->and($calculator->rate(200, 'madrid'))->toBe(14.75)
        ->and($calculator->rate(120, 'madrid'))->toBe(0.0)
        ->and($calculator->rate(160, 'madrid'))->toBe(9.75);
});

test('la calculadora suma los gastos y no inventa el impuesto si falta el precio de las tablas', function () {
    $data = ['purchase_price' => 15000, 'region' => 'madrid', 'costs' => ['transporte' => 700, 'gestoria' => null, 'itv' => 120.5]];

    $this->postJson(route('imports.calculator.preview'), $data)->assertOk()
        ->assertJson(['tax' => null, 'costs' => 820.5, 'total' => 15820.5]);
    $this->postJson(route('imports.calculator.preview'), [...$data, 'table_price' => 40000])
        ->assertJsonValidationErrors(['first_registration', 'co2']);

    $this->post(route('imports.calculator.store'), [...$data, 'label' => 'A3'])->assertSessionHasNoErrors();
    $this->get(route('imports.calculator.index'))->assertOk();
    $this->assertDatabaseHas('import_calculations', ['user_id' => $this->user->id, 'label' => 'A3', 'total_landed' => 15820.5]);
});

test('avisa de la matrícula temporal una semana antes y el día anterior', function () {
    Notification::fake();
    $import = VehicleImport::factory()->create(['user_id' => $this->user->id]);
    $this->post(route('imports.temporary-plate', $import), ['plate_number' => 'M-1234', 'expires_at' => today()->addDays(7)->toDateString()]);

    $this->artisan('import:check-plates-expiry');
    TemporaryPlate::sole()->update(['expires_at' => today()->addDays(5)]);
    $this->artisan('import:check-plates-expiry');

    Notification::assertSentToTimes($this->user, TemporaryPlateExpiringNotification::class, 1);
});
