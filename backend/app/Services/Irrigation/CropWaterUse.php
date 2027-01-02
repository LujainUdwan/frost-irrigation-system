<?php

namespace App\Services\Irrigation;

/**
 * Calculates how much water the crop uses. It does not use the database.
 */
class CropWaterUse
{
    /**
     * ETc = Kc * ET0, in mm per day.
     */
    public function etc(float $kc, float $et0Mm): float
    {
        return $kc * $et0Mm;
    }

    /**
     * ETc_adj = Ks * ETc, in mm per day. A thirsty crop uses less water.
     */
    public function etcAdjusted(float $ks, float $etcMm): float
    {
        return $ks * $etcMm;
    }
}
