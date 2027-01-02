<?php

namespace Tests\Unit\Irrigation;

use App\Services\Irrigation\CropWaterUse;
use PHPUnit\Framework\TestCase;

class CropWaterUseTest extends TestCase
{
    public function test_etc_is_kc_times_et0(): void
    {
        $etc = (new CropWaterUse)->etc(0.845, 1.53);

        $this->assertEqualsWithDelta(1.29, $etc, 0.005);
    }

    public function test_a_thirsty_crop_uses_less_water(): void
    {
        $etcAdjusted = (new CropWaterUse)->etcAdjusted(0.5, 1.29);

        $this->assertEqualsWithDelta(0.645, $etcAdjusted, 0.0005);
    }
}
