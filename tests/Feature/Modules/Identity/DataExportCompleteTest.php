<?php

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');

    $this->user = User::factory()->create();
    $this->other = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['plate' => '1234BBB']);
    $this->otherVehicle = Vehicle::factory()->for(Garage::factory()->for($this->other))->create(['plate' => '9999ZZZ']);
});

function exportContents(User $user): array
{
    actingAs($user)->get(route('data-export.export'))->assertOk();

    $filename = "user-data-{$user->id}-".now()->format('Y-m-d').'.zip';
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path("exports/{$filename}"));

    $contents = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        $contents[$name] = $zip->getFromIndex($i);
    }

    $zip->close();

    return $contents;
}

test('S13: la exportación incluye mensajes, avisos, presupuestos, notas e ITV solo del propio usuario', function () {
    $conversation = Conversation::create([
        'buyer_id' => $this->user->id,
        'seller_id' => $this->other->id,
        'subject' => 'Charla',
        'status' => 'active',
    ]);
    Message::create(['conversation_id' => $conversation->id, 'sender_id' => $this->user->id, 'content' => 'MENSAJE-MIO']);
    Message::create(['conversation_id' => $conversation->id, 'sender_id' => $this->other->id, 'content' => 'MENSAJE-AJENO']);

    Notification::create([
        'user_id' => $this->user->id, 'type' => 'itv', 'title' => 'AVISO-MIO', 'body' => 'Cuerpo', 'channel' => 'in_app',
    ]);
    Notification::create([
        'user_id' => $this->other->id, 'type' => 'itv', 'title' => 'AVISO-AJENO', 'body' => 'Cuerpo', 'channel' => 'in_app',
    ]);

    AlertRule::create([
        'vehicle_id' => $this->vehicle->id, 'type' => 'seguro', 'label' => 'SEGURO-MIO',
        'trigger_date' => now()->addMonth()->toDateString(),
    ]);
    AlertRule::create([
        'vehicle_id' => $this->otherVehicle->id, 'type' => 'seguro', 'label' => 'SEGURO-AJENO',
        'trigger_date' => now()->addMonth()->toDateString(),
    ]);

    $workshop = Workshop::factory()->create(['user_id' => $this->other->id, 'name' => 'Taller Uno']);
    WorkshopQuote::create([
        'workshop_id' => $workshop->id, 'user_id' => $this->user->id, 'vehicle_id' => $this->vehicle->id,
        'work_type' => 'aceite', 'message' => 'PRESUPUESTO-MIO', 'vehicle_brand' => 'Seat', 'vehicle_model' => 'León',
    ]);
    WorkshopQuote::create([
        'workshop_id' => $workshop->id, 'user_id' => $this->other->id, 'vehicle_id' => $this->otherVehicle->id,
        'work_type' => 'aceite', 'message' => 'PRESUPUESTO-AJENO', 'vehicle_brand' => 'Seat', 'vehicle_model' => 'León',
    ]);

    MaintenanceEntry::create([
        'vehicle_id' => $this->vehicle->id, 'type' => 'itv', 'title' => 'ITV del coche', 'service_date' => '2026-01-01',
        'km_at_service' => 1000, 'notes' => 'NOTA-MIA', 'itv_station' => 'ESTACION-MIA', 'itv_result' => 'favorable',
        'itv_defects' => ['frenos' => 'leve'],
    ]);
    MaintenanceEntry::create([
        'vehicle_id' => $this->otherVehicle->id, 'type' => 'itv', 'title' => 'ITV ajena', 'service_date' => '2026-01-01',
        'km_at_service' => 1000, 'notes' => 'NOTA-AJENA', 'itv_station' => 'ESTACION-AJENA', 'itv_result' => 'desfavorable',
    ]);

    $files = exportContents($this->user);
    $names = implode("\n", array_keys($files));
    $all = implode("\n", $files);

    expect($names)->toContain('mensajes.csv')
        ->toContain('avisos.csv')
        ->toContain('presupuestos.csv')
        ->toContain('itv.csv')
        ->toContain('notificaciones.csv');

    expect($all)->toContain('MENSAJE-MIO')
        ->toContain('AVISO-MIO')
        ->toContain('SEGURO-MIO')
        ->toContain('PRESUPUESTO-MIO')
        ->toContain('NOTA-MIA')
        ->toContain('ESTACION-MIA')
        ->toContain('favorable')
        ->not->toContain('MENSAJE-AJENO')
        ->not->toContain('AVISO-AJENO')
        ->not->toContain('SEGURO-AJENO')
        ->not->toContain('PRESUPUESTO-AJENO')
        ->not->toContain('NOTA-AJENA')
        ->not->toContain('ESTACION-AJENA');
});
