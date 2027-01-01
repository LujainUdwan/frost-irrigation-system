<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\CropSeason;
use App\Models\Farm;
use App\Models\User;
use App\Models\WaterBalanceDaily;
use Database\Seeders\CropSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaterBalanceTest extends TestCase
{
    use RefreshDatabase;

    // Example numbers to test saving only, the equations are tested later
    private const BALANCE = [
        'date' => '2027-03-01',
        'kc' => 1.125,
        'kc_source' => 'ndvi',
        'etc_mm' => 4.5,
        'ks' => 0.875,
        'etc_adj_mm' => 3.94,
        'p_eff_mm' => 0,
        'irrigation_mm' => 0,
        'zr_m' => 0.455,
        'p' => 0.37,
        'taw_mm' => 59.15,
        'raw_mm' => 21.89,
        'dr_mm' => 28.3,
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

    private function createBalance(CropSeason $season): WaterBalanceDaily
    {
        return $season->field->waterBalanceDaily()->create([
            'season_id' => $season->id,
            ...self::BALANCE,
        ]);
    }

    public function test_the_daily_values_are_saved_correctly(): void
    {
        $balance = $this->createBalance($this->createSeason())->fresh();

        $this->assertSame('2027-03-01', $balance->date->toDateString());
        $this->assertSame(1.125, $balance->kc);
        $this->assertSame('ndvi', $balance->kc_source);
        $this->assertSame(0.875, $balance->ks);
        $this->assertSame(0.455, $balance->zr_m);
        $this->assertSame(59.15, $balance->taw_mm);
        $this->assertSame(21.89, $balance->raw_mm);
        $this->assertSame(28.3, $balance->dr_mm);
    }

    public function test_a_balance_belongs_to_a_field_and_a_season(): void
    {
        $season = $this->createSeason();
        $balance = $this->createBalance($season)->fresh();

        $this->assertTrue($balance->field->is($season->field));
        $this->assertTrue($balance->season->is($season));
    }

    public function test_a_field_cannot_have_two_balances_in_one_day(): void
    {
        $season = $this->createSeason();
        $this->createBalance($season);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createBalance($season);
    }

    public function test_deleting_a_season_deletes_its_balances(): void
    {
        $season = $this->createSeason();
        $this->createBalance($season);

        $season->delete();

        $this->assertSame(0, WaterBalanceDaily::count());
    }
}
