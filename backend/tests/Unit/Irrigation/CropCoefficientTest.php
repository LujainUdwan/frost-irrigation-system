<?php

namespace Tests\Unit\Irrigation;

use App\Models\Crop;
use App\Services\Irrigation\CropCoefficient;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CropCoefficientTest extends TestCase
{
    private const IMAGES = [
        '2027-03-01' => 0.60,
        '2027-03-11' => 0.70,
    ];

    // Same values as CropSeeder. The crop is not saved in a database.
    private function potato(): Crop
    {
        return new Crop([
            'kc_ini' => 0.50,
            'kc_mid' => 1.15,
            'kc_end' => 0.75,
            'l_ini_days' => 25,
            'l_dev_days' => 30,
            'l_mid_days' => 45,
            'l_late_days' => 30,
            'ndvi_kc_a' => 1.034,
            'ndvi_kc_b' => -0.123,
        ]);
    }

    public function test_kc_from_ndvi(): void
    {
        $kc = (new CropCoefficient)->fromNdvi($this->potato(), 0.80);

        $this->assertEqualsWithDelta(0.845, $kc, 0.0005);
    }

    #[DataProvider('lowNdviValues')]
    public function test_low_ndvi_does_not_give_less_than_kc_ini(float $ndvi): void
    {
        $kc = (new CropCoefficient)->fromNdvi($this->potato(), $ndvi);

        $this->assertSame(0.50, $kc);
    }

    public static function lowNdviValues(): array
    {
        return [
            'bare soil' => [0.05],
            'very small plants' => [0.20],
        ];
    }

    public function test_high_ndvi_does_not_give_more_than_kc_mid(): void
    {
        // Real NDVI is never above 1. For potato, NDVI = 1 gives Kc = 1.093,
        // so we need a bigger number to reach the limit.
        $kc = (new CropCoefficient)->fromNdvi($this->potato(), 1.10);

        $this->assertSame(1.15, $kc);
    }

    #[DataProvider('ages')]
    public function test_kc_from_age(int $ageDays, float $expectedKc): void
    {
        $kc = (new CropCoefficient)->fromAge($this->potato(), $ageDays);

        $this->assertEqualsWithDelta($expectedKc, $kc, 0.0005);
    }

    public static function ages(): array
    {
        return [
            'planting day' => [0, 0.50],
            'end of initial stage' => [25, 0.50],
            'middle of development stage' => [40, 0.825],
            'end of development stage' => [55, 1.15],
            'end of mid stage' => [100, 1.15],
            'middle of late stage' => [115, 0.95],
            'end of late stage' => [130, 0.75],
            'not harvested yet' => [140, 0.75],
        ];
    }

    public function test_a_negative_age_is_not_allowed(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new CropCoefficient)->fromAge($this->potato(), -1);
    }

    #[DataProvider('days')]
    public function test_ndvi_for_a_day(string $day, ?float $expectedNdvi): void
    {
        $ndvi = (new CropCoefficient)->ndviForDay(self::IMAGES, $day);

        if ($expectedNdvi === null) {
            $this->assertNull($ndvi);
        } else {
            $this->assertEqualsWithDelta($expectedNdvi, $ndvi, 0.0005);
        }
    }

    public static function days(): array
    {
        return [
            'before the first image' => ['2027-02-28', null],
            'day of the first image' => ['2027-03-01', 0.60],
            'between two images' => ['2027-03-05', 0.64],
            'day of the last image' => ['2027-03-11', 0.70],
            '15 days after the last image' => ['2027-03-26', 0.70],
            '16 days after the last image' => ['2027-03-27', null],
        ];
    }

    public function test_two_images_far_apart_still_use_a_straight_line(): void
    {
        // 40 days between the images, and the day is in the middle
        $images = ['2027-03-01' => 0.40, '2027-04-10' => 0.80];

        $ndvi = (new CropCoefficient)->ndviForDay($images, '2027-03-21');

        $this->assertEqualsWithDelta(0.60, $ndvi, 0.0005);
    }

    public function test_no_images_gives_null(): void
    {
        $this->assertNull((new CropCoefficient)->ndviForDay([], '2027-03-05'));
    }
}
