<?php

use App\Models\User;
use App\Modules\Billing\Actions\GenerateInvoiceAction;
use App\Modules\Billing\Models\PlatformFee;
use App\Modules\Billing\Models\StripeAccount;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Support\BackupAudit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->owner = User::factory()->create();
    $this->intruder = User::factory()->create();
    $this->garage = Garage::factory()->create(['user_id' => $this->owner->id]);
    $this->vehicle = Vehicle::factory()->create(['garage_id' => $this->garage->id, 'qr_token' => 'token-ana']);
});

function invoiceFor(User $user): PlatformFee
{
    $account = StripeAccount::factory()->create([
        'user_id' => $user->id,
        'stripe_account_id' => 'acct_'.$user->id,
    ]);

    return PlatformFee::factory()->create([
        'stripe_account_id' => $account->stripe_account_id,
        'amount' => 10,
        'currency' => 'EUR',
        'description' => 'Comisión',
    ]);
}

test('la factura se guarda en el disco privado y solo la descarga su dueño', function () {
    config(['billing.peer_payments_enabled' => true]);

    $fee = invoiceFor($this->owner);
    $path = (new GenerateInvoiceAction)->execute($fee);

    expect(Storage::disk('local')->exists($path))->toBeTrue()
        ->and(Storage::disk('public')->exists($path))->toBeFalse();

    actingAs($this->owner)->get(route('billing.invoices.download', $fee))->assertOk();

    actingAs($this->intruder)->get(route('billing.invoices.download', $fee))->assertForbidden();

    auth()->logout();
    $this->get(route('billing.invoices.download', $fee))->assertRedirect(route('login'));
});

test('la descarga de factura da 404 con los cobros entre usuarios apagados', function () {
    expect(config('billing.peer_payments_enabled'))->toBeFalse();

    $fee = invoiceFor($this->owner);
    (new GenerateInvoiceAction)->execute($fee);

    actingAs($this->owner)->get(route('billing.invoices.download', $fee))->assertNotFound();

    auth()->logout();
    $this->get(route('billing.invoices.download', $fee))->assertNotFound();
});

test('una foto privada se guarda en el disco privado y solo la ve quien puede ver el coche', function () {
    actingAs($this->owner)->post(route('vehicles.photos.store', $this->vehicle), [
        'files' => [UploadedFile::fake()->image('averia.jpg', 400, 300)],
        'category' => 'averia',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $photo = VehiclePhoto::firstOrFail();

    expect(Storage::disk('local')->exists($photo->file_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($photo->file_path))->toBeFalse()
        ->and($photo->url)->toBe(route('vehicles.photos.file', ['vehicle' => $this->vehicle, 'photo' => $photo]))
        ->and($photo->thumbnail_url)->toBe(route('vehicles.photos.thumb', ['vehicle' => $this->vehicle, 'photo' => $photo]));

    actingAs($this->owner)->get(route('vehicles.photos.file', [$this->vehicle, $photo]))->assertOk();
    actingAs($this->owner)->get(route('vehicles.photos.thumb', [$this->vehicle, $photo]))->assertOk();

    actingAs($this->intruder)->get(route('vehicles.photos.file', [$this->vehicle, $photo]))->assertForbidden();

    $this->get(route('public.vehicles.car-photo', ['token' => 'token-ana', 'photo' => $photo->id]))->assertNotFound();
});

test('una foto pública sigue en el disco público', function () {
    actingAs($this->owner)->post(route('vehicles.photos.store', $this->vehicle), [
        'files' => [UploadedFile::fake()->image('lateral.jpg', 400, 300)],
        'category' => 'lateral',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $photo = VehiclePhoto::firstOrFail();

    expect(Storage::disk('public')->exists($photo->file_path))->toBeTrue()
        ->and(Storage::disk('local')->exists($photo->file_path))->toBeFalse();
});

test('cambiar una foto de pública a privada y al revés mueve foto y miniatura', function () {
    actingAs($this->owner)->post(route('vehicles.photos.store', $this->vehicle), [
        'files' => [UploadedFile::fake()->image('foto.jpg', 400, 300)],
        'category' => 'lateral',
    ])->assertSessionHasNoErrors();

    $photo = VehiclePhoto::firstOrFail();

    actingAs($this->owner)->put(route('vehicles.photos.update', [$this->vehicle, $photo]), ['category' => 'averia'])->assertRedirect();

    expect(Storage::disk('local')->exists($photo->file_path))->toBeTrue()
        ->and(Storage::disk('local')->exists($photo->thumbnailPath()))->toBeTrue()
        ->and(Storage::disk('public')->exists($photo->file_path))->toBeFalse()
        ->and(Storage::disk('public')->exists($photo->thumbnailPath()))->toBeFalse();

    actingAs($this->owner)->put(route('vehicles.photos.update', [$this->vehicle, $photo]), ['category' => 'lateral'])->assertRedirect();

    expect(Storage::disk('public')->exists($photo->file_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($photo->thumbnailPath()))->toBeTrue()
        ->and(Storage::disk('local')->exists($photo->file_path))->toBeFalse();
});

test('el comando de traslado respeta --dry-run y luego mueve facturas y fotos privadas', function () {
    $fee = invoiceFor($this->owner);
    $fee->update(['invoice_path' => 'invoices/invoice-1.pdf']);
    Storage::disk('public')->put('invoices/invoice-1.pdf', 'pdf');

    $photo = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'daño',
        'file_path' => "vehicles/{$this->vehicle->id}/dano.jpg",
    ]);
    Storage::disk('public')->put($photo->file_path, 'foto');
    Storage::disk('public')->put($photo->thumbnailPath(), 'thumb');

    $this->artisan('storage:move-private', ['--dry-run' => true])->assertSuccessful();
    expect(Storage::disk('public')->exists('invoices/invoice-1.pdf'))->toBeTrue()
        ->and(Storage::disk('public')->exists($photo->file_path))->toBeTrue();

    $this->artisan('storage:move-private')->assertSuccessful();
    expect(Storage::disk('local')->exists('invoices/invoice-1.pdf'))->toBeTrue()
        ->and(Storage::disk('public')->exists('invoices/invoice-1.pdf'))->toBeFalse()
        ->and(Storage::disk('local')->exists($photo->file_path))->toBeTrue()
        ->and(Storage::disk('local')->exists($photo->thumbnailPath()))->toBeTrue()
        ->and(Storage::disk('public')->exists($photo->file_path))->toBeFalse();
});

test('las copias incluyen toda la carpeta privada y la base de datos, y avisan en producción', function () {
    expect(config('backup.backup.source.files.include'))->toContain(storage_path('app/private'))
        ->and(config('backup.backup.source.databases'))->not->toBeEmpty();

    $warnings = BackupAudit::warnings(['local'], null);
    expect($warnings)->toHaveCount(2);

    expect(BackupAudit::warnings(['local', 's3'], 'secreto'))->toBe([]);
});
