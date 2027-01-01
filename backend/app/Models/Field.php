<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Field extends Model
{
    protected $fillable = [
        'farm_id',
        'name',
        'boundary',
        'area_dunum',
        'is_greenhouse',
        'irrigation_system',
        'row_spacing_m',
        'emitter_spacing_m',
        'emitter_flow_lph',
        'field_flow_m3h',
        'efficiency',
        'elevation_m',
        'relative_elevation_m',
        'slope_deg',
        'sky_view_factor',
    ];

    protected function casts(): array
    {
        return [
            'boundary' => 'array',
            'area_dunum' => 'float',
            'is_greenhouse' => 'boolean',
            'row_spacing_m' => 'float',
            'emitter_spacing_m' => 'float',
            'emitter_flow_lph' => 'float',
            'field_flow_m3h' => 'float',
            'efficiency' => 'float',
            'elevation_m' => 'float',
            'relative_elevation_m' => 'float',
            'slope_deg' => 'float',
            'sky_view_factor' => 'float',
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function soilProfile(): HasOne
    {
        return $this->hasOne(SoilProfile::class);
    }

    public function cropSeasons(): HasMany
    {
        return $this->hasMany(CropSeason::class);
    }

    // The current season is the one that is not harvested yet
    public function currentSeason(): HasOne
    {
        return $this->hasOne(CropSeason::class)->whereNull('harvest_date');
    }

    public function ndviObservations(): HasMany
    {
        return $this->hasMany(NdviObservation::class);
    }

    public function waterBalanceDaily(): HasMany
    {
        return $this->hasMany(WaterBalanceDaily::class);
    }

    public function irrigationRecommendations(): HasMany
    {
        return $this->hasMany(IrrigationRecommendation::class);
    }

    public function irrigationEvents(): HasMany
    {
        return $this->hasMany(IrrigationEvent::class);
    }

    public function frostForecasts(): HasMany
    {
        return $this->hasMany(FrostForecast::class);
    }
}
