<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Crop extends Model
{
    protected $fillable = [
        'name_ar',
        'name_en',
        'kc_ini',
        'kc_mid',
        'kc_end',
        'l_ini_days',
        'l_dev_days',
        'l_mid_days',
        'l_late_days',
        'zr_max_m',
        'p_table',
        'ndvi_kc_a',
        'ndvi_kc_b',
        'frost_critical_temp_c',
    ];

    protected function casts(): array
    {
        return [
            'kc_ini' => 'float',
            'kc_mid' => 'float',
            'kc_end' => 'float',
            'zr_max_m' => 'float',
            'p_table' => 'float',
            'ndvi_kc_a' => 'float',
            'ndvi_kc_b' => 'float',
            'frost_critical_temp_c' => 'float',
        ];
    }
}