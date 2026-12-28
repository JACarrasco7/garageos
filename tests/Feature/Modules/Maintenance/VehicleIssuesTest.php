<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create([
        'current_km' => 50000,
        'share_history' => true,
    ]);
    $this->issueData = [
        'title' => 'Ruido al frenar',
        'description' => 'Chirrido en la rueda delantera derecha',
        'reported_date' => '2026-03-01',
        'km' => 50000,
    ];

    actingAs($this->user);
});

test('ciclo completo de una avería: abrir, cerrar con un trabajo, reabrir y volver a abrirse al borrar el trabajo', function () {
    $this->post(route('issues.store', $this->vehicle), [
        ...$this->issueData,
        'photo' => UploadedFile::fake()->image('ruido.jpg', 40, 20),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $issue = VehicleIssue::sole();
    expect($issue->isOpen())->toBeTrue()
        ->and($issue->reported_date->toDateString())->toBe('2026-03-01')
        ->and($issue->km)->toBe(50000)
        ->and($issue->photo_path)->toStartWith("issues/{$this->vehicle->id}/");
    Storage::disk('local')->assertExists($issue->photo_path);
    $this->get(route('issues.photo', $issue))->assertOk();

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn ($page) => $page
        ->has('issues', 1)
        ->where('issues.0.is_open', true)
        ->where('issues.0.photo_url', route('issues.photo', $issue)));

    $this->get(route('maintenance.create', $this->vehicle))->assertInertia(fn ($page) => $page
        ->has('issues', 1)
        ->where('issues.0.id', $issue->id));

    $this->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos',
        'title' => 'Pastillas nuevas',
        'km_at_service' => 50200,
        'service_date' => '2026-03-02',
        'issue_id' => $issue->id,
    ])->assertSessionHasNoErrors();

    $entry = MaintenanceEntry::sole();
    $issue->refresh();
    expect($issue->isOpen())->toBeFalse()
        ->and($issue->maintenance_entry_id)->toBe($entry->id)
        ->and($issue->closed_at)->not->toBeNull();

    $this->put(route('issues.reopen', $issue))->assertRedirect()->assertSessionHasNoErrors();
    expect($issue->fresh()->isOpen())->toBeTrue()
        ->and($issue->fresh()->maintenance_entry_id)->toBeNull();

    $this->put(route('maintenance.update', $entry), [
        'type' => 'frenos',
        'title' => 'Pastillas nuevas',
        'km_at_service' => 50200,
        'service_date' => '2026-03-02',
        'issue_id' => $issue->id,
    ])->assertSessionHasNoErrors();
    expect($issue->fresh()->maintenance_entry_id)->toBe($entry->id)
        ->and($issue->fresh()->isOpen())->toBeFalse();

    $this->delete(route('maintenance.destroy', $entry))->assertRedirect();
    expect($issue->fresh()->isOpen())->toBeTrue()
        ->and($issue->fresh()->maintenance_entry_id)->toBeNull();

    $this->put(route('issues.close', $issue))->assertSessionHasNoErrors();
    expect($issue->fresh()->isOpen())->toBeFalse()
        ->and($issue->fresh()->maintenance_entry_id)->toBeNull();

    $this->put(route('issues.reopen', $issue))->assertSessionHasNoErrors();
    expect($issue->fresh()->isOpen())->toBeTrue();
});

test('solo el dueño puede apuntar, cerrar, reabrir, borrar o ver la foto de una avería', function () {
    $this->post(route('issues.store', $this->vehicle), [
        ...$this->issueData,
        'photo' => UploadedFile::fake()->image('ruido.jpg', 40, 20),
    ])->assertSessionHasNoErrors();
    $issue = VehicleIssue::sole();

    actingAs(User::factory()->create());

    $this->post(route('issues.store', $this->vehicle), $this->issueData)->assertForbidden();
    $this->put(route('issues.close', $issue))->assertForbidden();
    $this->put(route('issues.reopen', $issue))->assertForbidden();
    $this->delete(route('issues.destroy', $issue))->assertForbidden();
    $this->get(route('issues.photo', $issue))->assertForbidden();

    expect($issue->fresh()->isOpen())->toBeTrue()
        ->and(VehicleIssue::count())->toBe(1);

    actingAs($this->user);
    $this->get(route('issues.photo', $issue))->assertOk();
});

test('no se puede enlazar una avería de otro coche', function () {
    $otherVehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create();
    $foreign = $otherVehicle->issues()->create($this->issueData);

    $this->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos',
        'title' => 'Pastillas',
        'km_at_service' => 50200,
        'service_date' => '2026-03-02',
        'issue_id' => $foreign->id,
    ])->assertSessionHasErrors('issue_id');

    expect(MaintenanceEntry::count())->toBe(0)
        ->and($foreign->fresh()->isOpen())->toBeTrue();

    $this->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos',
        'title' => 'Pastillas',
        'km_at_service' => 50200,
        'service_date' => '2026-03-02',
    ])->assertSessionHasNoErrors();
    $entry = MaintenanceEntry::sole();

    $this->put(route('maintenance.update', $entry), [
        'type' => 'frenos',
        'title' => 'Pastillas',
        'km_at_service' => 50200,
        'service_date' => '2026-03-02',
        'issue_id' => $foreign->id,
    ])->assertSessionHasErrors('issue_id');

    expect($foreign->fresh()->isOpen())->toBeTrue()
        ->and(VehicleIssue::where('maintenance_entry_id', $entry->id)->count())->toBe(0);
});

test('una avería cerrada no se puede volver a enlazar', function () {
    $issue = $this->vehicle->issues()->create($this->issueData);
    $issue->close();

    $this->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos',
        'title' => 'Pastillas',
        'km_at_service' => 50200,
        'service_date' => '2026-03-02',
        'issue_id' => $issue->id,
    ])->assertSessionHasErrors('issue_id');

    expect(MaintenanceEntry::count())->toBe(0)
        ->and($issue->fresh()->isOpen())->toBeFalse();
});

test('borrar una avería borra su foto', function () {
    $this->post(route('issues.store', $this->vehicle), [
        ...$this->issueData,
        'photo' => UploadedFile::fake()->image('ruido.jpg', 40, 20),
    ])->assertSessionHasNoErrors();
    $issue = VehicleIssue::sole();
    $path = $issue->photo_path;

    $this->delete(route('issues.destroy', $issue))->assertRedirect(route('vehicles.show', $this->vehicle));

    expect(VehicleIssue::count())->toBe(0);
    Storage::disk('local')->assertMissing($path);
});

test('valida los datos de la avería', function () {
    $this->post(route('issues.store', $this->vehicle), [
        'title' => '',
        'reported_date' => '2099-01-01',
        'km' => -5,
    ])->assertSessionHasErrors(['title', 'reported_date', 'km']);

    $this->post(route('issues.store', $this->vehicle), [
        ...$this->issueData,
        'photo' => UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('photo');

    expect(VehicleIssue::count())->toBe(0);
});

test('las averías no salen en el enlace público ni en el informe en PDF', function () {
    $open = $this->vehicle->issues()->create([...$this->issueData, 'title' => 'Fuga de aceite confidencial']);
    $entry = $this->vehicle->maintenanceEntries()->create([
        'type' => 'aceite',
        'title' => 'Cambio de aceite',
        'km_at_service' => 50000,
        'service_date' => '2026-03-01',
    ]);
    $open->close($entry);

    $public = $this->get(route('public.vehicles.show', $this->vehicle->qr_token))->assertOk();
    $public->assertInertia(fn ($page) => $page
        ->missing('issues')
        ->has('entries', 1));
    expect($public->getContent())->not->toContain('Fuga de aceite confidencial');

    $pdf = $this->get(route('vehicles.report', $this->vehicle))->assertOk();
    $text = (new Parser)->parseContent($pdf->getContent())->getText();
    expect($text)->not->toContain('Fuga de aceite confidencial');
});

test('al mostrar Cancelar no sale el icono del botón de apuntar', function () {
    $issues = file_get_contents(resource_path('js/Components/VehicleIssues.vue'));
    $shared = file_get_contents(resource_path('js/Pages/Vehicle/Shared/Show.vue'));

    expect($issues)
        ->toContain('<Plus v-if="!showForm"')
        ->not->toContain('<Plus class="h-4 w-4" /> {{ showForm');
    expect($shared)
        ->toContain('<Wrench v-if="!showMaintenanceForm"')
        ->toContain('<AlertTriangle v-if="!showIssueForm"');
});
