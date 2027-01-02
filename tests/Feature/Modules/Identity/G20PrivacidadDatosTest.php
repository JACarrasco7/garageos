<?php

use App\Models\User;
use App\Modules\Community\Models\UserBlock;
use App\Modules\Trips\Models\Meetup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

function g20ExportContents(User $user): array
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

test('G20: la exportación incluye bloqueos, lista de espera y preferencia de mensajes solo del propio usuario', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $blocked = User::factory()->create(['name' => 'Alicia Bloqueada']);
    $blocksMe = User::factory()->create(['name' => 'Bruno MeBloquea']);
    $organizer = User::factory()->create();

    $user->forceFill(['message_policy' => 'nobody'])->save();
    UserBlock::create(['blocker_id' => $user->id, 'blocked_id' => $blocked->id]);
    UserBlock::create(['blocker_id' => $blocksMe->id, 'blocked_id' => $user->id]);

    $meetup = Meetup::create([
        'user_id' => $organizer->id,
        'title' => 'Quedada con espera',
        'description' => 'Llena.',
        'place' => 'Plaza',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek(),
    ]);
    DB::table('meetup_waitlist')->insert([
        'meetup_id' => $meetup->id,
        'user_id' => $user->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $files = g20ExportContents($user);

    expect(implode("\n", array_keys($files)))->toContain('bloqueados.csv')->toContain('lista-de-espera.csv');

    $all = implode("\n", $files);
    expect($all)->toContain('Alicia')
        ->toContain('Quedada con espera')
        ->toContain('Nadie')
        ->not->toContain('Bruno')
        ->not->toContain('Bloqueada');
});

test('G20: al borrar la cuenta se limpian bloqueos y listas de espera sin tocar los de otros', function () {
    Storage::fake('local');
    Storage::fake('public');

    $user = User::factory()->create();
    $other = User::factory()->create();
    $organizer = User::factory()->create();

    UserBlock::create(['blocker_id' => $user->id, 'blocked_id' => $other->id]);
    UserBlock::create(['blocker_id' => $other->id, 'blocked_id' => $user->id]);

    $meetup = Meetup::create([
        'user_id' => $organizer->id,
        'title' => 'Quedada con espera',
        'description' => 'Llena.',
        'place' => 'Plaza',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek(),
    ]);
    DB::table('meetup_waitlist')->insert([
        'meetup_id' => $meetup->id,
        'user_id' => $user->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('meetup_waitlist')->insert([
        'meetup_id' => $meetup->id,
        'user_id' => $other->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    actingAs($user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    expect(User::find($user->id))->toBeNull()
        ->and(UserBlock::count())->toBe(0)
        ->and(DB::table('meetup_waitlist')->count())->toBe(1)
        ->and(DB::table('meetup_waitlist')->first()->user_id)->toBe($other->id);
});
