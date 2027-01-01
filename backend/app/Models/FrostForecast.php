<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FrostForecast extends Model
{
    protected $fillable = [
        'field_id',
        'night_date',
        'tmin_raw_c',
        'tmin_corrected_c',
        'frost_probability',
        'risk_level',
        'model_version',
    ];

    protected function casts(): array
    {
        return [
            'night_date' => 'date',
            'tmin_raw_c' => 'float',
            'tmin_corrected_c' => 'float',
            'frost_probability' => 'float',
        ];
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }
}
