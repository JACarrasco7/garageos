<?php

use App\Mail\NewMessageMail;
use App\Models\User;
use App\Modules\Billing\Models\StripeConfig;
use App\Support\BackupStatus;
use App\Support\EmailFailures;
use App\Support\QueueStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $role = Role::findOrCreate('superadmin');
    $role->givePermissionTo(Permission::findOrCreate('manage stripe keys'));
    $this->admin = User::factory()->create()->assignRole($role);
});

test('el panel abre para el superadmin y para nadie más', function () {
    actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
    actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
});

test('las claves de Stripe no vuelven al navegador y en blanco no se pisan', function () {
    StripeConfig::updateKeys(['key' => 'publicable_de_prueba', 'secret' => 'secreta_de_prueba']);

    actingAs($this->admin)->get(route('admin.stripe-keys'))
        ->assertInertia(fn ($page) => $page->where('configured.secret', true))
        ->assertDontSee('secreta_de_prueba')->assertDontSee('publicable_de_prueba');

    $this->put(route('admin.stripe-keys.update'), ['stripe_key' => 'otra', 'stripe_secret' => '']);

    expect(StripeConfig::first()->only(['key', 'secret']))->toBe(['key' => 'otra', 'secret' => 'secreta_de_prueba']);
});

test('el panel enseña usuarios, cola, última copia y errores de correo sin datos privados ni claves', function () {
    Storage::fake('local');
    config(['backup.backup.name' => 'garageos', 'backup.backup.destination.disks' => ['local']]);

    $created = now()->subHours(2)->startOfSecond();
    Storage::disk('local')->put('garageos/'.$created->format('Y-m-d-H-i-s').'.zip', str_repeat('x', 2048));

    $member = User::factory()->create(['name' => 'María Usuaria', 'email' => 'maria@example.com']);

    DB::table('jobs')->insert([
        'queue' => 'default',
        'payload' => json_encode(['displayName' => 'App\\Jobs\\SendMailJob', 'data' => ['command' => 'CONTENIDO-PRIVADO-PENDIENTE']]),
        'attempts' => 0,
        'reserved_at' => null,
        'available_at' => now()->timestamp,
        'created_at' => now()->timestamp,
    ]);

    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode(['displayName' => 'App\\Jobs\\SendMailJob', 'data' => ['command' => 'CONTENIDO-PRIVADO-FALLIDO']]),
        'exception' => "RuntimeException: SMTP caido para privado@example.com con sk-secreta-1234567890abcdef\n#0 /ruta/app.php(1): algo()",
        'failed_at' => now(),
    ]);

    EmailFailures::record(NewMessageMail::class, new RuntimeException('Error para otro@example.com'));

    actingAs($this->admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('users', 2)
            ->where('users.0.email', $member->email)
            ->where('queue.pending_count', 1)
            ->where('queue.failed_count', 1)
            ->where('queue.pending.0.name', 'App\\Jobs\\SendMailJob')
            ->where('queue.failed.0.name', 'App\\Jobs\\SendMailJob')
            ->where('backup.disk', 'local')
            ->where('backup.stale', false)
            ->has('emailErrors', 1)
            ->where('emailErrors.0.mailable', 'NewMessageMail')
            ->where('backup.date', $created->toIso8601String()))
        ->assertDontSee('CONTENIDO-PRIVADO-PENDIENTE')
        ->assertDontSee('CONTENIDO-PRIVADO-FALLIDO')
        ->assertDontSee('privado@example.com')
        ->assertDontSee('otro@example.com')
        ->assertDontSee('sk-secreta-1234567890abcdef');

    $queue = QueueStatus::summary();
    expect($queue['failed'][0]['error'])->toContain('SMTP caido')->toContain('[correo]')->toContain('[clave]');
});

test('el panel avisa si no hay copia o es vieja y si un trabajo falla', function () {
    Storage::fake('local');
    config(['backup.backup.destination.disks' => ['local']]);

    actingAs($this->admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('backup.date', null)
            ->where('backup.stale', true)
            ->where('queue.pending_count', 0)
            ->where('queue.failed_count', 0)
            ->has('emailErrors', 0));

    $old = now()->subDays(5)->startOfSecond();
    Storage::disk('local')->put('garageos/'.$old->format('Y-m-d-H-i-s').'.zip', 'copia');

    expect(BackupStatus::latest()['stale'])->toBeTrue();

    $this->get(route('admin.dashboard'))
        ->assertInertia(fn ($page) => $page->where('backup.stale', true)->whereNotNull('backup.date'));
});
