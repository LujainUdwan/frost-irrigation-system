<?php

namespace Database\Seeders;

use App\Models\Crop;
use Illuminate\Database\Seeder;

class CropSeeder extends Seeder
{
    public function run(): void
    {
        // Sources: FAO-56 Tables 11, 12 and 22, Al-Bakri et al. (2023) Table 3,
        // and FAO Frost Protection Table 4.5.
        Crop::updateOrCreate(
            ['name_en' => 'Potato'],
            [
                'name_ar' => 'بطاطا',
                'kc_ini' => 0.50,
                'kc_mid' => 1.15,
                'kc_end' => 0.75,
                'l_ini_days' => 25,
                'l_dev_days' => 30,
                'l_mid_days' => 45,
                'l_late_days' => 30,
                'zr_max_m' => 0.50,
                'p_table' => 0.35,
                'ndvi_kc_a' => 1.034,
                'ndvi_kc_b' => -0.123,
                'frost_critical_temp_c' => -1.0,
            ]
        );
    }
}