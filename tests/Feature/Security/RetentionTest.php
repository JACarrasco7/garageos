<?php

use App\Models\ActivityLog;
use App\Models\AiChatMessage;
use App\Models\User;
use App\Modules\Billing\Models\PlatformFee;
use App\Modules\Billing\Models\StripeAccount;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehicleTransfer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->owner = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->owner))->create();
});

test('borra invitaciones y traspasos caducados, pero no los vigentes', function () {
    $old = now()->subDays(30);
    $future = now()->addDays(5);

    $expiredMember = VehicleMember::create([
        'vehicle_id' => $this->vehicle->id, 'user_id' => $this->owner->id, 'invited_by' => $this->owner->id,
        'token' => 'caducada', 'expires_at' => $old,
    ]);
    $validMember = VehicleMember::create([
        'vehicle_id' => $this->vehicle->id, 'user_id' => $this->owner->id, 'invited_by' => $this->owner->id,
        'token' => 'vigente', 'expires_at' => $future,
    ]);
    $expiredTransfer = VehicleTransfer::create([
        'vehicle_id' => $this->vehicle->id, 'from_user_id' => $this->owner->id, 'to_user_id' => $this->owner->id,
        'token' => 'traspaso-caducado', 'expires_at' => $old,
    ]);

    $this->artisan('privacy:purge')->assertSuccessful();

    expect(VehicleMember::find($expiredMember->id))->toBeNull()
        ->and(VehicleMember::find($validMember->id))->not->toBeNull()
        ->and(VehicleTransfer::find($expiredTransfer->id))->toBeNull();
});

test('borra copias, temporales y fotos de factura sin confirmar pasados los plazos, y conserva las confirmadas', function () {
    $disk = Storage::disk('local');
    $old = now()->subDays(10)->timestamp;

    foreach (['exports/user-data-1-2020-01-01.zip', 'temp/ocr/vieja.jpg', 'invoices/sin-confirmar.jpg', 'invoices/confirmada.pdf'] as $path) {
        $disk->put($path, 'x');
        touch($disk->path($path), $old);
    }

    $account = StripeAccount::factory()->create([
        'user_id' => $this->owner->id, 'stripe_account_id' => 'acct_1',
    ]);
    PlatformFee::factory()->create([
        'stripe_account_id' => $account->stripe_account_id,
        'invoice_path' => 'invoices/confirmada.pdf',
    ]);

    $this->artisan('privacy:purge')->assertSuccessful();

    $disk->assertMissing('exports/user-data-1-2020-01-01.zip');
    $disk->assertMissing('temp/ocr/vieja.jpg');
    $disk->assertMissing('invoices/sin-confirmar.jpg');
    $disk->assertExists('invoices/confirmada.pdf');
});

test('borra los registros de seguridad y las conversaciones con IA antiguas', function () {
    $oldLog = ActivityLog::create(['user_id' => $this->owner->id, 'action' => 'login']);
    $newLog = ActivityLog::create(['user_id' => $this->owner->id, 'action' => 'login']);
    $oldLog->forceFill(['created_at' => now()->subDays(40)])->save();
    $newLog->forceFill(['created_at' => now()->subDays(5)])->save();

    $oldChat = AiChatMessage::create([
        'user_id' => $this->owner->id, 'session_id' => (string) Str::uuid(),
        'role' => 'user', 'content' => 'viejo',
    ]);
    $newChat = AiChatMessage::create([
        'user_id' => $this->owner->id, 'session_id' => (string) Str::uuid(),
        'role' => 'user', 'content' => 'nuevo',
    ]);
    $oldChat->forceFill(['created_at' => now()->subDays(120)])->save();
    $newChat->forceFill(['created_at' => now()->subDays(5)])->save();

    $this->artisan('privacy:purge')->assertSuccessful();

    expect(ActivityLog::find($oldLog->id))->toBeNull()
        ->and(ActivityLog::find($newLog->id))->not->toBeNull()
        ->and(AiChatMessage::find($oldChat->id))->toBeNull()
        ->and(AiChatMessage::find($newChat->id))->not->toBeNull();
});
