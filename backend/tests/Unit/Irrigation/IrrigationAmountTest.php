<?php

namespace Tests\Unit\Irrigation;

use App\Models\Field;
use App\Services\Irrigation\IrrigationAmount;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IrrigationAmountTest extends TestCase
{
    private const DR_MM = 28.3;

    // The fields are not saved in a database
    private const DRIP = [
        'irrigation_system' => 'drip',
        'area_dunum' => 5,
        'row_spacing_m' => 1,
        'emitter_spacing_m' => 0.33,
        'emitter_flow_lph' => 4,
        'efficiency' => 0.70,
    ];

    private const SPRINKLER = [
        'irrigation_system' => 'sprinkler',
        'area_dunum' => 5,
        'row_spacing_m' => 10,
        'emitter_spacing_m' => 10,
        'emitter_flow_lph' => 1000,
        'efficiency' => 0.70,
    ];

    private const SURFACE = [
        'irrigation_system' => 'surface',
        'area_dunum' => 5,
        'field_flow_m3h' => 20,
        'efficiency' => 0.60,
    ];

    #[DataProvider('systems')]
    public function test_amount_and_hours(
        array $values,
        float $expectedGross,
        float $expectedFlow,
        float $expectedHours,
        float $expectedVolume,
    ): void {
        $field = new Field($values);
        $amount = new IrrigationAmount;

        $gross = $amount->gross(self::DR_MM, $field->efficiency);
        $flow = $amount->flowPerDunum($field);

        $this->assertEqualsWithDelta($expectedGross, $gross, 0.005);
        $this->assertEqualsWithDelta($expectedFlow, $flow, 0.005);
        $this->assertEqualsWithDelta($expectedHours, $amount->hours($gross, $flow), 0.005);
        $this->assertEqualsWithDelta($expectedVolume, $amount->volume($gross, $field->area_dunum), 0.05);
    }

    #[DataProvider('fields')]
    public function test_the_recommended_hours_give_back_the_net_depth(array $values): void
    {
        $field = new Field($values);
        $amount = new IrrigationAmount;

        $flow = $amount->flowPerDunum($field);
        $hours = $amount->hours($amount->gross(self::DR_MM, $field->efficiency), $flow);

        $net = $amount->netFromHours($hours, $flow, $field->efficiency);

        $this->assertEqualsWithDelta(self::DR_MM, $net, 0.0005);
    }

    public static function fields(): array
    {
        return [
            'drip' => [self::DRIP],
            'sprinkler' => [self::SPRINKLER],
            'surface' => [self::SURFACE],
        ];
    }

    // Each row: field, gross, Q, hours, volume
    public static function systems(): array
    {
        return [
            'drip' => [self::DRIP, 40.43, 12.12, 3.34, 202.1],
            'sprinkler' => [self::SPRINKLER, 40.43, 10, 4.04, 202.1],
            'surface' => [self::SURFACE, 47.17, 4, 11.79, 235.8],
        ];
    }

    #[DataProvider('confirmedHours')]
    public function test_net_from_confirmed_hours(float $hours, float $expectedNet): void
    {
        $amount = new IrrigationAmount;
        $flow = $amount->flowPerDunum(new Field(self::DRIP));

        $this->assertEqualsWithDelta($expectedNet, $amount->netFromHours($hours, $flow, 0.70), 0.005);
    }

    public static function confirmedHours(): array
    {
        return [
            'two hours' => [2, 16.97],
            'no irrigation' => [0, 0],
        ];
    }

    public function test_negative_hours_are_not_allowed(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new IrrigationAmount)->netFromHours(-1, 12.12, 0.70);
    }

    public function test_efficiency_can_be_1(): void
    {
        $this->assertSame(self::DR_MM, (new IrrigationAmount)->gross(self::DR_MM, 1));
    }

    #[DataProvider('wrongEfficiencies')]
    public function test_gross_needs_a_correct_efficiency(float $efficiency): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new IrrigationAmount)->gross(self::DR_MM, $efficiency);
    }

    #[DataProvider('wrongEfficiencies')]
    public function test_net_needs_a_correct_efficiency(float $efficiency): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new IrrigationAmount)->netFromHours(2, 12.12, $efficiency);
    }

    public static function wrongEfficiencies(): array
    {
        return [
            'zero' => [0],
            'negative' => [-0.7],
            'more than 1' => [1.2],
        ];
    }

    #[DataProvider('wrongFieldValues')]
    public function test_flow_needs_all_the_field_numbers(array $values, string $column, ?float $wrongValue): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("{$column} must be greater than 0.");

        (new IrrigationAmount)->flowPerDunum(new Field([...$values, $column => $wrongValue]));
    }

    public static function wrongFieldValues(): array
    {
        return [
            'empty row spacing' => [self::DRIP, 'row_spacing_m', null],
            'zero emitter spacing' => [self::DRIP, 'emitter_spacing_m', 0],
            'negative emitter flow' => [self::SPRINKLER, 'emitter_flow_lph', -4],
            'empty field flow' => [self::SURFACE, 'field_flow_m3h', null],
            'zero area' => [self::SURFACE, 'area_dunum', 0],
        ];
    }

    public function test_an_unknown_system_is_not_allowed(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new IrrigationAmount)->flowPerDunum(new Field(['irrigation_system' => 'other']));
    }
}
