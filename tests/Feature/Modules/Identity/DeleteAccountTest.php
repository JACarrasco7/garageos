<?php

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Marketplace\Models\SaleReport;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->user = User::factory()->create();
    $this->garage = Garage::factory()->create(['user_id' => $this->user->id]);
    $this->vehicle = Vehicle::factory()->create(['garage_id' => $this->garage->id]);

    $this->documentPath = "documents/{$this->vehicle->id}/factura.pdf";
    Storage::disk('local')->put($this->documentPath, 'documento');
    $this->document = Document::create([
        'vehicle_id' => $this->vehicle->id,
        'type' => 'factura',
        'title' => 'Factura',
        'file_path' => $this->documentPath,
        'file_size' => 9,
        'mime_type' => 'application/pdf',
    ]);
    $this->maintenance = MaintenanceEntry::create([
        'vehicle_id' => $this->vehicle->id,
        'document_id' => $this->document->id,
        'type' => 'aceite',
        'title' => 'Cambio de aceite',
        'km_at_service' => 1000,
        'service_date' => now()->toDateString(),
    ]);

    $this->issuePhotoPath = "issues/{$this->vehicle->id}/ruido.jpg";
    Storage::disk('local')->put($this->issuePhotoPath, 'foto');
    $this->issue = VehicleIssue::create([
        'vehicle_id' => $this->vehicle->id,
        'title' => 'Ruido al frenar',
        'reported_date' => '2026-01-01',
        'km' => 1000,
        'photo_path' => $this->issuePhotoPath,
    ]);

    $this->photoPath = "vehicles/{$this->vehicle->id}/photos/foto.jpg";
    $this->thumbPath = "vehicles/{$this->vehicle->id}/photos/foto-thumb.jpg";
    $this->photo = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'file_path' => $this->photoPath,
    ]);
    Storage::disk('public')->put($this->photoPath, 'foto');
    Storage::disk('public')->put($this->thumbPath, 'miniatura');

    $this->exportPath = "exports/user-data-{$this->user->id}-".now()->format('Y-m-d').'.zip';
    Storage::disk('local')->put($this->exportPath, 'excel');
});

it('no borra nada si la contraseña es incorrecta', function () {
    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'incorrecta'])
        ->assertSessionHasErrors('current_password');

    expect(User::find($this->user->id))->not->toBeNull();
    expect(Vehicle::find($this->vehicle->id))->not->toBeNull();
    Storage::disk('local')->assertExists($this->documentPath);
    Storage::disk('public')->assertExists($this->photoPath);
});

it('exige la contraseña actual', function () {
    actingAs($this->user)
        ->delete(route('account.delete'))
        ->assertSessionHasErrors('current_password');

    expect(User::find($this->user->id))->not->toBeNull();
});

it('borra usuario, coches y ficheros sin tocar los de otro usuario', function () {
    $otherUser = User::factory()->create();
    $otherGarage = Garage::factory()->create(['user_id' => $otherUser->id]);
    $otherVehicle = Vehicle::factory()->create(['garage_id' => $otherGarage->id]);
    $otherDocumentPath = "documents/{$otherVehicle->id}/factura.pdf";
    Storage::disk('local')->put($otherDocumentPath, 'ajeno');
    $otherDocument = Document::create([
        'vehicle_id' => $otherVehicle->id,
        'type' => 'factura',
        'title' => 'Ajena',
        'file_path' => $otherDocumentPath,
        'file_size' => 5,
        'mime_type' => 'application/pdf',
    ]);
    $otherIssuePhotoPath = "issues/{$otherVehicle->id}/ajena.jpg";
    Storage::disk('local')->put($otherIssuePhotoPath, 'ajena');
    $otherIssue = VehicleIssue::create([
        'vehicle_id' => $otherVehicle->id,
        'title' => 'Avería ajena',
        'reported_date' => '2026-01-01',
        'km' => 1000,
        'photo_path' => $otherIssuePhotoPath,
    ]);
    $otherPhotoPath = "vehicles/{$otherVehicle->id}/photos/ajena.jpg";
    $otherPhoto = VehiclePhoto::factory()->create([
        'vehicle_id' => $otherVehicle->id,
        'file_path' => $otherPhotoPath,
    ]);
    Storage::disk('public')->put($otherPhotoPath, 'ajena');
    $otherExportPath = "exports/user-data-{$otherUser->id}-".now()->format('Y-m-d').'.zip';
    Storage::disk('local')->put($otherExportPath, 'excel ajeno');

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    $this->assertGuest();

    expect(User::find($this->user->id))->toBeNull();
    expect(Vehicle::find($this->vehicle->id))->toBeNull();
    expect(Document::find($this->document->id))->toBeNull();
    expect(MaintenanceEntry::find($this->maintenance->id))->toBeNull();
    expect(VehicleIssue::find($this->issue->id))->toBeNull();
    expect(VehiclePhoto::find($this->photo->id))->toBeNull();

    Storage::disk('local')->assertMissing($this->documentPath);
    Storage::disk('local')->assertMissing($this->issuePhotoPath);
    Storage::disk('local')->assertMissing($this->exportPath);
    Storage::disk('public')->assertMissing($this->photoPath);
    Storage::disk('public')->assertMissing($this->thumbPath);

    expect(User::find($otherUser->id))->not->toBeNull();
    expect(Vehicle::find($otherVehicle->id))->not->toBeNull();
    expect(VehicleIssue::find($otherIssue->id))->not->toBeNull();
    Storage::disk('local')->assertExists($otherIssuePhotoPath);
    expect(Document::find($otherDocument->id))->not->toBeNull();
    expect(VehiclePhoto::find($otherPhoto->id))->not->toBeNull();
    Storage::disk('local')->assertExists($otherDocumentPath);
    Storage::disk('local')->assertExists($otherExportPath);
    Storage::disk('public')->assertExists($otherPhotoPath);
});

it('no borra la cuenta si tiene una suscripción de pago activa', function () {
    $this->user->subscriptions()->create([
        'type' => 'default',
        'stripe_id' => 'sub_activa',
        'stripe_status' => 'active',
        'stripe_price' => 'price_pro',
    ]);

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertSessionHasErrors('subscription');

    expect(User::find($this->user->id))->not->toBeNull();
    expect(Vehicle::find($this->vehicle->id))->not->toBeNull();
    $this->assertAuthenticatedAs($this->user);
    Storage::disk('local')->assertExists($this->documentPath);
});

it('al borrar la cuenta borra las fotos de sus rutas', function () {
    $trip = TripRoute::create([
        'user_id' => $this->user->id,
        'title' => 'Ruta con fotos',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    Storage::disk('local')->put('forum/ruta.jpg', 'foto');
    $photo = $trip->photos()->create(['file_path' => 'forum/ruta.jpg', 'user_id' => $this->user->id]);

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    expect(ForumPhoto::find($photo->id))->toBeNull();
    Storage::disk('local')->assertMissing('forum/ruta.jpg');
});

it('flujo completo: al borrar la cuenta no quedan coches, fotos ni rutas y el foro dice Cuenta borrada', function () {
    $other = User::factory()->create(['name' => 'Otra Persona']);

    $route = TripRoute::create([
        'user_id' => $this->user->id,
        'title' => 'Ruta propia',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    Storage::disk('local')->put('forum/ruta-propia.jpg', 'foto');
    $routePhoto = $route->photos()->create(['file_path' => 'forum/ruta-propia.jpg', 'user_id' => $this->user->id]);

    $otherRoute = TripRoute::create([
        'user_id' => $other->id,
        'title' => 'Ruta ajena',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    Storage::disk('local')->put('forum/ruta-ajena.jpg', 'foto');
    $otherRoutePhoto = $otherRoute->photos()->create(['file_path' => 'forum/ruta-ajena.jpg', 'user_id' => $other->id]);

    $meetup = Meetup::create([
        'user_id' => $this->user->id,
        'title' => 'Quedada propia',
        'description' => 'Salida de prueba',
        'place' => 'Plaza',
        'city' => 'Huelva',
        'starts_at' => now()->subDay(),
    ]);
    $meetup->attendees()->attach([$this->user->id, $other->id]);
    Storage::disk('local')->put('forum/quedada-ajena.jpg', 'foto');
    $otherAttendeePhoto = $meetup->photos()->create(['file_path' => 'forum/quedada-ajena.jpg', 'user_id' => $other->id]);

    $topic = ForumTopic::create([
        'user_id' => $this->user->id,
        'category' => 'general',
        'title' => 'Tema propio',
        'body' => 'Texto que se queda sin nombre',
        'last_activity_at' => now(),
    ]);
    $reply = $topic->replies()->create(['user_id' => $this->user->id, 'body' => 'Respuesta propia']);

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    $this->assertGuest();
    expect(User::find($this->user->id))->toBeNull()
        ->and(Vehicle::find($this->vehicle->id))->toBeNull()
        ->and(TripRoute::find($route->id))->toBeNull()
        ->and(Meetup::find($meetup->id))->toBeNull()
        ->and(ForumPhoto::find($routePhoto->id))->toBeNull()
        ->and(ForumPhoto::find($otherAttendeePhoto->id))->toBeNull()
        ->and(ForumTopic::find($topic->id))->not->toBeNull()
        ->and(ForumTopic::find($topic->id)->user_id)->toBeNull()
        ->and($reply->fresh()->user_id)->toBeNull()
        ->and(TripRoute::find($otherRoute->id))->not->toBeNull()
        ->and(ForumPhoto::find($otherRoutePhoto->id))->not->toBeNull();
    Storage::disk('local')->assertMissing(['forum/ruta-propia.jpg', 'forum/quedada-ajena.jpg']);
    Storage::disk('local')->assertExists('forum/ruta-ajena.jpg');

    actingAs($other)->get(route('community.show', $topic->fresh()))
        ->assertInertia(fn ($page) => $page->where('topic.author', 'Cuenta borrada'))
        ->assertDontSee($this->user->name);
});

it('al borrar la cuenta borra sus seguimientos en los dos sentidos sin tocar los ajenos', function () {
    $followed = User::factory()->create();
    $follower = User::factory()->create();
    $unrelatedA = User::factory()->create();
    $unrelatedB = User::factory()->create();

    UserFollow::create(['follower_id' => $this->user->id, 'followed_id' => $followed->id]);
    UserFollow::create(['follower_id' => $follower->id, 'followed_id' => $this->user->id]);
    UserFollow::create(['follower_id' => $unrelatedA->id, 'followed_id' => $unrelatedB->id]);

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    expect(UserFollow::where('follower_id', $this->user->id)->orWhere('followed_id', $this->user->id)->count())->toBe(0)
        ->and(UserFollow::where('follower_id', $unrelatedA->id)->where('followed_id', $unrelatedB->id)->exists())->toBeTrue();
    expect(User::find($followed->id))->not->toBeNull()
        ->and(User::find($follower->id))->not->toBeNull();
});

it('retira del directorio el taller propio y vacía sus datos de contacto al borrar la cuenta', function () {
    $workshop = Workshop::create([
        'user_id' => $this->user->id,
        'name' => 'Talleres Pepe',
        'address' => 'Calle 1',
        'city' => 'Huelva',
        'province' => 'Huelva',
        'phone' => '600111222',
        'email' => 'pepe@example.test',
        'website' => 'https://pepe.test',
        'description' => 'Descripción del taller',
        'is_verified' => true,
    ]);

    $client = User::factory()->create();
    $clientVehicle = Vehicle::factory()->for(Garage::factory()->for($client))->create();
    $entry = MaintenanceEntry::create([
        'vehicle_id' => $clientVehicle->id,
        'workshop_id' => $workshop->id,
        'type' => 'aceite',
        'title' => 'Cambio de aceite',
        'km_at_service' => 1000,
        'service_date' => '2026-01-01',
        'is_verified' => true,
    ]);

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    $workshop->refresh();

    expect($workshop->user_id)->toBeNull()
        ->and($workshop->is_verified)->toBeFalse()
        ->and($workshop->phone)->toBeNull()
        ->and($workshop->email)->toBeNull()
        ->and($workshop->website)->toBeNull()
        ->and($workshop->description)->toBeNull()
        ->and(MaintenanceEntry::find($entry->id))->not->toBeNull()
        ->and($entry->fresh()->workshop_id)->toBe($workshop->id)
        ->and($entry->fresh()->is_verified)->toBeTrue();
});

it('devuelve el taller de OpenStreetMap a sus datos públicos sin lo que añadió el dueño', function () {
    $workshop = Workshop::create([
        'user_id' => $this->user->id,
        'source' => Workshop::SOURCE_OSM,
        'source_id' => 'node/3935973227',
        'name' => 'Nombre cambiado por el dueño',
        'address' => 'Calle cambiada',
        'city' => 'Sevilla',
        'province' => 'Sevilla',
        'lat' => 37.1,
        'lng' => -6.1,
        'phone' => '600000000',
        'email' => 'cambiado@example.test',
        'website' => 'https://cambiado.test',
        'opening_hours' => 'Lunes de 9 a 10',
        'description' => 'Lo que añadió el dueño',
        'logo' => 'logos/taller.png',
        'services' => ['Frenos'],
        'brands' => ['Seat'],
        'is_verified' => true,
    ]);

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    $workshop->refresh();

    expect($workshop->user_id)->toBeNull()
        ->and($workshop->source)->toBe(Workshop::SOURCE_OSM)
        ->and($workshop->source_id)->toBe('node/3935973227')
        ->and($workshop->is_verified)->toBeTrue()
        ->and($workshop->name)->toBe('Talleres y Recambios Fernández')
        ->and($workshop->address)->toBe('Calle Silos 13-16')
        ->and($workshop->city)->toBe('Aracena')
        ->and($workshop->province)->toBe('Huelva')
        ->and($workshop->phone)->toBe('+34 959 128839')
        ->and($workshop->email)->toBe('info@trfcarservice.es')
        ->and($workshop->website)->toBe('https://trfcarservice.es')
        ->and($workshop->opening_hours)->toBeNull()
        ->and($workshop->description)->toBeNull()
        ->and($workshop->logo)->toBeNull()
        ->and($workshop->services)->toBeNull()
        ->and($workshop->brands)->toBeNull();
});

it('al borrar la cuenta borra del disco los PDF de los informes de venta de sus coches', function () {
    Storage::disk('local')->put('sale-reports/informe.pdf', 'pdf');
    $report = SaleReport::create([
        'vehicle_id' => $this->vehicle->id,
        'token' => 'sale-token-propio',
        'pdf_path' => 'sale-reports/informe.pdf',
        'is_active' => true,
    ]);

    $other = User::factory()->create();
    $otherVehicle = Vehicle::factory()->for(Garage::factory()->for($other))->create();
    Storage::disk('local')->put('sale-reports/ajeno.pdf', 'pdf');
    $otherReport = SaleReport::create([
        'vehicle_id' => $otherVehicle->id,
        'token' => 'sale-token-ajeno',
        'pdf_path' => 'sale-reports/ajeno.pdf',
        'is_active' => true,
    ]);

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    expect(SaleReport::find($report->id))->toBeNull()
        ->and(SaleReport::find($otherReport->id))->not->toBeNull();
    Storage::disk('local')->assertMissing('sale-reports/informe.pdf');
    Storage::disk('local')->assertExists('sale-reports/ajeno.pdf');
});
