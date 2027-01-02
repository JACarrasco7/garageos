<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Trips\Models\Meetup;

use function Pest\Laravel\actingAs;

function g20MeetupData(array $overrides = []): array
{
    return [
        'title' => 'Desayuno y ruta',
        'description' => 'Salida a las 9.',
        'place' => 'Plaza Alta',
        'city' => 'Aracena',
        'starts_at' => now()->addWeek()->format('Y-m-d H:i'),
        'max_attendees' => 2,
        ...$overrides,
    ];
}

test('G20: al llenarse hay lista de espera y al borrarse alguien entra el primero con aviso', function () {
    $owner = User::factory()->create();
    $first = User::factory()->create(['name' => 'Primera Espera']);
    $second = User::factory()->create(['name' => 'Segundo Espera']);
    $third = User::factory()->create();

    actingAs($owner)->post(route('trips.meetups.store'), g20MeetupData())->assertSessionHasNoErrors();
    $meetup = Meetup::sole();

    actingAs($third)->post(route('trips.meetups.attend', $meetup))->assertSessionHas('success');
    expect($meetup->attendees()->count())->toBe(2);

    actingAs($first)->post(route('trips.meetups.attend', $meetup))
        ->assertSessionHas('success', 'La quedada está completa. Te hemos apuntado a la lista de espera y te avisamos si queda libre.');
    actingAs($second)->post(route('trips.meetups.attend', $meetup))->assertSessionHas('success');

    expect($meetup->attendees()->count())->toBe(2)
        ->and($meetup->waitlist()->count())->toBe(2)
        ->and(Notification::where('type', 'quedada')->count())->toBe(0);

    actingAs($first)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page
            ->where('meetup.waitlisted', true)
            ->where('meetup.waitlist_position', 1)
            ->where('meetup.waitlist_count', 2));

    actingAs($second)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page
            ->where('meetup.waitlisted', true)
            ->where('meetup.waitlist_position', 2)
            ->where('meetup.waitlist_count', 2));

    actingAs($third)->delete(route('trips.meetups.leave', $meetup))->assertSessionHas('success');

    $meetup->refresh();
    expect($meetup->attendees()->pluck('users.id')->all())->toContain($owner->id)->toContain($first->id)
        ->and($meetup->attendees()->count())->toBe(2)
        ->and($meetup->waitlist()->count())->toBe(1)
        ->and($meetup->waitlist()->pluck('users.id')->all())->toBe([$second->id]);

    $notice = Notification::where('user_id', $first->id)->where('type', 'quedada')->sole();
    expect($notice->title)->toBe('Se ha liberado una plaza en una quedada')
        ->and($notice->body)->toBe('Desayuno y ruta');

    actingAs($second)->delete(route('trips.meetups.leave', $meetup))
        ->assertSessionHas('success', 'Ya no estás en la lista de espera.');
    expect($meetup->waitlist()->count())->toBe(0);
});

test('G20: en la lista de espera no entra quien tiene bloqueado al organizador', function () {
    $owner = User::factory()->create();
    $going = User::factory()->create();
    $blocked = User::factory()->create();
    $eligible = User::factory()->create();

    actingAs($owner)->post(route('trips.meetups.store'), g20MeetupData())->assertSessionHasNoErrors();
    $meetup = Meetup::sole();

    actingAs($going)->post(route('trips.meetups.attend', $meetup))->assertSessionHas('success');
    actingAs($blocked)->post(route('trips.meetups.attend', $meetup))->assertSessionHas('success');
    actingAs($eligible)->post(route('trips.meetups.attend', $meetup))->assertSessionHas('success');

    actingAs($owner)->post(route('profile.block', $blocked))->assertSessionHas('success');

    actingAs($blocked)->post(route('trips.meetups.attend', $meetup))->assertSessionHas('error');

    actingAs($going)->delete(route('trips.meetups.leave', $meetup))->assertSessionHas('success');

    expect($meetup->attendees()->pluck('users.id')->all())->toContain($eligible->id)
        ->and($meetup->waitlist()->pluck('users.id')->all())->toBe([$blocked->id]);
});

test('G20: una quedada pasada o cancelada no se edita', function () {
    $owner = User::factory()->create();

    $past = Meetup::create([
        'user_id' => $owner->id,
        'title' => 'Quedada pasada',
        'description' => 'Ya pasó.',
        'place' => 'Plaza',
        'city' => 'Huelva',
        'starts_at' => now()->subDay(),
    ]);
    $cancelled = Meetup::create([
        'user_id' => $owner->id,
        'title' => 'Quedada cancelada',
        'description' => 'Cancelada.',
        'place' => 'Plaza',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek(),
        'cancelled_at' => now(),
    ]);
    $future = Meetup::create([
        'user_id' => $owner->id,
        'title' => 'Quedada futura',
        'description' => 'A tiempo.',
        'place' => 'Plaza',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek(),
    ]);

    actingAs($owner)->get(route('trips.meetups.edit', $past))->assertForbidden();
    actingAs($owner)->put(route('trips.meetups.update', $past), g20MeetupData(['title' => 'Cambiada']))->assertForbidden();
    actingAs($owner)->get(route('trips.meetups.edit', $cancelled))->assertForbidden();
    actingAs($owner)->put(route('trips.meetups.update', $cancelled), g20MeetupData(['title' => 'Cambiada']))->assertForbidden();
    actingAs($owner)->get(route('trips.meetups.edit', $future))->assertOk();

    expect($past->fresh()->title)->toBe('Quedada pasada')
        ->and($cancelled->fresh()->title)->toBe('Quedada cancelada');
});
