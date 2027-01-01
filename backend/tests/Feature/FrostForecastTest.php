<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\Field;
use App\Models\FrostForecast;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrostForecastTest extends TestCase
{
    use RefreshDatabase;

    // Example numbers for the tests only, not real forecasts
    private const FORECAST = [
        'night_date' => '2027-01-15',
        'tmin_raw_c' => 1.5,
        'tmin_corrected_c' => -1.25,
        'frost_probability' => 0.825,
        'risk_level' => 'high',
        'model_version' => 'test-v1',
    ];

    private function createField(): Field
    {
        $farm = Farm::create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Deir Alla Farm',
            'latitude' => 32.19,
            'longitude' => 35.62,
        ]);

        return $farm->fields()->create([
            'name' => 'Field 1',
            'boundary' => ['type' => 'Polygon', 'coordinates' => []],
            'area_dunum' => 5,
            'irrigation_system' => 'drip',
            'efficiency' => 0.70,
        ]);
    }

    public function test_a_field_has_frost_forecasts(): void
    {
        $field = $this->createField();
        $field->frostForecasts()->create(self::FORECAST);

        $forecast = $field->frostForecasts()->firstOrFail();

        $this->assertSame('2027-01-15', $forecast->night_date->toDateString());
        $this->assertSame(1.5, $forecast->tmin_raw_c);
        $this->assertSame(-1.25, $forecast->tmin_corrected_c);
        $this->assertSame(0.825, $forecast->frost_probability);
        $this->assertSame('high', $forecast->risk_level);
        $this->assertSame('test-v1', $forecast->model_version);
        $this->assertTrue($forecast->field->is($field));
    }

    public function test_a_forecast_can_be_saved_before_the_model_runs(): void
    {
        $forecast = $this->createField()->frostForecasts()->create([
            'night_date' => '2027-01-15',
            'tmin_raw_c' => 8,
            'risk_level' => 'low',
        ])->fresh();

        $this->assertNull($forecast->tmin_corrected_c);
        $this->assertNull($forecast->frost_probability);
        $this->assertNull($forecast->model_version);
    }

    public function test_a_field_cannot_have_two_forecasts_for_one_night(): void
    {
        $field = $this->createField();
        $field->frostForecasts()->create(self::FORECAST);

        $this->expectException(UniqueConstraintViolationException::class);

        $field->frostForecasts()->create(self::FORECAST);
    }

    public function test_deleting_a_field_deletes_its_forecasts(): void
    {
        $field = $this->createField();
        $field->frostForecasts()->create(self::FORECAST);

        $field->delete();

        $this->assertSame(0, FrostForecast::count());
    }
}
