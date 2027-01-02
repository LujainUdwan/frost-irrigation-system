<?php

namespace Tests\Unit\Irrigation;

use App\Services\Irrigation\WaterBalance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WaterBalanceTest extends TestCase
{
    private const TAW_MM = 65;

    #[DataProvider('dailyBalances')]
    public function test_depletion(
        float $previousDr,
        float $rain,
        float $irrigation,
        float $etcAdjusted,
        float $expectedDr,
    ): void {
        $dr = (new WaterBalance)->depletion($previousDr, $rain, $irrigation, $etcAdjusted, self::TAW_MM);

        $this->assertEqualsWithDelta($expectedDr, $dr, 0.0005);
    }

    // Each row: previous Dr, rain, net irrigation, ETc_adj, expected Dr
    public static function dailyBalances(): array
    {
        return [
            'normal day' => [30, 0, 0, 1.29, 31.29],
            'the next day' => [31.29, 0, 0, 1.29, 32.58],
            'light rain' => [20, 5, 0, 1.29, 16.29],
            'heavy rain fills the soil' => [10, 25, 0, 1.29, 0],
            'full irrigation' => [32.58, 0, 32.58, 1.29, 1.29],
            'partial irrigation' => [32.58, 0, 10, 1.29, 23.87],
            'dry soil stops at TAW' => [64, 0, 0, 3, 65],
        ];
    }

    #[DataProvider('irrigationDecisions')]
    public function test_needs_irrigation(float $dr, bool $expected): void
    {
        $this->assertSame($expected, (new WaterBalance)->needsIrrigation($dr, 32.4));
    }

    public static function irrigationDecisions(): array
    {
        return [
            'below RAW' => [31.29, false],
            'exactly at RAW' => [32.4, true],
            'above RAW' => [32.58, true],
        ];
    }
}
