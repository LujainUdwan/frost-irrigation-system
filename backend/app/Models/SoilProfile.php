<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoilProfile extends Model
{
    protected $fillable = [
        'field_id',
        'theta_fc',
        'theta_wp',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'theta_fc' => 'float',
            'theta_wp' => 'float',
        ];
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }
}
