<?php

namespace App\Services\Irrigation;

use App\Models\Crop;
use InvalidArgumentException;

/**
 * The soil around the roots works like a water tank.
 * These functions calculate its size. They do not use the database.
 */
class RootZone
{
    // Root depth on the planting day, in m.
    // Why 0.20: we found no value for potato, so this is an assumption.
    // It is the same value as the example in FAO-56 Annex 8.
    // https://www.fao.org/4/X0490E/x0490e0p.htm
    public const INITIAL_ROOT_DEPTH_M = 0.20;

    // FAO-56 Table 22 note: p changes with the daily water use (ETc)
    public const P_CHANGE_PER_MM = 0.04;

    public const P_REFERENCE_ETC_MM = 5.0;

    public const P_MIN = 0.1;

    public const P_MAX = 0.8;

    /**
     * Zr in m. It grows in a straight line from planting to the end of
     * the development stage, then it stays at zr_max_m.
     */
    public function rootDepth(Crop $crop, int $ageDays): float
    {
        if ($ageDays < 0) {
            throw new InvalidArgumentException('The crop age cannot be negative.');
        }

        $growthDays = $crop->l_ini_days + $crop->l_dev_days;

        if ($ageDays >= $growthDays) {
            return $crop->zr_max_m;
        }

        $part = $ageDays / $growthDays;

        return self::INITIAL_ROOT_DEPTH_M
            + $part * ($crop->zr_max_m - self::INITIAL_ROOT_DEPTH_M);
    }

    /**
     * TAW in mm: all the water the roots can reach (FAO-56 Eq. 82).
     */
    public function taw(float $thetaFc, float $thetaWp, float $rootDepthM): float
    {
        if ($thetaFc <= $thetaWp) {
            throw new InvalidArgumentException('theta_fc must be greater than theta_wp.');
        }

        // 1000 converts m to mm
        return 1000 * ($thetaFc - $thetaWp) * $rootDepthM;
    }

    /**
     * p: the part of TAW the crop can use before water stress.
     */
    public function p(float $pTable, float $etcMm): float
    {
        $p = $pTable + self::P_CHANGE_PER_MM * (self::P_REFERENCE_ETC_MM - $etcMm);

        return max(self::P_MIN, min($p, self::P_MAX));
    }

    /**
     * RAW in mm: the water the crop can use easily (FAO-56 Eq. 83).
     */
    public function raw(float $p, float $tawMm): float
    {
        return $p * $tawMm;
    }

    /**
     * Ks from 0 to 1: 1 means no water stress (FAO-56 Eq. 84).
     * Dr is the water missing from the root zone.
     */
    public function ks(float $tawMm, float $rawMm, float $drMm): float
    {
        if ($drMm <= $rawMm) {
            return 1.0;
        }

        return max(0.0, ($tawMm - $drMm) / ($tawMm - $rawMm));
    }
}
