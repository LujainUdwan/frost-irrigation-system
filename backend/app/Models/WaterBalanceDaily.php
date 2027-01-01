<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaterBalanceDaily extends Model
{
    // Laravel would guess "water_balance_dailies", so we write the name
    protected $table = 'water_balance_daily';

    protected $fillable = [
        'field_id',
        'season_id',
        'date',
        'kc',
        'kc_source',
        'etc_mm',
        'ks',
        'etc_adj_mm',
        'p_eff_mm',
        'irrigation_mm',
        'zr_m',
        'p',
        'taw_mm',
        'raw_mm',
        'dr_mm',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'kc' => 'float',
            'etc_mm' => 'float',
            'ks' => 'float',
            'etc_adj_mm' => 'float',
            'p_eff_mm' => 'float',
            'irrigation_mm' => 'float',
            'zr_m' => 'float',
            'p' => 'float',
            'taw_mm' => 'float',
            'raw_mm' => 'float',
            'dr_mm' => 'float',
        ];
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    // The column is season_id, so we write its name here
    public function season(): BelongsTo
    {
        return $this->belongsTo(CropSeason::class, 'season_id');
    }
}
