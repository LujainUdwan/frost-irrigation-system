<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\CropSeason;
use App\Models\Farm;
use App\Models\IrrigationEvent;
use App\Models\IrrigationRecommendation;
use App\Models\User;
use Database\Seeders\CropSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IrrigationTest extends TestCase
{
    use RefreshDatabase;

    // Drip example: 28.3 mm net / 0.70 efficiency = 40.43 m3 per dunum
    private const RECOMMENDATION = [
        'date' => '2027-03-01',
        'net_mm' => 28.3,
        'gross_m3_per_dunum' => 40.43,
        'hours' => 3.34,
        'time_of_day' => 'early_morning',
        'reason' => 'The soil water is below the allowed limit.',
    ];

    private function createSeason(): CropSeason
    {
        $this->seed(CropSeeder::class);

        $farm = Farm::create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Deir Alla Farm',
            'latitude' => 32.19,
            'longitude' => 35.62,
        ]);

        $field = $farm->fields()->create([
            'name' => 'Field 1',
            'boundary' => ['type' => 'Polygon', 'coordinates' => []],
            'area_dunum' => 5,
            'irrigation_system' => 'drip',
            'efficiency' => 0.70,
        ]);

        return $field->cropSeasons()->create([
            'crop_id' => Crop::where('name_en', 'Potato')->firstOrFail()->id,
            'planting_date' => '2027-01-15',
        ]);
    }

    private function createRecommendation(CropSeason $season): IrrigationRecommendation
    {
        return $season->field->irrigationRecommendations()->create([
            'season_id' => $season->id,
            ...self::RECOMMENDATION,
        ]);
    }

    public function test_a_new_recommendation_is_pending(): void
    {
        $season = $this->createSeason();
        $recommendation = $this->createRecommendation($season)->fresh();

        $this->assertSame('pending', $recommendation->status);
        $this->assertSame('2027-03-01', $recommendation->date->toDateString());
        $this->assertSame(28.3, $recommendation->net_mm);
        $this->assertSame(40.43, $recommendation->gross_m3_per_dunum);
        $this->assertSame(3.34, $recommendation->hours);
        $this->assertTrue($recommendation->field->is($season->field));
        $this->assertTrue($recommendation->season->is($season));
    }

    public function test_a_field_cannot_have_two_recommendations_in_one_day(): void
    {
        $season = $this->createSeason();
        $this->createRecommendation($season);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createRecommendation($season);
    }

    public function test_an_event_can_follow_a_recommendation(): void
    {
        $recommendation = $this->createRecommendation($this->createSeason());

        $event = $recommendation->irrigationEvents()->create([
            'field_id' => $recommendation->field_id,
            'date' => '2027-03-01',
            'hours' => 3.5,
        ])->fresh();

        $this->assertTrue($event->recommendation->is($recommendation));
        $this->assertTrue($event->field->is($recommendation->field));
        $this->assertSame(3.5, $event->hours);
        $this->assertNull($event->amount_mm);
    }

    public function test_a_farmer_can_irrigate_without_a_recommendation(): void
    {
        $field = $this->createSeason()->field;

        $event = $field->irrigationEvents()->create([
            'date' => '2027-03-02',
            'hours' => 2,
        ])->fresh();

        $this->assertNull($event->recommendation);
        $this->assertSame(1, $field->irrigationEvents()->count());
    }

    public function test_deleting_a_recommendation_keeps_the_event(): void
    {
        $recommendation = $this->createRecommendation($this->createSeason());
        $event = $recommendation->irrigationEvents()->create([
            'field_id' => $recommendation->field_id,
            'date' => '2027-03-01',
        ]);

        $recommendation->delete();

        $this->assertNull($event->fresh()->recommendation_id);
    }

    public function test_deleting_a_field_deletes_its_irrigation_data(): void
    {
        $recommendation = $this->createRecommendation($this->createSeason());
        $recommendation->irrigationEvents()->create([
            'field_id' => $recommendation->field_id,
            'date' => '2027-03-01',
        ]);

        $recommendation->field->delete();

        $this->assertSame(0, IrrigationRecommendation::count());
        $this->assertSame(0, IrrigationEvent::count());
    }
}
