<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IrrigationEvent extends Model
{
    protected $fillable = [
        'recommendation_id',
        'field_id',
        'date',
        'hours',
        'amount_mm',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'hours' => 'float',
            'amount_mm' => 'float',
        ];
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    // The column is recommendation_id, so we write its name here
    public function recommendation(): BelongsTo
    {
        return $this->belongsTo(IrrigationRecommendation::class, 'recommendation_id');
    }
}
