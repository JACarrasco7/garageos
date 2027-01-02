<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['current_km' => 50000]);
    $this->data = ['type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 60000, 'service_date' => '2026-01-10'];

    actingAs($this->user)
        ->post(route('maintenance.store', $this->vehicle), [
            ...$this->data, 'invoice' => UploadedFile::fake()->create('factura.pdf', 10, 'application/pdf'),
        ])
        ->assertRedirect(route('maintenance.vehicle.index', $this->vehicle));

    $this->entry = MaintenanceEntry::sole();
    $this->invoicePath = $this->entry->document->file_path;
});

test('corregir los km de un mantenimiento corrige el coche y el aviso de aceite', function () {
    actingAs($this->user)
        ->put(route('maintenance.update', $this->entry), [...$this->data, 'km_at_service' => 55000])
        ->assertRedirect(route('maintenance.vehicle.index', $this->vehicle));

    expect($this->vehicle->fresh()->current_km)->toBe(55000)
        ->and($this->vehicle->alertRules()->where('type', 'aceite')->value('trigger_km'))->toBe(65000)
        ->and($this->entry->fresh()->hasInvoice())->toBeTrue();
});

test('cambiar solo el título no pisa un aviso ajustado a mano', function () {
    $rule = $this->vehicle->alertRules()->where('type', 'aceite')->sole();
    $rule->update(['trigger_km' => 75000]);

    actingAs($this->user)->put(route('maintenance.update', $this->entry), [...$this->data, 'title' => 'Aceite y filtro']);

    expect($rule->fresh()->trigger_km)->toBe(75000)
        ->and($this->entry->fresh()->title)->toBe('Aceite y filtro');
});

test('sustituir la factura borra la anterior', function () {
    actingAs($this->user)->put(route('maintenance.update', $this->entry), [
        ...$this->data, 'invoice' => UploadedFile::fake()->create('otra.pdf', 10, 'application/pdf'),
    ]);

    Storage::disk('local')->assertMissing($this->invoicePath);
    Storage::disk('local')->assertExists($this->entry->fresh()->document->file_path);
    expect($this->vehicle->documents()->count())->toBe(1);
});

test('borrar un mantenimiento se lleva su factura y devuelve los km', function () {
    actingAs($this->user)
        ->delete(route('maintenance.destroy', $this->entry))
        ->assertRedirect(route('maintenance.vehicle.index', $this->vehicle));

    expect(MaintenanceEntry::count())->toBe(0)
        ->and($this->vehicle->fresh()->current_km)->toBe(50000)
        ->and($this->vehicle->documents()->count())->toBe(0);
    Storage::disk('local')->assertMissing($this->invoicePath);
});

test('otro usuario no puede ver la edición, cambiar ni borrar', function () {
    actingAs(User::factory()->create());

    $this->get(route('maintenance.edit', $this->entry))->assertForbidden();
    $this->put(route('maintenance.update', $this->entry), $this->data)->assertForbidden();
    $this->delete(route('maintenance.destroy', $this->entry))->assertForbidden();
    $this->delete(route('documents.destroy', $this->entry->document))->assertForbidden();
});

test('borrar la factura desde documentos deja el mantenimiento sin ella', function () {
    actingAs($this->user)->delete(route('documents.destroy', $this->entry->document))->assertRedirect();

    expect($this->entry->fresh()->document_id)->toBeNull();
    Storage::disk('local')->assertMissing($this->invoicePath);
});

test('al apuntar un trabajo se puede poner el aviso de la próxima vez', function () {
    $belt = ['type' => 'distribucion', 'title' => 'Correa', 'km_at_service' => 61000, 'service_date' => '2026-01-11'];
    actingAs($this->user);

    $this->post(route('maintenance.store', $this->vehicle), [...$belt, 'next_km' => 60000])->assertSessionHasErrors('next_km');
    $this->post(route('maintenance.store', $this->vehicle), [...$belt, 'next_km' => 181000, 'confirmar_km' => true])->assertSessionHasNoErrors();
    $this->post(route('maintenance.store', $this->vehicle), [...$this->data, 'km_at_service' => 70000, 'service_date' => '2026-02-01', 'next_km' => 85000, 'confirmar_km' => true]);

    $rules = $this->vehicle->alertRules();
    expect((clone $rules)->where('type', 'custom')->sole())->label->toBe('Correa')->trigger_km->toBe(181000)
        ->and((clone $rules)->where('type', 'aceite')->sole())->trigger_km->toBe(85000)->trigger_date->toDateString()->toBe('2027-02-01');
});
