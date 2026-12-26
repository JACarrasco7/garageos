<?php

namespace Tests\Feature\VehicleImport;

use App\Models\User;
use App\Modules\VehicleImport\Enums\ImportStep;
use App\Modules\VehicleImport\Models\VehicleImport;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SummaryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_download_summary_generates_pdf(): void
    {
        $user = User::factory()->create();
        $import = VehicleImport::create([
            'user_id' => $user->id,
            'brand' => 'Volkswagen',
            'model' => 'Golf',
            'year' => 2020,
            'co2_emissions' => 120,
            'origin_country' => 'DE',
            'current_step' => ImportStep::PURCHASE,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->get(route('import.summary', $import->id));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_cannot_download_others_summary(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $import = VehicleImport::create([
            'user_id' => $owner->id,
            'brand' => 'BMW',
            'model' => 'Serie 3',
            'year' => 2021,
            'origin_country' => 'DE',
            'current_step' => ImportStep::PURCHASE,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($other)
            ->get(route('import.summary', $import->id));

        $response->assertStatus(403);
    }
}
