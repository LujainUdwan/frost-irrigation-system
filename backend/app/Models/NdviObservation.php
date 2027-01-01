<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NdviObservation extends Model
{
    protected $fillable = [
        'field_id',
        'date',
        'ndvi',
        'cloud_pct',
        'is_valid',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'ndvi' => 'float',
            'cloud_pct' => 'float',
            'is_valid' => 'boolean',
        ];
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }
}
