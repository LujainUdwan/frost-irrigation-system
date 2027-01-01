<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeatherDaily extends Model
{
    // Laravel would guess "weather_dailies", so we write the name
    protected $table = 'weather_daily';

    protected $fillable = [
        'farm_id',
        'date',
        'et0_mm',
        'precip_mm',
        'tmin_c',
        'tmax_c',
        'dew_point_c',
        'wind_speed_ms',
        'cloud_cover_pct',
        'is_forecast',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'et0_mm' => 'float',
            'precip_mm' => 'float',
            'tmin_c' => 'float',
            'tmax_c' => 'float',
            'dew_point_c' => 'float',
            'wind_speed_ms' => 'float',
            'cloud_cover_pct' => 'float',
            'is_forecast' => 'boolean',
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }
}
