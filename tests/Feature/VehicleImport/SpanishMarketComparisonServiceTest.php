<?php

namespace Tests\Feature\VehicleImport;

use App\Modules\VehicleImport\Services\SpanishMarketComparisonService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SpanishMarketComparisonServiceTest extends TestCase
{
    private SpanishMarketComparisonService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SpanishMarketComparisonService;
    }

    #[Test]
    public function it_returns_no_comparison_without_brand_or_year(): void
    {
        $import = [
            'purchase_price' => 15000,
        ];

        $result = $this->service->compare($import);

        $this->assertSame(0, $result['spain']['count']);
        $this->assertNull($result['spain']['avg_price']);
        $this->assertNull($result['comparison']['worth_it']);
    }

    #[Test]
    public function it_calculates_worth_it_when_import_cheaper(): void
    {
        $import = [
            'brand' => 'TestBrand',
            'model' => 'TestModel',
            'year' => 2024,
            'purchase_price' => 15000,
            'iedmt_amount' => 1000,
            'tax_amount' => 1200,
            'ivtm_amount' => 100,
            'homologation_amount' => 0,
            'transport_cost' => 800,
        ];

        $result = $this->service->compare($import);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('germany_plus_taxes', $result);
    }

    #[Test]
    public function it_totals_all_costs(): void
    {
        $import = [
            'brand' => 'TestBrand',
            'year' => 2024,
            'purchase_price' => 10000,
            'iedmt_amount' => 500,
            'tax_amount' => 800,
            'ivtm_amount' => 50,
            'homologation_amount' => 0,
            'transport_cost' => 500,
        ];

        $result = $this->service->compare($import);

        $this->assertSame(11850.0, $result['germany_plus_taxes']['total']);
    }
}
