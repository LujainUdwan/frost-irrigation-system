<?php

namespace App\Services\Irrigation;

use App\Models\Crop;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Calculates the crop coefficient (Kc). It does not use the database.
 */
class CropCoefficient
{
    // Converts Kc from the alfalfa reference to the grass reference.
    // FAO-56 Eq. 67, for a semi-arid climate with moderate wind.
    public const ALFALFA_TO_GRASS = 1.2;

    // How many days we keep using the last image.
    // Why 15: clouds can hide the field for some days, but after about two
    // weeks the crop has changed. This is our design choice, not from a paper.
    public const MAX_NDVI_AGE_DAYS = 15;

    /**
     * Kc = 1.2 * (a * NDVI + b), limited to kc_ini..kc_mid.
     *
     * Why not below kc_ini: NDVI sees only the green leaves. Early in the
     * season most water is lost from the wet soil, so NDVI alone gives a Kc
     * that is too low (0.10 at NDVI 0.20) and the crop would get too little water.
     * Sources: kc_ini is from FAO-56 Table 12. Another published NDVI equation
     * gives 0.4 for bare soil (https://doi.org/10.3390/rs6065815).
     */
    public function fromNdvi(Crop $crop, float $ndvi): float
    {
        $kc = self::ALFALFA_TO_GRASS * ($crop->ndvi_kc_a * $ndvi + $crop->ndvi_kc_b);

        return max($crop->kc_ini, min($kc, $crop->kc_mid));
    }

    /**
     * Kc from the FAO-56 curve. The planting day has age 0.
     */
    public function fromAge(Crop $crop, int $ageDays): float
    {
        if ($ageDays < 0) {
            throw new InvalidArgumentException('The crop age cannot be negative.');
        }

        // The age at the end of each stage
        $iniEnd = $crop->l_ini_days;
        $devEnd = $iniEnd + $crop->l_dev_days;
        $midEnd = $devEnd + $crop->l_mid_days;
        $lateEnd = $midEnd + $crop->l_late_days;

        if ($ageDays <= $iniEnd) {
            return $crop->kc_ini;
        }

        if ($ageDays <= $devEnd) {
            $part = ($ageDays - $iniEnd) / $crop->l_dev_days;

            return $this->valueOnLine($crop->kc_ini, $crop->kc_mid, $part);
        }

        if ($ageDays <= $midEnd) {
            return $crop->kc_mid;
        }

        if ($ageDays <= $lateEnd) {
            $part = ($ageDays - $midEnd) / $crop->l_late_days;

            return $this->valueOnLine($crop->kc_mid, $crop->kc_end, $part);
        }

        // After the last stage and before the harvest
        return $crop->kc_end;
    }

    /**
     * NDVI for one day. Returns null when there is no image to use,
     * and then Kc must come from the crop age.
     *
     * @param  array<string, float>  $validImages  NDVI of valid images only, by date (Y-m-d)
     */
    public function ndviForDay(array $validImages, string $day): ?float
    {
        ksort($validImages);

        $before = null; // last image on this day or before it
        $after = null;  // first image after this day

        foreach (array_keys($validImages) as $imageDate) {
            if ($imageDate <= $day) {
                $before = $imageDate;
            } else {
                $after = $imageDate;
                break;
            }
        }

        // The day is before the first image, or there are no images
        if ($before === null) {
            return null;
        }

        $daysFromBefore = Carbon::parse($before)->diffInDays($day);

        // The day is after the last image
        if ($after === null) {
            return $daysFromBefore <= self::MAX_NDVI_AGE_DAYS ? $validImages[$before] : null;
        }

        // The day is between two images
        $part = $daysFromBefore / Carbon::parse($before)->diffInDays($after);

        return $this->valueOnLine($validImages[$before], $validImages[$after], $part);
    }

    /**
     * A value on a straight line. $part is 0 at the start and 1 at the end.
     */
    private function valueOnLine(float $start, float $end, float $part): float
    {
        return $start + $part * ($end - $start);
    }
}
