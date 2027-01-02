<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopClaim;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Vehicle\Models\Vehicle;

function workshopRow(array $overrides = []): Workshop
{
    return Workshop::query()->create([
        'name' => 'Talleres Huelva Motor',
        'phone' => '+34 959 123 456',
        'lat' => 37.254,
        'lng' => -7.204,
        'is_verified' => true,
        ...$overrides,
    ]);
}

function reviewOn(Workshop $workshop, User $user): WorkshopReview
{
    return WorkshopReview::create([
        'workshop_id' => $workshop->id, 'user_id' => $user->id, 'rating' => 5, 'comment' => 'Muy bien',
    ]);
}

test('sin opciones hace una simulación y no toca nada', function () {
    $keeper = workshopRow(['user_id' => User::factory()->create()->id]);
    $dup = workshopRow(['phone' => '959123456']);
    $review = reviewOn($dup, User::factory()->create());

    $this->artisan('workshops:merge-duplicates')
        ->expectsOutputToContain('Se uniría')
        ->expectsOutputToContain('Simulación sin cambios')
        ->assertExitCode(0);

    expect(Workshop::count())->toBe(2)
        ->and($review->fresh()->workshop_id)->toBe($dup->id)
        ->and($keeper->fresh()->name)->toBe('Talleres Huelva Motor');
});

test('con --apply une opiniones, trabajos, presupuestos y reclamaciones en la ficha con dueño', function () {
    $owner = User::factory()->create();
    $keeper = workshopRow(['user_id' => $owner->id, 'address' => 'Calle Mayor 12', 'city' => 'Huelva']);
    $dup1 = workshopRow(['phone' => '959123456']);
    $dup2 = workshopRow(['name' => 'TALLERES HUELVA MOTOR', 'phone' => null, 'lat' => 37.2545, 'lng' => -7.2045]);

    $review = reviewOn($dup1, User::factory()->create());
    $quote = WorkshopQuote::create([
        'workshop_id' => $dup1->id, 'user_id' => $owner->id, 'work_type' => 'aceite',
        'message' => 'Presupuesto', 'vehicle_brand' => 'Seat', 'vehicle_model' => 'León',
    ]);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($owner))->create();
    $entry = MaintenanceEntry::create([
        'vehicle_id' => $vehicle->id, 'workshop_id' => $dup2->id, 'type' => 'aceite', 'title' => 'Aceite',
        'service_date' => '2026-06-01', 'km_at_service' => 1000,
    ]);
    $claim = WorkshopClaim::create([
        'workshop_id' => $dup2->id, 'user_id' => $owner->id, 'message' => 'Soy el dueño', 'phone' => '600000000',
    ]);

    $this->artisan('workshops:merge-duplicates', ['--apply' => true])
        ->expectsOutputToContain('Se ha unido')
        ->expectsOutputToContain('Fichas duplicadas unidas: 1.')
        ->assertExitCode(0);

    expect(Workshop::count())->toBe(1)
        ->and($keeper->fresh()->user_id)->toBe($owner->id)
        ->and($review->fresh()->workshop_id)->toBe($keeper->id)
        ->and($quote->fresh()->workshop_id)->toBe($keeper->id)
        ->and($entry->fresh()->workshop_id)->toBe($keeper->id)
        ->and($claim->fresh()->workshop_id)->toBe($keeper->id);
});

test('entre dos sin dueño se queda la que más datos tiene y no une talleres distintos', function () {
    $poor = workshopRow();
    $rich = workshopRow([
        'address' => 'Calle Mayor 12', 'city' => 'Huelva', 'province' => 'Huelva',
        'email' => 'hola@talleres.es', 'website' => 'https://talleres.es', 'description' => 'Taller de barrio',
    ]);
    reviewOn($rich, User::factory()->create());
    $differentPhone = workshopRow(['phone' => '959 999 999', 'lat' => 37.30, 'lng' => -7.25]);
    $farAway = workshopRow(['phone' => null, 'lat' => 38.10, 'lng' => -6.90]);

    $this->artisan('workshops:merge-duplicates', ['--apply' => true])
        ->expectsOutputToContain('Fichas duplicadas unidas: 1.')
        ->assertExitCode(0);

    expect(Workshop::pluck('id')->sort()->values()->all())->toBe(collect([$rich->id, $differentPhone->id, $farAway->id])->sort()->values()->all())
        ->and(Workshop::find($poor->id))->toBeNull();
});

test('dos reclamaciones pendientes del mismo usuario se quedan en una', function () {
    $claimant = User::factory()->create();
    $other = User::factory()->create();
    $keeper = workshopRow(['user_id' => User::factory()->create()->id]);
    $dup = workshopRow(['phone' => '959123456']);

    WorkshopClaim::create(['workshop_id' => $keeper->id, 'user_id' => $claimant->id, 'message' => 'Mía', 'phone' => '600000001']);
    WorkshopClaim::create(['workshop_id' => $dup->id, 'user_id' => $claimant->id, 'message' => 'Mía otra vez', 'phone' => '600000001']);
    WorkshopClaim::create(['workshop_id' => $dup->id, 'user_id' => $other->id, 'message' => 'Del otro', 'phone' => '600000002']);

    $this->artisan('workshops:merge-duplicates', ['--apply' => true])->assertExitCode(0);

    expect(Workshop::count())->toBe(1)
        ->and(WorkshopClaim::where('workshop_id', $keeper->id)->count())->toBe(2)
        ->and(WorkshopClaim::where('workshop_id', $keeper->id)->where('user_id', $claimant->id)->count())->toBe(1)
        ->and(WorkshopClaim::where('workshop_id', $keeper->id)->where('user_id', $other->id)->count())->toBe(1);
});

test('si el mismo usuario opinó en las dos fichas conserva la más reciente y recalcula media y recuento', function () {
    $reviewer = User::factory()->create();
    $otherReviewer = User::factory()->create();
    $keeper = workshopRow(['user_id' => User::factory()->create()->id]);
    $dup = workshopRow(['phone' => '959123456']);

    $this->travelTo('2026-05-01');
    $old = reviewOn($keeper, $reviewer);
    $old->update(['rating' => 2]);

    $this->travelTo('2026-06-01');
    $new = reviewOn($dup, $reviewer);
    $new->update(['rating' => 5]);
    reviewOn($dup, $otherReviewer)->update(['rating' => 3]);

    $this->artisan('workshops:merge-duplicates', ['--apply' => true])->assertExitCode(0);

    expect(Workshop::count())->toBe(1)
        ->and(WorkshopReview::where('workshop_id', $keeper->id)->count())->toBe(2)
        ->and(WorkshopReview::find($old->id))->toBeNull()
        ->and(WorkshopReview::find($new->id)->workshop_id)->toBe($keeper->id)
        ->and($keeper->fresh()->rating)->toBe(4);

    $this->get(route('workshops.public.show', $keeper))
        ->assertInertia(fn ($page) => $page
            ->where('workshop.rating', 4)
            ->where('workshop.reviews_count', 2));
});

test('no une dos fichas con dueños distintos y las lista para revisar a mano', function () {
    $ownerA = User::factory()->create(['name' => 'Ana García']);
    $ownerB = User::factory()->create(['name' => 'Luis Pérez']);
    $first = workshopRow(['user_id' => $ownerA->id]);
    $second = workshopRow(['user_id' => $ownerB->id, 'phone' => '959123456']);

    $this->artisan('workshops:merge-duplicates', ['--apply' => true])
        ->expectsOutputToContain('Revisar a mano')
        ->assertExitCode(0);

    expect(Workshop::pluck('id')->sort()->values()->all())->toBe(collect([$first->id, $second->id])->sort()->values()->all());
});

test('no hace nada si no hay duplicados y rechaza opciones contradictorias', function () {
    workshopRow();
    workshopRow(['name' => 'Taller Distinto']);

    $this->artisan('workshops:merge-duplicates')
        ->expectsOutputToContain('No hay talleres duplicados.')
        ->assertExitCode(0);

    $this->artisan('workshops:merge-duplicates', ['--apply' => true, '--dry-run' => true])
        ->expectsOutputToContain('Elige una sola opción')
        ->assertExitCode(1);

    expect(Workshop::count())->toBe(2);
});
