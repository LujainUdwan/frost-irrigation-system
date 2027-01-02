<?php

namespace App\Services\Irrigation;

/**
 * Follows the water missing from the root zone day by day.
 * It does not use the database.
 */
class WaterBalance
{
    // Water missing from the soil right after planting or a full irrigation, in mm.
    // Why 0: farmers irrigate at planting, and FAO-56 (Chapter 8) accepts Dr near 0
    // after heavy rain or irrigation. We assume the planting irrigation was done.
    // https://www.fao.org/4/x0490e/x0490e0e.htm
    public const INITIAL_DR_MM = 0.0;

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
