<?php

namespace Tests\Unit\Irrigation;

use App\Models\Crop;
use App\Services\Irrigation\RootZone;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RootZoneTest extends TestCase
{
    // Same values as CropSeeder. The crop is not saved in a database.
    private function potato(): Crop
    {
        return new Crop([
            'l_ini_days' => 25,
            'l_dev_days' => 30,
            'zr_max_m' => 0.50,
        ]);
    }

    #[DataProvider('rootDepths')]
    public function test_root_depth(int $ageDays, float $expectedDepth): void
    {
        $depth = (new RootZone)->rootDepth($this->potato(), $ageDays);

        $this->assertEqualsWithDelta($expectedDepth, $depth, 0.0005);
    }

    public static function rootDepths(): array
    {
        return [
            'planting day' => [0, 0.20],
            'roots are growing' => [11, 0.26],
            'end of development stage' => [55, 0.50],
            'end of season' => [130, 0.50],
        ];
    }

    public function test_a_negative_age_is_not_allowed(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new RootZone)->rootDepth($this->potato(), -1);
    }

    public function test_taw(): void
    {
        $taw = (new RootZone)->taw(0.25, 0.12, 0.50);

        $this->assertEqualsWithDelta(65, $taw, 0.0005);
    }

    #[DataProvider('wrongSoils')]
    public function test_field_capacity_must_be_above_wilting_point(float $thetaFc, float $thetaWp): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new RootZone)->taw($thetaFc, $thetaWp, 0.50);
    }

    public static function wrongSoils(): array
    {
        return [
            'equal' => [0.12, 0.12],
            'smaller' => [0.12, 0.25],
        ];
    }

    #[DataProvider('pValues')]
    public function test_p(float $pTable, float $etcMm, float $expectedP): void
    {
        $p = (new RootZone)->p($pTable, $etcMm);

        $this->assertEqualsWithDelta($expectedP, $p, 0.00005);
    }

    public static function pValues(): array
    {
        return [
            'normal day' => [0.35, 5, 0.35],
            'cool day' => [0.35, 1.29, 0.4984],
            'very hot day stops at 0.1' => [0.35, 12, 0.1],
            'no water use stops at 0.8' => [0.70, 0, 0.8],
        ];
    }

    public function test_raw(): void
    {
        $raw = (new RootZone)->raw(0.4984, 65);

        $this->assertEqualsWithDelta(32.4, $raw, 0.005);
    }

    #[DataProvider('ksValues')]
    public function test_ks(float $drMm, float $expectedKs): void
    {
        $ks = (new RootZone)->ks(65, 32.5, $drMm);

        $this->assertEqualsWithDelta($expectedKs, $ks, 0.0005);
    }

    public static function ksValues(): array
    {
        return [
            'enough water' => [20, 1],
            'exactly at RAW' => [32.5, 1],
            'half way to empty' => [48.75, 0.5],
            'empty tank' => [65, 0],
            'more than empty is not negative' => [70, 0],
        ];
    }
}
