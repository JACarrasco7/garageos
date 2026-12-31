<?php

use App\Models\User;
use App\Modules\Alerts\Jobs\EvaluateAlertsJob;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Support\ItvCalendar;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

beforeEach(function () {
    travelTo(CarbonImmutable::parse('2026-06-15 10:00'));
    Storage::fake('local');
    Storage::fake('public');

    $this->user = User::factory()->create(['ai_document_consent_at' => now()]);
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create([
        'brand' => 'Seat', 'model' => 'León', 'plate' => '1234ABC', 'vin' => 'WVWZZZ1KZAW000001', 'current_km' => 50000,
    ]);
});

test('la ITV estimada de un turismo resuelve los límites de 4 y 10 años y el 29 de febrero', function (string $matriculado, ?string $ultima, string $proxima) {
    $fecha = ItvCalendar::next(CarbonImmutable::parse($matriculado), $ultima ? CarbonImmutable::parse($ultima) : null);

    expect($fecha->toDateString())->toBe($proxima);
})->with([
    'justo 4 años' => ['2022-06-15', null, '2026-06-15'],
    'justo 10 años' => ['2016-06-15', null, '2026-06-15'],
    '10 años y un día' => ['2016-06-14', null, '2027-06-14'],
    '29 de febrero, siguiente a los 4' => ['2020-02-29', '2024-02-29', '2026-02-28'],
    '29 de febrero, décimo aniversario' => ['2016-02-29', null, '2027-02-28'],
    'justo antes de los 4' => ['2023-06-15', null, '2027-06-15'],
]);

test('a mano se apunta una ITV con estación, defectos y próxima fecha, y actualiza los km del coche', function () {
    actingAs($this->user)
        ->post(route('itv.store', $this->vehicle), [
            'service_date' => '2026-06-15',
            'km' => 55000,
            'station' => 'ITV Norte',
            'result' => 'favorable_con_defectos_leves',
            'defectos_leves' => ['Luz de freno', 'Escobilla'],
            'defectos_graves' => [],
            'next_date' => '2028-06-15',
        ])
        ->assertSessionHasNoErrors();

    $entry = MaintenanceEntry::sole();

    expect($entry->type)->toBe('itv')
        ->and($entry->service_date->toDateString())->toBe('2026-06-15')
        ->and($entry->km_at_service)->toBe(55000)
        ->and($entry->itv_station)->toBe('ITV Norte')
        ->and($entry->itv_result)->toBe('favorable_con_defectos_leves')
        ->and($entry->itv_defects)->toBe([
            ['tipo' => 'leve', 'texto' => 'Luz de freno'],
            ['tipo' => 'leve', 'texto' => 'Escobilla'],
        ])
        ->and($this->vehicle->fresh()->current_km)->toBe(55000)
        ->and(AlertRule::where('type', 'itv')->sole()->trigger_date->toDateString())->toBe('2028-06-15');
});

test('no se duplica una ITV del mismo día y coche ni se guardan fechas futuras o resultados inventados', function () {
    actingAs($this->user);
    $data = ['service_date' => '2026-06-15', 'km' => 51000, 'result' => 'favorable'];

    $this->post(route('itv.store', $this->vehicle), $data)->assertSessionHasNoErrors();
    $this->post(route('itv.store', $this->vehicle), $data)->assertSessionHasErrors(['service_date' => 'Ya hay una ITV apuntada para ese día en este coche.']);

    $this->post(route('itv.store', $this->vehicle), [...$data, 'service_date' => '2026-06-16'])->assertSessionHasErrors('service_date');
    $this->post(route('itv.store', $this->vehicle), [...$data, 'service_date' => '2026-06-14', 'result' => 'inventado'])->assertSessionHasErrors('result');

    expect(MaintenanceEntry::where('type', 'itv')->count())->toBe(1);
});

test('los km de la ITV siguen la regla de kilómetros: avisan si bajan y no bajan el coche', function () {
    $this->vehicle->maintenanceEntries()->create([
        'type' => 'filtros', 'title' => 'Filtros', 'service_date' => '2025-06-15', 'km_at_service' => 80000,
    ]);

    actingAs($this->user)
        ->post(route('itv.store', $this->vehicle), ['service_date' => '2026-01-01', 'km' => 70000, 'result' => 'favorable'])
        ->assertSessionHasErrors(['km' => 'Antes de esa fecha ya tenía 80.000 km.']);

    expect(MaintenanceEntry::where('type', 'itv')->count())->toBe(0)
        ->and($this->vehicle->fresh()->current_km)->toBe(50000);
});

test('otro usuario no puede apuntar una ITV en este coche ni adjuntar el documento', function () {
    actingAs(User::factory()->create())
        ->post(route('itv.store', $this->vehicle), ['service_date' => '2026-06-15', 'result' => 'favorable'])
        ->assertForbidden();

    expect(MaintenanceEntry::count())->toBe(0)->and(Document::count())->toBe(0);
});

test('una ITV a mano con documento guarda el informe privado y lo enlaza', function () {
    actingAs($this->user)
        ->post(route('itv.store', $this->vehicle), [
            'service_date' => '2026-06-15',
            'km' => 52000,
            'result' => 'favorable',
            'next_date' => '2028-06-15',
            'document' => UploadedFile::fake()->create('itv.pdf', 12, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors();

    $entry = MaintenanceEntry::sole();
    $document = Document::sole();

    expect($document->type)->toBe('itv')
        ->and($document->document_date->toDateString())->toBe('2026-06-15')
        ->and($document->expiry_date->toDateString())->toBe('2028-06-15')
        ->and($entry->document_id)->toBe($document->id)
        ->and(Storage::disk('local')->exists($document->file_path))->toBeTrue();
});

test('la ITV leída con IA se guarda revisada una sola vez con estación, resultado y defectos', function () {
    Queue::fake();
    $datos = [
        'fecha' => '2026-06-01',
        'km' => 120000,
        'estacion' => 'Estación Norte',
        'resultado' => 'desfavorable',
        'defectos' => ['Frenos', 'Luz'],
        'proxima' => '2026-07-01',
    ];

    foreach ([1, 2] as $_) {
        actingAs($this->user)
            ->post(route('documents.read.store', $this->vehicle), [
                'tipo' => 'itv',
                'file' => UploadedFile::fake()->image('itv.jpg', 200, 200),
                'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE),
            ])
            ->assertRedirect();
    }

    $entry = MaintenanceEntry::where('type', 'itv')->sole();
    $rule = AlertRule::where('type', 'itv')->sole();

    expect($entry->service_date->toDateString())->toBe('2026-06-01')
        ->and($entry->km_at_service)->toBe(120000)
        ->and($entry->itv_station)->toBe('Estación Norte')
        ->and($entry->itv_result)->toBe('desfavorable')
        ->and($entry->itv_defects)->toBe([
            ['tipo' => 'grave', 'texto' => 'Frenos'],
            ['tipo' => 'grave', 'texto' => 'Luz'],
        ])
        ->and($entry->document_id)->not->toBeNull()
        ->and($this->vehicle->fresh()->current_km)->toBe(120000)
        ->and($rule->trigger_date->toDateString())->toBe('2026-07-01');
});

test('el reverso de la ficha técnica apunta sus inspecciones sin duplicarlas y pone la última validez', function () {
    Queue::fake();
    $datos = [
        'marca' => 'Seat',
        'modelo' => 'León',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234ABC',
        'inspecciones' => [
            ['fecha' => '2026-05-10', 'validez' => '2028-05-10', 'resultado' => 'Favorable con defectos leves'],
            ['fecha' => '2024-05-10', 'validez' => '2026-05-10', 'resultado' => 'Favorable'],
        ],
    ];

    foreach ([1, 2] as $_) {
        actingAs($this->user)
            ->post(route('documents.read.store', $this->vehicle), [
                'tipo' => 'ficha',
                'file' => UploadedFile::fake()->image('ficha.jpg', 200, 200),
                'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE),
            ])
            ->assertRedirect();
    }

    $entries = MaintenanceEntry::where('type', 'itv')->orderBy('service_date')->get();

    expect($entries)->toHaveCount(2)
        ->and($entries->pluck('service_date')->map->toDateString()->all())->toBe(['2024-05-10', '2026-05-10'])
        ->and($entries->last()->itv_result)->toBe('favorable_con_defectos_leves')
        ->and(AlertRule::where('type', 'itv')->sole()->trigger_date->toDateString())->toBe('2028-05-10');
});

test('el estado de la ITV distingue sin datos, orientativa, caduca pronto, caducada y desfavorable', function () {
    actingAs($this->user);
    $status = fn () => $this->get(route('vehicles.show', $this->vehicle))->assertOk()->viewData('page')['props']['itvPanel'];

    expect($status()['status'])->toBe('sin_datos');

    $this->vehicle->update(['registration_date' => '2021-03-01']);
    expect($status()['next_date'])->toBe('2027-03-01')
        ->and($status()['estimated'])->toBeTrue()
        ->and($status()['status'])->toBe('vigente');

    AlertRule::updateOrCreate(['vehicle_id' => $this->vehicle->id, 'type' => 'itv'], ['trigger_date' => '2026-07-15']);
    expect($status()['status'])->toBe('caduca_pronto')
        ->and($status()['days_left'])->toBe(30);

    AlertRule::updateOrCreate(['vehicle_id' => $this->vehicle->id, 'type' => 'itv'], ['trigger_date' => '2026-06-13']);
    expect($status()['status'])->toBe('caducada')
        ->and($status()['days_left'])->toBe(-2);

    $this->vehicle->maintenanceEntries()->create([
        'type' => 'itv', 'title' => 'ITV', 'service_date' => '2026-06-15', 'km_at_service' => 50000, 'itv_result' => 'desfavorable',
    ]);
    expect($status()['status'])->toBe('desfavorable');
});

test('un vehículo que no es turismo no estima la ITV y pide la fecha', function () {
    $this->vehicle->update(['registration_date' => '2021-03-01', 'itv_is_turismo' => false]);

    actingAs($this->user)->get(route('vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('itvPanel.is_turismo', false)
            ->where('itvPanel.estimated', false)
            ->where('itvPanel.next_date', null)
            ->where('itvPanel.ask_date', true)
            ->where('alertPanel.suggested_itv', null));

    actingAs($this->user)->put(route('itv.settings', $this->vehicle), ['itv_is_turismo' => true])->assertSessionHasNoErrors();
    expect($this->vehicle->fresh()->itv_is_turismo)->toBeTrue();
});

test('la fecha del aviso de ITV es la única que manda en la ficha y cambiarla a mano la cambia', function () {
    $this->vehicle->update(['registration_date' => '2021-03-01']);
    $document = $this->vehicle->documents()->create([
        'type' => 'itv', 'title' => 'Informe ITV', 'file_path' => 'documents/itv.pdf',
        'document_date' => '2026-06-01', 'expiry_date' => '2027-01-15',
    ]);
    $rule = AlertRule::updateOrCreate(
        ['vehicle_id' => $this->vehicle->id, 'type' => 'itv'],
        ['trigger_date' => '2027-01-15', 'advance_days' => 30, 'advance_km' => 1000, 'is_active' => true],
    );

    actingAs($this->user)->get(route('vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('itvPanel.next_date', '2027-01-15')
            ->where('itvPanel.next_source', 'documento')
            ->where('itvPanel.estimated', false)
            ->where('itvPanel.last_inspection.document.id', $document->id)
            ->where('itvPanel.history.0.document.url', route('documents.file', $document)));

    actingAs($this->user)
        ->put(route('alert-rules.update', $rule), [
            'trigger_date' => '2027-03-01',
            'advance_days' => 30,
            'advance_km' => 1000,
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors();

    actingAs($this->user)->get(route('vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('itvPanel.next_date', '2027-03-01')
            ->where('itvPanel.next_source', 'manual'));
});

test('una ITV sin kilómetros se guarda sin km y no sale como 0 km en el historial ni en el enlace', function () {
    $this->vehicle->update(['share_history' => true, 'share_itv' => true]);

    actingAs($this->user)
        ->post(route('itv.store', $this->vehicle), [
            'service_date' => '2026-06-15',
            'result' => 'favorable',
            'next_date' => '2027-06-15',
        ])
        ->assertSessionHasNoErrors();

    $entry = MaintenanceEntry::sole();

    expect($entry->km_at_service)->toBeNull()
        ->and($this->vehicle->fresh()->current_km)->toBe(50000);

    actingAs($this->user)->get(route('vehicles.show', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('itvPanel.history.0.km', null));

    $this->get(route('public.vehicles.show', $this->vehicle->qr_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('entries.0.km_at_service', null));
});

test('marcar hecho el aviso de ITV calcula la siguiente fecha o la pide si no se puede calcular', function () {
    $this->vehicle->update(['registration_date' => '2010-03-01', 'itv_is_turismo' => true]);
    $rule = AlertRule::updateOrCreate(
        ['vehicle_id' => $this->vehicle->id, 'type' => 'itv'],
        ['trigger_date' => '2026-06-10', 'advance_days' => 30, 'advance_km' => 1000, 'is_active' => true],
    );

    actingAs($this->user)->get(route('vehicles.show', $this->vehicle))
        ->assertInertia(fn ($page) => $page->where('itvPanel.status', 'caducada'));

    actingAs($this->user)->post(route('alert-rules.complete', $rule))->assertSessionHasNoErrors();

    expect($rule->fresh()->trigger_date->toDateString())->toBe('2027-06-15');
    actingAs($this->user)->get(route('vehicles.show', $this->vehicle))
        ->assertInertia(fn ($page) => $page
            ->where('itvPanel.next_date', '2027-06-15')
            ->where('itvPanel.status', 'vigente'));

    $this->vehicle->update(['itv_is_turismo' => false]);
    $rule->refresh()->update(['trigger_date' => '2026-06-10']);
    actingAs($this->user)->post(route('alert-rules.complete', $rule))->assertSessionHasErrors('next_date');
    expect($rule->fresh()->trigger_date->toDateString())->toBe('2026-06-10');

    actingAs($this->user)
        ->post(route('alert-rules.complete', $rule), ['next_date' => '2027-01-15'])
        ->assertSessionHasNoErrors();
    expect($rule->fresh()->trigger_date->toDateString())->toBe('2027-01-15');
});

test('una ITV desfavorable avisa del plazo de la segunda visita y una favorable lo cierra', function () {
    Queue::fake();
    $this->vehicle->update(['registration_date' => '2010-03-01', 'itv_is_turismo' => true]);

    actingAs($this->user)
        ->post(route('itv.store', $this->vehicle), [
            'service_date' => '2026-06-10',
            'result' => 'desfavorable',
        ])
        ->assertSessionHasNoErrors();

    $rule = AlertRule::where('type', 'itv')->sole();
    expect($rule->trigger_date->toDateString())->toBe('2026-07-10');

    (new EvaluateAlertsJob)->handle();
    $notification = Notification::sole();
    expect($notification->body)->toContain('segunda visita', '10/07/2026');

    actingAs($this->user)->get(route('vehicles.show', $this->vehicle))
        ->assertInertia(fn ($page) => $page
            ->where('itvPanel.status', 'desfavorable')
            ->where('itvPanel.second_visit_deadline', '2026-07-10'));

    actingAs($this->user)
        ->post(route('itv.store', $this->vehicle), [
            'service_date' => '2026-06-14',
            'result' => 'favorable',
        ])
        ->assertSessionHasNoErrors();

    expect($rule->fresh()->trigger_date->toDateString())->toBe('2027-06-14');
    actingAs($this->user)->get(route('vehicles.show', $this->vehicle))
        ->assertInertia(fn ($page) => $page
            ->where('itvPanel.status', 'vigente')
            ->where('itvPanel.second_visit_deadline', null));
});
