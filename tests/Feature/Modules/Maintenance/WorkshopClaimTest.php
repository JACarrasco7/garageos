<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopClaim;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Vehicle\Models\Vehicle;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('superadmin'));
    $this->user = User::factory()->create();
    $this->unowned = Workshop::create([
        'user_id' => null,
        'name' => 'Talleres del Barrio',
        'address' => 'Calle Nueva 12',
        'city' => 'Sevilla',
        'phone' => '954000000',
        'is_verified' => true,
    ]);
    $this->claimData = [
        'message' => 'Soy el dueño y regento el taller desde 2010.',
        'phone' => '600111222',
        'email' => 'dueno@talleres.example',
    ];
});

test('reclamar una ficha sin dueño la deja pendiente y el admin la aprueba', function () {
    actingAs($this->user)->post(route('workshops.claim', $this->unowned), $this->claimData)->assertSessionHasNoErrors();

    $claim = WorkshopClaim::sole();
    expect($claim->status)->toBe(WorkshopClaim::STATUS_PENDING)
        ->and($claim->workshop_id)->toBe($this->unowned->id)
        ->and($claim->user_id)->toBe($this->user->id)
        ->and($claim->phone)->toBe('600111222')
        ->and($this->unowned->fresh()->user_id)->toBeNull();

    actingAs($this->user)->get(route('workshops.public.show', $this->unowned))
        ->assertInertia(fn ($page) => $page
            ->where('workshop.is_unowned', true)
            ->where('canClaim', false)
            ->where('myClaim.status', WorkshopClaim::STATUS_PENDING));

    actingAs($this->admin)->get(route('admin.dashboard'))
        ->assertInertia(fn ($page) => $page
            ->has('pendingClaims', 1)
            ->where('pendingClaims.0.workshop.name', 'Talleres del Barrio')
            ->where('pendingClaims.0.claimant.email', $this->user->email)
            ->where('pendingClaims.0.phone', '600111222'));

    actingAs($this->admin)->put(route('admin.claims.approve', $claim), [])->assertSessionHasNoErrors();

    expect($claim->fresh()->status)->toBe(WorkshopClaim::STATUS_APPROVED)
        ->and($claim->fresh()->reviewed_by)->toBe($this->admin->id)
        ->and($claim->fresh()->reviewed_at)->not->toBeNull()
        ->and($this->unowned->fresh()->user_id)->toBe($this->user->id);

    $notification = Notification::where('user_id', $this->user->id)->where('type', 'taller')->sole();
    expect($notification->title)->toBe('Ya gestionas Talleres del Barrio');

    actingAs($this->user->fresh())->get(route('workshops.mine'))
        ->assertInertia(fn ($page) => $page->where('workshop.id', $this->unowned->id));
    actingAs($this->admin)->get(route('admin.dashboard'))->assertInertia(fn ($page) => $page->has('pendingClaims', 0));
});

test('al aprobar, el reclamante gestiona la ficha y responde las opiniones', function () {
    $client = User::factory()->create();
    actingAs($client)->post(route('workshops.review', $this->unowned), ['rating' => 4, 'comment' => 'Bien']);
    $review = WorkshopReview::sole();

    actingAs($this->user)->post(route('workshops.claim', $this->unowned), $this->claimData)->assertSessionHasNoErrors();
    actingAs($this->user)->put(route('workshops.reviews.reply', [$this->unowned, $review]), ['reply' => 'Antes no'])->assertForbidden();
    $this->put(route('workshops.profile', $this->unowned), ['services' => 'Frenos'])->assertForbidden();

    actingAs($this->admin)->put(route('admin.claims.approve', WorkshopClaim::sole()), [])->assertSessionHasNoErrors();

    actingAs($this->user)->put(route('workshops.reviews.reply', [$this->unowned, $review]), ['reply' => 'Gracias por venir'])->assertSessionHasNoErrors();
    $this->put(route('workshops.profile', $this->unowned), ['services' => 'Frenos'])->assertSessionHasNoErrors();

    expect($review->fresh()->reply)->toBe('Gracias por venir')
        ->and($this->unowned->fresh()->services)->toBe(['Frenos']);
});

test('el admin rechaza la reclamación, avisa al reclamante y la ficha sigue sin dueño', function () {
    actingAs($this->user)->post(route('workshops.claim', $this->unowned), $this->claimData);
    $claim = WorkshopClaim::sole();

    actingAs($this->admin)->put(route('admin.claims.reject', $claim), [])->assertSessionHasNoErrors();

    expect($claim->fresh()->status)->toBe(WorkshopClaim::STATUS_REJECTED)
        ->and($claim->fresh()->reviewed_by)->toBe($this->admin->id)
        ->and($this->unowned->fresh()->user_id)->toBeNull();
    expect(Notification::where('user_id', $this->user->id)->where('type', 'taller')->sole()->title)
        ->toBe('No hemos aprobado tu reclamación de Talleres del Barrio');

    actingAs($this->user)->get(route('workshops.public.show', $this->unowned))
        ->assertInertia(fn ($page) => $page
            ->where('workshop.is_unowned', true)
            ->where('canClaim', true)
            ->where('myClaim.status', WorkshopClaim::STATUS_REJECTED));

    $this->post(route('workshops.claim', $this->unowned), $this->claimData)->assertSessionHasNoErrors();
    expect(WorkshopClaim::pending()->count())->toBe(1);
});

test('solo hay una reclamación pendiente por usuario y taller y los datos son obligatorios', function () {
    actingAs($this->user)->post(route('workshops.claim', $this->unowned), [
        'message' => 'corto', 'phone' => '', 'email' => 'no-es-correo',
    ])->assertSessionHasErrors(['message', 'phone', 'email']);
    expect(WorkshopClaim::count())->toBe(0);

    actingAs($this->user)->post(route('workshops.claim', $this->unowned), $this->claimData)->assertSessionHasNoErrors();
    actingAs($this->user)->post(route('workshops.claim', $this->unowned), $this->claimData)->assertSessionHasErrors('claim');
    expect(WorkshopClaim::count())->toBe(1);

    $other = User::factory()->create();
    actingAs($other)->post(route('workshops.claim', $this->unowned), $this->claimData)->assertSessionHasNoErrors();
    expect(WorkshopClaim::pending()->count())->toBe(2);
});

test('no se reclama una ficha con dueño, sin cuenta ni teniendo ya un taller', function () {
    $owner = User::factory()->create();
    $owned = Workshop::create(['user_id' => $owner->id, 'name' => 'Con dueño', 'is_verified' => true]);

    actingAs($this->user)->post(route('workshops.claim', $owned), $this->claimData)->assertForbidden();

    auth()->logout();
    $this->post(route('workshops.claim', $this->unowned), $this->claimData)->assertRedirect(route('login'));

    $alreadyOwner = User::factory()->create();
    Workshop::create(['user_id' => $alreadyOwner->id, 'name' => 'Mío', 'is_verified' => true]);
    actingAs($alreadyOwner)->post(route('workshops.claim', $this->unowned), $this->claimData)->assertForbidden();

    expect(WorkshopClaim::count())->toBe(0);
});

test('solo el superadmin aprueba o rechaza reclamaciones', function () {
    actingAs($this->user)->post(route('workshops.claim', $this->unowned), $this->claimData);
    $claim = WorkshopClaim::sole();

    actingAs($this->user)->put(route('admin.claims.approve', $claim), [])->assertForbidden();
    $this->put(route('admin.claims.reject', $claim), [])->assertForbidden();

    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    actingAs($admin)->put(route('admin.claims.approve', $claim), [])->assertForbidden();

    expect($claim->fresh()->status)->toBe(WorkshopClaim::STATUS_PENDING)
        ->and($this->unowned->fresh()->user_id)->toBeNull();
});

test('una ficha sin dueño sin publicar no se enseña a invitados ni se puede reclamar', function () {
    $draft = Workshop::create(['user_id' => null, 'name' => 'Borrador', 'is_verified' => false]);

    auth()->logout();
    $this->get(route('workshops.public.show', $draft))->assertNotFound();
    actingAs($this->user)->post(route('workshops.claim', $draft), $this->claimData)->assertNotFound();

    expect(WorkshopClaim::count())->toBe(0);
});

test('una reclamación resuelta no se vuelve a resolver', function () {
    actingAs($this->user)->post(route('workshops.claim', $this->unowned), $this->claimData);
    $claim = WorkshopClaim::sole();
    actingAs($this->admin)->put(route('admin.claims.reject', $claim), [])->assertSessionHasNoErrors();

    actingAs($this->admin)->put(route('admin.claims.approve', $claim), [])->assertSessionHasErrors('claim');
    $this->put(route('admin.claims.reject', $claim), [])->assertSessionHasErrors('claim');

    expect($this->unowned->fresh()->user_id)->toBeNull();
});

test('al aprobar una reclamación se cierran las demás pendientes de esa ficha', function () {
    $other = User::factory()->create();
    actingAs($this->user)->post(route('workshops.claim', $this->unowned), $this->claimData);
    actingAs($other)->post(route('workshops.claim', $this->unowned), $this->claimData);
    [$first, $second] = WorkshopClaim::oldest()->get()->all();

    actingAs($this->admin)->put(route('admin.claims.approve', $first), [])->assertSessionHasNoErrors();

    expect($first->fresh()->status)->toBe(WorkshopClaim::STATUS_APPROVED)
        ->and($second->fresh()->status)->toBe(WorkshopClaim::STATUS_REJECTED)
        ->and($second->fresh()->reviewed_by)->toBe($this->admin->id)
        ->and($this->unowned->fresh()->user_id)->toBe($this->user->id)
        ->and(Notification::where('user_id', $other->id)->count())->toBe(1);
});

test('no se aprueba si el reclamante ya gestiona otro taller ni si la ficha ya tiene dueño', function () {
    actingAs($this->user)->post(route('workshops.claim', $this->unowned), $this->claimData);
    $claim = WorkshopClaim::sole();

    $mine = Workshop::create(['user_id' => $this->user->id, 'name' => 'Otro mío', 'is_verified' => true]);
    actingAs($this->admin)->put(route('admin.claims.approve', $claim), [])->assertSessionHasErrors('claim');
    expect($this->unowned->fresh()->user_id)->toBeNull()
        ->and($claim->fresh()->status)->toBe(WorkshopClaim::STATUS_PENDING);

    $mine->delete();
    $this->unowned->update(['user_id' => User::factory()->create()->id]);
    actingAs($this->admin)->put(route('admin.claims.approve', $claim), [])->assertSessionHasErrors('claim');
    expect($claim->fresh()->status)->toBe(WorkshopClaim::STATUS_PENDING);
});

test('apuntar un trabajo en una ficha sin dueño no avisa a nadie', function () {
    $client = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($client))->create(['share_history' => true, 'current_km' => 50000]);

    actingAs($client)->post(route('maintenance.store', $vehicle), [
        'type' => 'frenos', 'title' => 'Discos', 'km_at_service' => 60000, 'service_date' => '2026-01-10',
        'workshop_id' => $this->unowned->id,
    ])->assertSessionHasNoErrors();

    expect(MaintenanceEntry::sole()->workshop_id)->toBe($this->unowned->id)
        ->and(Notification::count())->toBe(0);
});
