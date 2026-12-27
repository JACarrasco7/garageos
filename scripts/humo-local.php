<?php

/**
 * Prueba de humo contra la base local real: crea un usuario y un coche de mentira dentro de una
 * transacción, abre todas las pantallas GET como ese usuario y lo deshace todo al acabar.
 *
 * Uso: php scripts/humo-local.php
 */

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Guides\Models\Guide;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\VehicleImport\Models\VehicleImport;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (! $app->isLocal() || ! in_array(DB::connection()->getConfig('host'), ['127.0.0.1', 'localhost', '::1'], true)) {
    exit("Solo en local.\n");
}

config(['session.driver' => 'array', 'cache.default' => 'array', 'queue.default' => 'null', 'mail.default' => 'array', 'debugbar.enabled' => false]);
DB::beginTransaction();

try {
    $user = User::create(['name' => 'Prueba de humo', 'email' => Str::uuid().'@ejemplo.test', 'password' => Str::random(40)]);
    $user->forceFill(['email_verified_at' => now()])->save();
    $other = User::create(['name' => 'Otra persona', 'email' => Str::uuid().'@ejemplo.test', 'password' => Str::random(40)]);

    $vehicle = Vehicle::create([
        'garage_id' => $user->defaultGarage()->id, 'plate' => 'HUMO123', 'brand' => 'Seat', 'model' => 'León', 'year' => 2018,
        'registration_date' => '2018-03-01', 'fuel_type' => 'gasolina', 'current_km' => 90000, 'share_history' => true,
    ]);
    $entry = $vehicle->maintenanceEntries()->create(['type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2025-01-01', 'km_at_service' => 80000, 'cost' => 90]);
    $vehicle->expenses()->create(['category' => 'combustible', 'amount' => 50, 'spent_at' => '2025-02-01', 'km' => 81000, 'litres' => 40]);
    $document = $vehicle->documents()->create(['type' => 'itv', 'title' => 'ITV', 'file_path' => 'documents/no-existe.pdf', 'expiry_date' => '2027-01-01']);
    $transfer = $vehicle->transfers()->create(['from_user_id' => $user->id, 'token' => Str::random(64), 'include_invoices' => false, 'expires_at' => now()->addDay()]);
    $listing = MarketplaceListing::create([
        'user_id' => $user->id, 'vehicle_id' => $vehicle->id, 'title' => 'Seat León', 'description' => 'x', 'price' => 9000,
        'location_city' => 'Huelva', 'location_region' => 'Huelva', 'status' => 'active', 'expires_at' => now()->addDay(),
    ]);
    $conversation = Conversation::create(['buyer_id' => $other->id, 'seller_id' => $user->id, 'listing_id' => $listing->id, 'last_message_at' => now()]);
    $topic = ForumTopic::create(['user_id' => $user->id, 'category' => 'general', 'title' => 'Prueba', 'body' => 'Prueba', 'last_activity_at' => now()]);
    $car = ClubCar::create(['vehicle_id' => $vehicle->id, 'user_id' => $user->id, 'body' => 'Prueba']);
    $route = TripRoute::create(['user_id' => $user->id, 'title' => 'Ruta', 'region' => 'Huelva', 'points' => [[37.8, -6.5], [37.9, -6.6]]]);
    $meetup = Meetup::create(['user_id' => $user->id, 'title' => 'Quedada', 'description' => 'x', 'place' => 'Plaza', 'city' => 'Huelva', 'starts_at' => now()->addWeek()]);
    $guide = Guide::create(['title' => 'Guía', 'slug' => 'humo-'.Str::random(6), 'summary' => 'x', 'body' => '## x', 'published_at' => now()]);

    $import = VehicleImport::create(['user_id' => $user->id, 'brand' => 'Audi', 'model' => 'A3']);
    $workshop = Workshop::create(['user_id' => $user->id, 'name' => 'Taller', 'city' => 'Huelva', 'is_verified' => true]);

    $parameters = [
        'workshop' => $workshop->id, 'import' => $import->id,
        'vehicle' => $vehicle->id, 'entry' => $entry->id, 'document' => $document->id, 'listing' => $listing->id,
        'conversation' => $conversation->id, 'topic' => $topic->id, 'car' => $car->id, 'route' => $route->id, 'meetup' => $meetup->id,
        'garage' => $vehicle->garage_id, 'slug' => $guide->slug, 'guide' => $guide->id,
    ];
    $admin = User::create(['name' => 'Admin de humo', 'email' => Str::uuid().'@ejemplo.test', 'password' => Str::random(40)]);
    $admin->forceFill(['email_verified_at' => now()])->save();
    $admin->assignRole('superadmin');
    $asAdmin = '#^(admin|community/reports|guias/nueva|guias/\{guide)#';

    // Salen a internet o a Stripe.
    $skip = '#^(admin/stripe|livewire|stripe|billing|subscription|api|_|horizon|pulse|docs|sanctum|storage|up$|workshop/|verify-email|imports/documents/|marketplace/listings/\{listing\}/checkout)#';
    // El usuario de humo no está invitado a ese coche: el 403 es lo correcto, pero no prueba la pantalla.
    $unprobed = '#^shared/\{vehicle\}$#';
    // Sin clave de Google, reseñas responde 503 a propósito.
    $googleReviews = '#^workshops/\{workshop\}/google-reviews$#';
    $googleKeyMissing = blank(config('services.google_places.api_key'));
    $failed = $checked = 0;

    foreach (Route::getRoutes() as $definition) {
        $uri = $definition->uri();

        if (! in_array('GET', $definition->methods(), true) || preg_match($skip, $uri)) {
            continue;
        }

        $token = match (true) {
            str_contains($uri, 'transfers/') => $transfer->token,
            str_contains($uri, 'public/vehicles') || str_contains($uri, 'vehicles/qr') => $vehicle->qr_token,
            default => null,
        };
        $values = [...$parameters, ...($token ? ['token' => $token] : [])];
        $missing = array_diff($definition->parameterNames(), array_keys($values));

        if ($missing || preg_match($unprobed, $uri)) {
            echo "  sin probar  {$uri}\n";

            continue;
        }

        $path = preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $values[$m[1]], $uri);
        Auth::guard('web')->setUser(preg_match($asAdmin, $uri) ? $admin : $user);
        $request = Request::create('/'.ltrim($path, '/'));
        // Cada pantalla en su propio punto de guardado: en PostgreSQL un error estropea toda la transacción.
        DB::beginTransaction();
        $response = $kernel->handle($request);
        DB::rollBack();
        $status = $response->getStatusCode();
        $checked++;

        // 404: el documento y la factura de mentira no tienen fichero.
        $expected = $status < 400 || ($status === 404 && preg_match('#/file$|/invoice|^r/#', $uri));

        if (! $expected && $status === 503 && $googleKeyMissing && preg_match($googleReviews, $uri)) {
            echo "  esperado (sin clave)  /{$path}\n";

            continue;
        }

        if (! $expected) {
            $failed++;
            $error = $response->exception ?? null;
            echo "  {$status}  /{$path}".($error ? '  '.Str::limit(str_replace("\n", ' ', $error->getMessage()), 220) : '')."\n";
        }
    }

    echo "\n{$checked} pantallas probadas, {$failed} con error.\n";
} finally {
    DB::rollBack();
}

exit($failed ? 1 : 0);
