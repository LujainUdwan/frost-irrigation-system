<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\Field;
use App\Models\NdviObservation;
use App\Models\User;
use App\Models\WeatherDaily;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WeatherNdviTest extends TestCase
{
    use RefreshDatabase;

    // Example numbers for the tests only, not real measurements
    private const WEATHER = [
        'date' => '2027-01-15',
        'et0_mm' => 2.35,
        'precip_mm' => 0,
        'tmin_c' => -1.5,
        'tmax_c' => 16.2,
        'is_forecast' => true,
    ];

    private const NDVI = [
        'date' => '2027-01-15',
        'ndvi' => 0.6543,
        'cloud_pct' => 5,
        'is_valid' => true,
    ];

    private function createFarm(): Farm
    {
        return Farm::create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Deir Alla Farm',
            'latitude' => 32.19,
            'longitude' => 35.62,
        ]);
    }

    private function createField(): Field
    {
        return $this->createFarm()->fields()->create([
            'name' => 'Field 1',
            'boundary' => ['type' => 'Polygon', 'coordinates' => []],
            'area_dunum' => 5,
            'irrigation_system' => 'drip',
            'efficiency' => 0.70,
        ]);
    }

    public function test_a_farm_has_daily_weather(): void
    {
        $farm = $this->createFarm();
        $farm->weatherDaily()->create(self::WEATHER);

        $weather = $farm->weatherDaily()->firstOrFail();

        $this->assertSame('2027-01-15', $weather->date->toDateString());
        $this->assertSame(2.35, $weather->et0_mm);
        $this->assertSame(-1.5, $weather->tmin_c);
        $this->assertTrue($weather->is_forecast);
        $this->assertNull($weather->dew_point_c);
        $this->assertTrue($weather->farm->is($farm));
    }

    public function test_a_farm_cannot_have_two_weather_rows_in_one_day(): void
    {
        $farm = $this->createFarm();
        $farm->weatherDaily()->create(self::WEATHER);

        $this->expectException(UniqueConstraintViolationException::class);

        $farm->weatherDaily()->create(self::WEATHER);
    }

    public function test_a_new_forecast_updates_the_same_day(): void
    {
        $farm = $this->createFarm();
        $farm->weatherDaily()->create(self::WEATHER);

        $farm->weatherDaily()->updateOrCreate(
            ['date' => Carbon::parse('2027-01-15')],
            ['tmin_c' => 0.5, 'is_forecast' => false],
        );

        $weather = $farm->weatherDaily()->sole();

        $this->assertSame(0.5, $weather->tmin_c);
        $this->assertFalse($weather->is_forecast);
    }

    public function test_a_field_has_ndvi_observations(): void
    {
        $field = $this->createField();
        $field->ndviObservations()->create(self::NDVI);

        $observation = $field->ndviObservations()->firstOrFail();

        $this->assertSame('2027-01-15', $observation->date->toDateString());
        $this->assertSame(0.6543, $observation->ndvi);
        $this->assertTrue($observation->is_valid);
        $this->assertTrue($observation->field->is($field));
    }

    public function test_a_cloudy_image_can_have_no_ndvi(): void
    {
        $observation = $this->createField()->ndviObservations()->create([
            'date' => '2027-01-20',
            'ndvi' => null,
            'cloud_pct' => 95,
            'is_valid' => false,
        ])->fresh();

        $this->assertNull($observation->ndvi);
        $this->assertFalse($observation->is_valid);
    }

    public function test_a_field_cannot_have_two_images_in_one_day(): void
    {
        $field = $this->createField();
        $field->ndviObservations()->create(self::NDVI);

        $this->expectException(UniqueConstraintViolationException::class);

        $field->ndviObservations()->create(self::NDVI);
    }

    public function test_deleting_a_farm_deletes_its_weather_and_ndvi(): void
    {
        $field = $this->createField();
        $field->farm->weatherDaily()->create(self::WEATHER);
        $field->ndviObservations()->create(self::NDVI);

        $field->farm->delete();

        $this->assertSame(0, WeatherDaily::count());
        $this->assertSame(0, NdviObservation::count());
    }
}
