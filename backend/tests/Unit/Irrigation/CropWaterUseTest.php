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
}
