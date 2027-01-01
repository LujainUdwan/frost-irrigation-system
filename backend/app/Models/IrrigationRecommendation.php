<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IrrigationRecommendation extends Model
{
    protected $fillable = [
        'field_id',
        'season_id',
        'date',
        'net_mm',
        'gross_m3_per_dunum',
        'hours',
        'time_of_day',
        'reason',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'net_mm' => 'float',
            'gross_m3_per_dunum' => 'float',
            'hours' => 'float',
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

    public function irrigationEvents(): HasMany
    {
        return $this->hasMany(IrrigationEvent::class, 'recommendation_id');
    }
}
