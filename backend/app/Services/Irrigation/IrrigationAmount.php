<?php

namespace App\Services\Irrigation;

use App\Models\Field;
use InvalidArgumentException;

/**
 * Calculates how much water to pump and for how many hours.
 * It does not use the database. 1 mm = 1 m3 per dunum.
 */
class IrrigationAmount
{
    // Part of the pumped water that reaches the roots.
    // Why 0.70 for drip and sprinkler: it is the average farm efficiency reported
    // for pressurized systems in the North Jordan Valley (Al-Bakri et al., 2022).
    // FAO gives higher general values (drip 0.90, sprinkler 0.75), but we use the local one.
    // https://doi.org/10.3390/w14081198
    // Why 0.60 for surface: FAO Training Manual 4, Annex I, Table 8.
    // https://www.fao.org/3/t7202e/t7202e08.htm
    public const DEFAULT_EFFICIENCY = [
        'drip' => 0.70,
        'sprinkler' => 0.70,
        'surface' => 0.60,
    ];

    /**
     * Water to pump, in mm (or m3 per dunum). gross = Dr / efficiency.
     */
    public function gross(float $drMm, float $efficiency): float
    {
        $this->checkEfficiency($efficiency);

        return $drMm / $efficiency;
    }

    /**
     * Q: the flow of the irrigation system, in m3 per hour for one dunum.
     */
    public function flowPerDunum(Field $field): float
    {
        return match ($field->irrigation_system) {
            'drip', 'sprinkler' => $this->flowFromEmitters($field),
            'surface' => $this->positive($field, 'field_flow_m3h') / $this->positive($field, 'area_dunum'),
            default => throw new InvalidArgumentException('Unknown irrigation_system.'),
        };
    }

    /**
     * Irrigation time in hours = gross / Q.
     */
    public function hours(float $grossMm, float $flowPerDunum): float
    {
        return $grossMm / $flowPerDunum;
    }

    /**
     * Net water that reached the soil, in mm, from the hours the farmer confirmed.
     */
    public function netFromHours(float $hours, float $flowPerDunum, float $efficiency): float
    {
        $this->checkEfficiency($efficiency);

        if ($hours < 0) {
            throw new InvalidArgumentException('The irrigation hours cannot be negative.');
        }

        return $hours * $flowPerDunum * $efficiency;
    }

    /**
     * Water to pump for the whole field, in m3.
     */
    public function volume(float $grossMm, float $areaDunum): float
    {
        return $grossMm * $areaDunum;
    }

    private function flowFromEmitters(Field $field): float
    {
        // 1 dunum = 1000 m2, and each emitter covers row spacing * emitter spacing
        $emittersPerDunum = 1000 / (
            $this->positive($field, 'row_spacing_m') * $this->positive($field, 'emitter_spacing_m')
        );

        // Divide by 1000 to convert liters to m3
        return $emittersPerDunum * $this->positive($field, 'emitter_flow_lph') / 1000;
    }

    /**
     * Reads a number from the field and makes sure it is greater than 0.
     */
    private function positive(Field $field, string $column): float
    {
        $value = $field->{$column};

        if ($value === null || $value <= 0) {
            throw new InvalidArgumentException("{$column} must be greater than 0.");
        }

        return $value;
    }

    private function checkEfficiency(float $efficiency): void
    {
        if ($efficiency <= 0 || $efficiency > 1) {
            throw new InvalidArgumentException('efficiency must be greater than 0 and not more than 1.');
        }
    }
}
