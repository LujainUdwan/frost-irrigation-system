<?php

namespace App\Services\Irrigation;

/**
 * Follows the water missing from the root zone day by day.
 * It does not use the database.
 */
class WaterBalance
{
    /**
     * Dr in mm: the water missing from the root zone at the end of the day.
     * Dr = Dr_previous - P - I + ETc_adj (FAO-56 Eq. 85),
     * limited to 0..TAW (FAO-56 Eq. 86).
     *
     * All the rain is counted, without surface runoff.
     * The irrigation is the net depth that reached the soil.
     */
    public function depletion(
        float $previousDrMm,
        float $rainMm,
        float $netIrrigationMm,
        float $etcAdjustedMm,
        float $tawMm,
    ): float {
        $dr = $previousDrMm - $rainMm - $netIrrigationMm + $etcAdjustedMm;

        return max(0.0, min($dr, $tawMm));
    }

    /**
     * Irrigate when the easily used water is finished (Dr >= RAW).
     */
    public function needsIrrigation(float $drMm, float $rawMm): bool
    {
        return $drMm >= $rawMm;
    }
}
