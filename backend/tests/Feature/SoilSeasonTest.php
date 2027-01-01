<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\CropSeason;
use App\Models\Farm;
use App\Models\Field;
use App\Models\SoilProfile;
use App\Models\User;
use Database\Seeders\CropSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoilSeasonTest extends TestCase
{
    use RefreshDatabase;

    // Medium soil, FAO-56 Table 19
    private const MEDIUM_SOIL = [
        'theta_fc' => 0.25,
        'theta_wp' => 0.12,
        'source' => 'farmer_choice',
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

    private function potato(): Crop
    {
        $this->seed(CropSeeder::class);

        return Crop::where('name_en', 'Potato')->firstOrFail();
    }

    public function test_a_field_has_a_soil_profile(): void
    {
        $field = $this->createField();
        $field->soilProfile()->create(self::MEDIUM_SOIL);

        $soil = $field->fresh()->soilProfile;

        $this->assertSame(0.25, $soil->theta_fc);
        $this->assertSame(0.12, $soil->theta_wp);
        $this->assertSame('farmer_choice', $soil->source);
        $this->assertTrue($soil->field->is($field));
    }

    public function test_a_field_cannot_have_two_soil_profiles(): void
    {
        $field = $this->createField();
        $field->soilProfile()->create(self::MEDIUM_SOIL);

        $this->expectException(UniqueConstraintViolationException::class);

        $field->soilProfile()->create(self::MEDIUM_SOIL);
    }

    public function test_the_current_season_has_no_harvest_date(): void
    {
        $field = $this->createField();
        $potato = $this->potato();

        $field->cropSeasons()->create([
            'crop_id' => $potato->id,
            'planting_date' => '2026-01-15',
            'harvest_date' => '2026-05-25',
        ]);
        $current = $field->cropSeasons()->create([
            'crop_id' => $potato->id,
            'planting_date' => '2027-01-15',
        ]);

        $season = $field->fresh()->currentSeason;

        $this->assertTrue($season->is($current));
        $this->assertSame('2027-01-15', $season->planting_date->toDateString());
        $this->assertSame('Potato', $season->crop->name_en);
        $this->assertSame(2, $field->cropSeasons()->count());
    }

    public function test_deleting_a_field_deletes_its_soil_and_seasons(): void
    {
        $field = $this->createField();
        $field->soilProfile()->create(self::MEDIUM_SOIL);
        $field->cropSeasons()->create(['crop_id' => $this->potato()->id]);

        $field->delete();

        $this->assertSame(0, SoilProfile::count());
        $this->assertSame(0, CropSeason::count());
    }

    public function test_a_crop_used_in_a_season_cannot_be_deleted(): void
    {
        $potato = $this->potato();
        $this->createField()->cropSeasons()->create(['crop_id' => $potato->id]);

        $this->expectException(QueryException::class);

        $potato->delete();
    }
}
