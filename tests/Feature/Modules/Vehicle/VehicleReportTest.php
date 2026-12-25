<?php

namespace Tests\Feature\Modules\Vehicle;

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

it('guarda el informe del coche en el disco local y no en el público', function () {
    Storage::fake('local');
    Storage::fake('public');

    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    $vehicle = Vehicle::factory()->create(['garage_id' => $garage->id]);

    actingAs($user)
        ->get(route('vehicles.report', $vehicle))
        ->assertOk()
        ->assertDownload();

    expect(Storage::disk('local')->allFiles('reports'))->toHaveCount(1);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});
