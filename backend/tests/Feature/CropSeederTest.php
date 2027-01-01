<?php

namespace Tests\Feature;

use App\Models\Crop;
use Database\Seeders\CropSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CropSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_potato_has_the_correct_values(): void
    {
        $this->seed(CropSeeder::class);

        $potato = Crop::where('name_en', 'Potato')->firstOrFail();

        $this->assertSame(0.50, $potato->kc_ini);
        $this->assertSame(1.15, $potato->kc_mid);
        $this->assertSame(0.75, $potato->kc_end);
        $this->assertSame(0.35, $potato->p_table);
        $this->assertSame(1.034, $potato->ndvi_kc_a);
        $this->assertSame(-0.123, $potato->ndvi_kc_b);
        $this->assertSame(-1.0, $potato->frost_critical_temp_c);
    }

    public function test_potato_season_is_130_days(): void
    {
        $this->seed(CropSeeder::class);

        $potato = Crop::where('name_en', 'Potato')->firstOrFail();

        $days = $potato->l_ini_days + $potato->l_dev_days
            + $potato->l_mid_days + $potato->l_late_days;

        $this->assertSame(130, $days);
    }

    public function test_running_the_seeder_twice_keeps_one_potato(): void
    {
        $this->seed(CropSeeder::class);
        $this->seed(CropSeeder::class);

        $this->assertSame(1, Crop::count());
    }
}