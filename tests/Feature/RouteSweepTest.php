<?php

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Documents\Models\Document;
use App\Modules\Guides\Models\Guide;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Marketplace\Models\SaleReport;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Providers\Models\Provider;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleTransfer;
use App\Modules\VehicleImport\Models\VehicleImport;
use App\Modules\VehicleImport\Models\VehicleImportRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Http::fake(['*' => Http::response([], 200)]);

    foreach ([
        'services.deepseek.api_key', 'services.document_ai.openrouter.key', 'services.google_places.api_key',
        'services.mistral.api_key', 'services.vehicle_lookup.apivehiculo.api_key',
    ] as $key) {
        config([$key => null]);
    }

    $this->owner = User::factory()->create();
    $this->outsider = User::factory()->create();
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::findOrCreate('superadmin'));
    $this->workshopUser = User::factory()->create();

    $this->garage = Garage::factory()->create(['user_id' => $this->owner->id]);
    $this->vehicle = Vehicle::factory()->create([
        'garage_id' => $this->garage->id, 'plate' => '1234ABC', 'vin' => 'WVWZZZ1KZAW000001', 'share_history' => true,
    ]);
    $this->entry = MaintenanceEntry::create([
        'vehicle_id' => $this->vehicle->id, 'type' => 'aceite', 'title' => 'Aceite',
        'km_at_service' => 1000, 'service_date' => '2026-01-01',
    ]);
    $this->document = Document::create([
        'vehicle_id' => $this->vehicle->id, 'type' => 'itv', 'title' => 'ITV', 'file_path' => 'documents/itv.pdf',
    ]);
    $this->photo = VehiclePhoto::factory()->create(['vehicle_id' => $this->vehicle->id, 'file_path' => 'vehicles/foto.jpg']);
    $this->issue = VehicleIssue::create([
        'vehicle_id' => $this->vehicle->id, 'title' => 'Ruido', 'reported_date' => '2026-01-01', 'km' => 1000,
        'photo_path' => 'issues/ruido.jpg',
    ]);
    $this->maintenancePhoto = MaintenancePhoto::create([
        'maintenance_entry_id' => $this->entry->id, 'file_path' => 'maintenance/foto.jpg',
    ]);
    $this->transfer = VehicleTransfer::create([
        'vehicle_id' => $this->vehicle->id, 'from_user_id' => $this->owner->id,
        'token' => 'transfer-token-1', 'include_invoices' => false, 'expires_at' => now()->addDay(),
    ]);
    $this->member = VehicleMember::create([
        'vehicle_id' => $this->vehicle->id, 'invited_by' => $this->owner->id,
        'token' => 'member-token-1', 'expires_at' => now()->addDay(),
    ]);
    $this->workshop = Workshop::create([
        'user_id' => $this->workshopUser->id, 'name' => 'Talleres Pepe', 'city' => 'Huelva', 'is_verified' => true,
    ]);
    $this->import = VehicleImport::create(['user_id' => $this->owner->id, 'brand' => 'Audi', 'model' => 'A3']);
    $this->importRequest = VehicleImportRequest::create([
        'user_id' => $this->owner->id, 'brand' => 'Audi', 'model' => 'A3', 'status' => 'open',
    ]);
    $this->listing = MarketplaceListing::create([
        'user_id' => $this->owner->id, 'vehicle_id' => $this->vehicle->id, 'title' => 'Seat León',
        'description' => 'Texto', 'price' => 9000, 'location_city' => 'Huelva', 'location_region' => 'Huelva',
        'status' => 'active', 'expires_at' => now()->addDay(),
    ]);
    $this->saleReport = SaleReport::create([
        'vehicle_id' => $this->vehicle->id, 'token' => 'sale-token-1', 'is_active' => true, 'expires_at' => now()->addDay(),
    ]);
    $buyer = User::factory()->create();
    $this->conversation = Conversation::create([
        'buyer_id' => $buyer->id, 'seller_id' => $this->owner->id,
        'listing_id' => $this->listing->id, 'last_message_at' => now(),
    ]);
    $this->topic = ForumTopic::create([
        'user_id' => $this->owner->id, 'category' => 'general', 'title' => 'Tema', 'body' => 'Texto',
        'slug' => 'tema-de-prueba', 'last_activity_at' => now(),
    ]);
    $this->forumPhoto = $this->topic->photos()->create([
        'file_path' => 'forum/foto.jpg', 'user_id' => $this->owner->id,
    ]);
    $this->clubCar = ClubCar::create(['vehicle_id' => $this->vehicle->id, 'user_id' => $this->owner->id, 'body' => 'Coche']);
    $this->tripRoute = TripRoute::create([
        'user_id' => $this->owner->id, 'title' => 'Ruta', 'region' => 'Huelva',
        'points' => [[37.8, -6.5], [37.9, -6.6]], 'distance_km' => 20,
    ]);
    $this->meetup = Meetup::create([
        'user_id' => $this->owner->id, 'title' => 'Quedada', 'description' => 'Texto',
        'place' => 'Plaza', 'city' => 'Huelva', 'starts_at' => now()->addWeek(),
    ]);
    $this->guide = Guide::create([
        'title' => 'Guía', 'slug' => 'guia-de-prueba', 'summary' => 'Texto', 'body' => '## Texto', 'published_at' => now(),
    ]);
    $this->provider = Provider::create([
        'user_id' => $this->owner->id, 'business_name' => 'Proveedor', 'type' => 'workshop', 'is_verified' => true,
    ]);
});

function routeValueFor(string $uri, string $name, ?string $field, array $values): mixed
{
    if ($name === 'token') {
        return match (true) {
            str_contains($uri, 'transfers/') => $values['transfer']->token,
            str_contains($uri, 'invitations/') => $values['member']->token,
            str_starts_with($uri, 'r/') => $values['saleReport']->token,
            default => $values['vehicle']->qr_token,
        };
    }

    if ($name === 'topic' && str_starts_with($uri, 'ayuda/')) {
        return 'itv';
    }

    if ($name === 'id' && str_starts_with($uri, 'verify-email/')) {
        return $values['owner']->id;
    }

    if ($name === 'hash') {
        return sha1($values['owner']->email);
    }

    if ($name === 'file') {
        return 'no-existe.zip';
    }

    if ($name === 'fee') {
        return 1;
    }

    if ($name === 'camera') {
        return 'token-camara';
    }

    $value = $values[$name] ?? '1';

    return $value instanceof Model ? $value->getRouteKey() : $value;
}

test('todas las rutas GET responden sin 500 con usuario normal, admin, taller y sin cuenta', function () {
    $values = [
        'owner' => $this->owner,
        'user' => $this->owner,
        'garage' => $this->garage->id,
        'vehicle' => $this->vehicle,
        'entry' => $this->entry->id,
        'document' => $this->document->id,
        'photo' => $this->photo->id,
        'issue' => $this->issue->id,
        'transfer' => $this->transfer,
        'member' => $this->member,
        'workshop' => $this->workshop->id,
        'import' => $this->import->id,
        'request' => $this->importRequest->id,
        'listing' => $this->listing->id,
        'saleReport' => $this->saleReport,
        'conversation' => $this->conversation->id,
        'topic' => $this->topic->slug,
        'car' => $this->clubCar->id,
        'route' => $this->tripRoute->id,
        'meetup' => $this->meetup->id,
        'guide' => $this->guide->id,
        'slug' => $this->guide->slug,
        'provider' => $this->provider->id,
        'brand' => 'seat',
        'model' => 'leon',
        'generation' => '1',
        'vin' => 'WVWZZZ1KZAW000001',
        'path' => 'dashboard',
    ];

    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('GET', $route->methods(), true))
        ->reject(fn ($route) => preg_match(
            '#^(_debugbar|livewire|storage|docs|pulse|sanctum|up$|stripe/payment)#',
            $route->uri(),
        ) || in_array('GET', $route->methods(), true) === false);

    $actors = [
        'sin cuenta' => null,
        'usuario normal' => $this->owner,
        'admin' => $this->admin,
        'taller' => $this->workshopUser,
    ];

    $failures = [];
    $renderedPages = [];

    foreach ($routes as $route) {
        $uri = $route->uri();
        $middleware = $route->gatherMiddleware();
        $isPrivate = collect($middleware)->contains(fn ($name) => $name === 'auth'
            || str_contains((string) $name, 'Authenticate'))
            && ! preg_match('#^trips/routes/\{[^}]+\}(/gpx)?$#', $uri);
        $isRestricted = collect($middleware)->contains(fn ($name) => str_contains((string) $name, 'RoleMiddleware')
            || str_contains((string) $name, 'Authorize'));

        $path = preg_replace_callback(
            '/\{(\w+)(?::(\w+))?\??\}/',
            fn ($match) => (string) routeValueFor($uri, $match[1], $match[2] ?? null, $values),
            $uri,
        );

        foreach ($actors as $label => $actor) {
            if ($actor) {
                actingAs($actor);
            } else {
                Auth::logout();
            }

            $response = $this->get('/'.ltrim($path, '/'));
            $status = $response->getStatusCode();

            if ($status >= 500 && ! ($status === 503 && $uri === 'workshops/{workshop}/google-reviews')) {
                $failures[] = "{$label} GET /{$path} => {$status}";
            }

            if ($label === 'sin cuenta' && $isPrivate && $status === 200) {
                $failures[] = "sin cuenta GET /{$path} => 200 en ruta privada";
            }

            if ($label === 'usuario normal' && $isRestricted && $status === 200) {
                $failures[] = "usuario normal GET /{$path} => 200 en ruta restringida";
            }

            $base = $response->baseResponse;
            $content = $base instanceof Response ? $base->getOriginalContent() : null;
            $component = $content instanceof View ? ($content->getData()['page']['component'] ?? null) : null;

            if (is_string($component)) {
                $renderedPages[$component] = ($renderedPages[$component] ?? 0) + 1;

                if (! File::exists(resource_path("js/Pages/{$component}.vue"))) {
                    $failures[] = "{$label} GET /{$path} => página Inertia inexistente: {$component}";
                }
            }
        }
    }

    expect($renderedPages)->not->toBeEmpty()
        ->and($failures)->toBe([]);
});

test('un usuario ajeno no entra en los recursos privados de otro', function () {
    $requests = [
        route('vehicles.show', $this->vehicle),
        route('vehicles.edit', $this->vehicle),
        route('vehicles.photos.index', $this->vehicle),
        route('vehicles.report', $this->vehicle),
        route('documents.vehicle.index', $this->vehicle),
        route('expenses.index', $this->vehicle),
        route('maintenance.vehicle.index', $this->vehicle),
        route('maintenance.edit', $this->entry),
        route('maintenance.invoice', $this->entry),
        route('documents.show', $this->document),
        route('documents.file', $this->document),
        route('issues.photo', $this->issue),
        route('maintenance.photo', $this->maintenancePhoto),
        route('messaging.show', $this->conversation),
        route('garages.show', $this->garage),
        route('providers.edit', $this->provider),
        route('community.edit', $this->topic),
        route('trips.routes.edit', $this->tripRoute),
        route('trips.meetups.edit', $this->meetup),
        route('marketplace.edit', $this->listing),
        route('shared.vehicles.show', $this->vehicle),
        route('club.edit', $this->vehicle),
    ];

    actingAs($this->outsider);

    foreach ($requests as $url) {
        $status = $this->get($url)->getStatusCode();
        expect($status)->not->toBe(200, "Ajeno entró en {$url}");
    }
});
