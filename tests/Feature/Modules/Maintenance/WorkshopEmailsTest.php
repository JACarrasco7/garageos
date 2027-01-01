<?php

use App\Mail\WorkshopClaimResolvedMail;
use App\Mail\WorkshopJobMail;
use App\Mail\WorkshopQuoteRequestMail;
use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopClaim;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Mail::fake();
    $this->client = User::factory()->create(['name' => 'Cliente Privado']);
    $this->owner = User::factory()->create(['name' => 'Dueño Taller']);
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->client))->create([
        'brand' => 'Seat', 'model' => 'Ibiza', 'year' => 2018, 'plate' => '1234ABC', 'current_km' => 85000,
    ]);
    $this->owned = Workshop::create([
        'user_id' => $this->owner->id, 'name' => 'Talleres Pepe', 'city' => 'Huelva', 'is_verified' => true,
    ]);
});

test('cuando un cliente pide presupuesto el taller lo ve en la app y recibe el correo', function () {
    actingAs($this->client)->post(route('quotes.store'), [
        'workshop_id' => $this->owned->id,
        'vehicle_id' => $this->vehicle->id,
        'work_type' => 'frenos',
        'message' => 'Hace ruido al frenar y quiero que lo miren.',
    ])->assertSessionHasNoErrors();

    expect(Notification::where('user_id', $this->owner->id)->sole()->title)->toBe('Un cliente te pide presupuesto');
    Mail::assertSent(WorkshopQuoteRequestMail::class, fn (WorkshopQuoteRequestMail $mail) => $mail->hasTo($this->owner->email));

    $html = (new WorkshopQuoteRequestMail($this->owned->quotes()->sole()->load('workshop.user')))->render();
    expect($html)->toContain('Frenos')->toContain('Seat Ibiza 2018')->toContain(route('workshops.mine'))
        ->and($html)->toContain('/correo/baja/'.$this->owner->id.'/presupuesto');
});

test('el taller que apaga los correos de presupuestos sigue viendo la petición en su panel', function () {
    $this->owner->setEmailPreference('presupuesto', false);

    actingAs($this->client)->post(route('quotes.store'), [
        'workshop_id' => $this->owned->id,
        'vehicle_id' => $this->vehicle->id,
        'work_type' => 'frenos',
        'message' => 'Hace ruido al frenar y quiero que lo miren.',
    ])->assertSessionHasNoErrors();

    expect(Notification::where('user_id', $this->owner->id)->count())->toBe(1);
    Mail::assertNotSent(WorkshopQuoteRequestMail::class);
});

test('al aprobar o rechazar una reclamación el taller recibe además el correo', function () {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('superadmin'));
    $unowned = Workshop::create(['user_id' => null, 'name' => 'Talleres del Barrio', 'is_verified' => true]);
    $claimant = User::factory()->create(['email' => 'dueno@talleres.test']);

    actingAs($claimant)->post(route('workshops.claim', $unowned), [
        'message' => 'Soy el dueño y regento el taller desde 2010.',
        'phone' => '600111222',
        'email' => 'dueno@talleres.example',
    ])->assertSessionHasNoErrors();
    $claim = WorkshopClaim::sole();
    Mail::fake();

    actingAs($admin)->put(route('admin.claims.approve', $claim), [])->assertSessionHasNoErrors();

    Mail::assertSent(WorkshopClaimResolvedMail::class, fn (WorkshopClaimResolvedMail $mail) => $mail->hasTo('dueno@talleres.test')
        && str_contains($mail->claimSubject, 'Talleres del Barrio'));
});

test('un trabajo apuntado en un taller con dueño le avisa en la app y por correo sin datos privados', function () {
    actingAs($this->client)->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos', 'title' => 'Cambio de discos', 'km_at_service' => 90000, 'service_date' => '2026-01-10',
        'workshop_id' => $this->owned->id, 'cost' => 250, 'notes' => 'NOTA-PRIVADA',
    ])->assertSessionHasNoErrors();

    expect(Notification::where('user_id', $this->owner->id)->sole()->title)->toBe('Un cliente te pide confirmar un trabajo');
    Mail::assertSent(WorkshopJobMail::class, fn (WorkshopJobMail $mail) => $mail->hasTo($this->owner->email)
        && ! $mail->quickAccess
        && $mail->confirmUrl === route('workshops.mine'));

    $entry = MaintenanceEntry::sole();
    $html = (new WorkshopJobMail($this->owned->name, $entry->title, 'Seat Ibiza 2018', '2026-01-10', 90000, route('workshops.mine')))->render();
    expect($html)->toContain('Cambio de discos')
        ->not->toContain('Cliente Privado')
        ->not->toContain($this->client->email)
        ->not->toContain('1234ABC')
        ->not->toContain('250')
        ->not->toContain('NOTA-PRIVADA');
});

test('a un taller del directorio sin dueño le llega un correo con enlace firmado y con caducidad para confirmar', function () {
    $directory = Workshop::create([
        'user_id' => null, 'name' => 'Taller del Directorio', 'email' => 'taller@directorio.test', 'is_verified' => true,
    ]);

    actingAs($this->client)->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos', 'title' => 'Cambio de discos', 'km_at_service' => 90000, 'service_date' => '2026-01-10',
        'workshop_id' => $directory->id, 'cost' => 250, 'notes' => 'NOTA-PRIVADA',
    ])->assertSessionHasNoErrors();

    expect(Notification::count())->toBe(0);
    Mail::assertSent(WorkshopJobMail::class, fn (WorkshopJobMail $mail) => $mail->hasTo('taller@directorio.test')
        && $mail->quickAccess
        && str_contains($mail->confirmUrl, '/taller/acceso/'.$directory->id)
        && str_contains($mail->confirmUrl, 'expires=')
        && str_contains($mail->confirmUrl, 'signature='));

    $link = URL::temporarySignedRoute('workshops.quick.show', now()->addDays(7), ['workshop' => $directory->id]);
    $html = (new WorkshopJobMail($directory->name, 'Cambio de discos', 'Seat Ibiza 2018', '2026-01-10', 90000, $link, true))->render();

    expect($html)->toContain('Cambio de discos')
        ->not->toContain('Cliente Privado')
        ->not->toContain($this->client->email)
        ->not->toContain('1234ABC')
        ->not->toContain('250')
        ->not->toContain('NOTA-PRIVADA');
});

test('un taller sin dueño y sin correo público no manda correo ni avisa a nadie', function () {
    $directory = Workshop::create(['user_id' => null, 'name' => 'Sin correo', 'is_verified' => true]);

    actingAs($this->client)->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos', 'title' => 'Cambio de discos', 'km_at_service' => 90000, 'service_date' => '2026-01-10',
        'workshop_id' => $directory->id,
    ])->assertSessionHasNoErrors();

    expect(Notification::count())->toBe(0);
    Mail::assertNothingSent();
});

test('el enlace firmado del taller abre sin cuenta, enseña solo lo justo y permite confirmar o rechazar', function () {
    $directory = Workshop::create([
        'user_id' => null, 'name' => 'Taller del Directorio', 'email' => 'taller@directorio.test', 'is_verified' => true,
    ]);

    actingAs($this->client)->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos', 'title' => 'Cambio de discos', 'km_at_service' => 90000, 'service_date' => '2026-01-10',
        'workshop_id' => $directory->id, 'cost' => 250, 'notes' => 'NOTA-PRIVADA',
    ])->assertSessionHasNoErrors();

    $entry = MaintenanceEntry::sole();
    $url = URL::temporarySignedRoute('workshops.quick.show', now()->addDays(7), ['workshop' => $directory->id]);

    auth()->logout();
    $this->get($url)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Workshop/QuickAccess')
            ->where('workshop.name', 'Taller del Directorio')
            ->has('entries', 1)
            ->where('entries.0.title', 'Cambio de discos')
            ->where('entries.0.vehicle', 'Seat Ibiza 2018')
            ->where('entries.0.km', 90000))
        ->assertDontSee('Cliente Privado')
        ->assertDontSee('1234ABC');

    $confirm = URL::temporarySignedRoute('workshops.quick.confirm', now()->addDays(7), [
        'workshop' => $directory->id, 'entry' => $entry->id, 'done' => 1,
    ]);
    $this->post($confirm)->assertRedirect();
    expect($entry->fresh()->is_verified)->toBeTrue()
        ->and($entry->fresh()->workshop_id)->toBe($directory->id);

    $other = $this->vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 91000, 'service_date' => '2026-01-11',
        'workshop_id' => $directory->id,
    ]);
    $reject = URL::temporarySignedRoute('workshops.quick.confirm', now()->addDays(7), [
        'workshop' => $directory->id, 'entry' => $other->id, 'done' => 0,
    ]);
    $this->post($reject)->assertRedirect();
    expect($other->fresh()->is_verified)->toBeFalse()
        ->and($other->fresh()->workshop_id)->toBeNull();
});

test('cuando el taller confirma o rechaza desde el enlace del correo el dueño del coche recibe su aviso en la app', function () {
    $directory = Workshop::create([
        'user_id' => null, 'name' => 'Taller del Directorio', 'email' => 'taller@directorio.test', 'is_verified' => true,
    ]);

    actingAs($this->client)->post(route('maintenance.store', $this->vehicle), [
        'type' => 'frenos', 'title' => 'Cambio de discos', 'km_at_service' => 90000, 'service_date' => '2026-01-10',
        'workshop_id' => $directory->id,
    ])->assertSessionHasNoErrors();

    $entry = MaintenanceEntry::sole();
    $confirm = URL::temporarySignedRoute('workshops.quick.confirm', now()->addDays(7), [
        'workshop' => $directory->id, 'entry' => $entry->id, 'done' => 1,
    ]);

    auth()->logout();
    $this->post($confirm)->assertRedirect();

    $aviso = Notification::sole();
    expect($aviso->user_id)->toBe($this->client->id)
        ->and($aviso->type)->toBe('taller')
        ->and($aviso->title)->toBe('Taller del Directorio ha confirmado un trabajo')
        ->and($aviso->body)->toBe('Cambio de discos')
        ->and($aviso->data['url'])->toBe(route('maintenance.vehicle.index', $this->vehicle->id, false));

    $other = $this->vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 91000, 'service_date' => '2026-01-11',
        'workshop_id' => $directory->id,
    ]);
    $reject = URL::temporarySignedRoute('workshops.quick.confirm', now()->addDays(7), [
        'workshop' => $directory->id, 'entry' => $other->id, 'done' => 0,
    ]);
    $this->post($reject)->assertRedirect();

    $rejected = Notification::latest('id')->first();
    expect(Notification::count())->toBe(2)
        ->and($rejected->title)->toBe('Taller del Directorio no reconoce un trabajo')
        ->and($rejected->body)->toBe('Aceite');
});

test('el enlace del correo deja de valer cuando la ficha del taller ya tiene dueño', function () {
    $directory = Workshop::create(['user_id' => $this->owner->id, 'name' => 'Taller con dueño', 'is_verified' => true]);
    $entry = $this->vehicle->maintenanceEntries()->create([
        'type' => 'frenos', 'title' => 'Discos', 'km_at_service' => 90000, 'service_date' => '2026-01-10',
        'workshop_id' => $directory->id,
    ]);

    $show = URL::temporarySignedRoute('workshops.quick.show', now()->addDays(7), ['workshop' => $directory->id]);
    $confirm = URL::temporarySignedRoute('workshops.quick.confirm', now()->addDays(7), [
        'workshop' => $directory->id, 'entry' => $entry->id, 'done' => 1,
    ]);

    auth()->logout();
    $this->get($show)->assertNotFound();
    $this->post($confirm)->assertNotFound();

    expect($entry->fresh()->is_verified)->toBeFalse()
        ->and($entry->fresh()->workshop_id)->toBe($directory->id)
        ->and(Notification::count())->toBe(0);
});

test('el enlace de acceso rápido caducado, manipulado o de otro taller no vale', function () {
    $directory = Workshop::create(['user_id' => null, 'name' => 'Taller del Directorio', 'is_verified' => true]);
    $other = Workshop::create(['user_id' => null, 'name' => 'Otro Taller', 'is_verified' => true]);
    $entry = $this->vehicle->maintenanceEntries()->create([
        'type' => 'frenos', 'title' => 'Discos', 'km_at_service' => 90000, 'service_date' => '2026-01-10',
        'workshop_id' => $directory->id,
    ]);

    $url = URL::temporarySignedRoute('workshops.quick.show', now()->addDays(7), ['workshop' => $directory->id]);
    $this->get($url)->assertOk();

    $this->get($url.'manipulado')->assertForbidden();

    $crossed = URL::temporarySignedRoute('workshops.quick.confirm', now()->addDays(7), [
        'workshop' => $other->id, 'entry' => $entry->id, 'done' => 1,
    ]);
    $this->post($crossed)->assertNotFound();
    expect($entry->fresh()->is_verified)->toBeFalse();

    $this->travel(8)->days();
    $this->get($url)->assertForbidden();
});

test('un trabajo ya confirmado o rechazado no se puede cambiar desde el enlace del correo', function () {
    $directory = Workshop::create([
        'user_id' => null, 'name' => 'Taller del Directorio', 'email' => 'taller@directorio.test', 'is_verified' => true,
    ]);
    $entry = $this->vehicle->maintenanceEntries()->create([
        'type' => 'frenos', 'title' => 'Discos', 'km_at_service' => 90000, 'service_date' => '2026-01-10',
        'workshop_id' => $directory->id,
    ]);

    $confirm = URL::temporarySignedRoute('workshops.quick.confirm', now()->addDays(7), [
        'workshop' => $directory->id, 'entry' => $entry->id, 'done' => 1,
    ]);
    $reject = URL::temporarySignedRoute('workshops.quick.confirm', now()->addDays(7), [
        'workshop' => $directory->id, 'entry' => $entry->id, 'done' => 0,
    ]);

    auth()->logout();
    $this->post($confirm)->assertRedirect();
    expect($entry->fresh()->is_verified)->toBeTrue()
        ->and($entry->fresh()->workshop_id)->toBe($directory->id);

    // Lo ya confirmado no se deshace ni se vuelve a confirmar.
    $this->post($reject)->assertNotFound();
    $this->post($confirm)->assertNotFound();
    expect($entry->fresh()->is_verified)->toBeTrue()
        ->and($entry->fresh()->workshop_id)->toBe($directory->id);

    // Lo ya rechazado no vuelve a confirmarse.
    $other = $this->vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 91000, 'service_date' => '2026-01-11',
        'workshop_id' => $directory->id,
    ]);
    $rejectOther = URL::temporarySignedRoute('workshops.quick.confirm', now()->addDays(7), [
        'workshop' => $directory->id, 'entry' => $other->id, 'done' => 0,
    ]);
    $confirmOther = URL::temporarySignedRoute('workshops.quick.confirm', now()->addDays(7), [
        'workshop' => $directory->id, 'entry' => $other->id, 'done' => 1,
    ]);
    $this->post($rejectOther)->assertRedirect();
    expect($other->fresh()->workshop_id)->toBeNull();

    $this->post($confirmOther)->assertNotFound();
    expect($other->fresh()->is_verified)->toBeFalse()
        ->and($other->fresh()->workshop_id)->toBeNull();
});
