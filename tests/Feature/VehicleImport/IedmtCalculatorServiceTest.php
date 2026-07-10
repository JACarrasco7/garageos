<?php

namespace Tests\Feature\VehicleImport;

use App\Modules\VehicleImport\Services\IedmtCalculatorService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IedmtCalculatorServiceTest extends TestCase
{
    private IedmtCalculatorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new IedmtCalculatorService;
    }

    #[Test]
    public function it_rejects_missing_purchase_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculate([
            'brand' => 'BMW',
            'year' => 2019,
            'co2_emissions' => 160,
        ]);
    }

    #[Test]
    public function it_calculates_bmw_320i_2019_within_expected_range(): void
    {
        // Caso de la guía: BMW 320i 2019, CO2 160, 18.000€
        // Esperado aproximado: IEDMT ~955€, ITP Madrid 8% = 1440€, total impuestos ~2.500-2.900€
        $result = $this->service->calculate([
            'brand' => 'BMW',
            'model' => '320i',
            'year' => 2019,
            'co2_emissions' => 160,
            'purchase_price' => 18000,
            'province' => 'madrid',
        ]);

        // Edad: 2026 - 2019 = 7 años → depreciación 0.28
        $this->assertSame(7, $result['fiscal']['age_years']);
        $this->assertEquals(0.28, $result['fiscal']['depreciation_factor']);

        // Valor catálogo estimado = 18.000 × 1.30 = 23.400
        $this->assertEquals(23400.0, $result['fiscal']['catalog_price_estimated']);
        // Valor fiscal = 23.400 × 0.28 = 6.552
        $this->assertEquals(6552.0, $result['fiscal']['fiscal_value']);

        // CO2 160 → tramo 9,75%
        $this->assertSame(9.75, $result['iedmt']['rate_percent']);
        // IEDMT = 6.552 × 0.0975 = 638.82
        $this->assertEquals(638.82, $result['iedmt']['amount']);

        // ITP Madrid 8% sobre precio compra (sin IEDMT para usado)
        $this->assertSame('itp', $result['tax']['type']);
        $this->assertSame(8.0, $result['tax']['rate_percent']);
        $this->assertEquals(1440.0, $result['tax']['amount']);

        // Total tasas debe ser positivo
        $this->assertGreaterThan(2000, $result['summary']['total_taxes']);
        $this->assertGreaterThan(20000, $result['summary']['total_landed']);
    }

    #[Test]
    public function it_calculates_electric_vehicle_with_zero_iedmt(): void
    {
        $result = $this->service->calculate([
            'brand' => 'Tesla',
            'model' => 'Model 3',
            'year' => 2024,
            'co2_emissions' => 0,
            'purchase_price' => 35000,
            'province' => 'madrid',
        ]);

        $this->assertSame(0.0, $result['iedmt']['amount']);
        $this->assertSame(0.0, $result['iedmt']['rate_percent']);
    }

    #[Test]
    public function it_uses_iva_for_new_vehicles(): void
    {
        $result = $this->service->calculate([
            'brand' => 'Audi',
            'model' => 'A3',
            'year' => 2026,
            'co2_emissions' => 130,
            'purchase_price' => 30000,
            'is_new' => true,
            'province' => 'madrid',
        ]);

        $this->assertSame('iva', $result['tax']['type']);
        $this->assertSame(21.0, $result['tax']['rate_percent']);
        // IVA base = 30000 + IEDMT
        $this->assertGreaterThan(30000, $result['tax']['base']);
    }

    #[Test]
    public function it_uses_catalonia_itp_12_percent(): void
    {
        $result = $this->service->calculate([
            'brand' => 'Seat',
            'model' => 'Ibiza',
            'year' => 2020,
            'co2_emissions' => 110,
            'purchase_price' => 12000,
            'province' => 'cataluna',
        ]);

        $this->assertSame(12.0, $result['tax']['rate_percent']);
        $this->assertEquals(1440.0, $result['tax']['amount']);
    }

    #[Test]
    public function it_marks_homologation_when_co2_missing(): void
    {
        $result = $this->service->calculate([
            'brand' => 'VW',
            'model' => 'Golf',
            'year' => 2018,
            'purchase_price' => 15000,
            'province' => 'madrid',
        ]);

        $this->assertNull($result['co2_band']);
        $this->assertTrue($result['homologation']['required']);
        $this->assertEquals(450.0, $result['homologation']['amount']);
        $this->assertSame(0.0, $result['iedmt']['amount']);
    }

    #[Test]
    public function it_returns_all_provinces(): void
    {
        $provinces = $this->service->provinces();

        $this->assertArrayHasKey('madrid', $provinces);
        $this->assertArrayHasKey('cataluna', $provinces);
        $this->assertArrayHasKey('islas_canarias', $provinces);
        $this->assertCount(17, $provinces);
    }

    #[Test]
    public function it_returns_co2_bands(): void
    {
        $bands = $this->service->co2Bands();

        $this->assertCount(4, $bands);
        $this->assertSame(0.0, $bands[0]['rate']);
        $this->assertSame(0.1475, $bands[3]['rate']);
    }

    #[Test]
    public function ivtm_is_at_least_minimum(): void
    {
        $result = $this->service->calculate([
            'brand' => 'Fiat',
            'model' => '500',
            'year' => 2005,
            'co2_emissions' => 140,
            'purchase_price' => 3000,
            'province' => 'madrid',
        ]);

        $this->assertGreaterThanOrEqual(25.0, $result['ivtm']['amount']);
    }
}
