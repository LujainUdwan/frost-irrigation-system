<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\Field;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmFieldTest extends TestCase
{
    use RefreshDatabase;

    private function createField(): Field
    {
        $farm = Farm::create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Deir Alla Farm',
            'latitude' => 32.19,
            'longitude' => 35.62,
        ]);

        return $farm->fields()->create([
            'name' => 'Field 1',
            'boundary' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [35.6200, 32.1900],
                    [35.6210, 32.1900],
                    [35.6210, 32.1905],
                    [35.6200, 32.1900],
                ]],
            ],
            'area_dunum' => 5,
            'irrigation_system' => 'drip',
            'row_spacing_m' => 1,
            'emitter_spacing_m' => 0.33,
            'emitter_flow_lph' => 4,
            'efficiency' => 0.70,
        ]);
    }

    public function test_a_field_belongs_to_a_farm(): void
    {
        $field = $this->createField()->fresh();

        $this->assertSame('Deir Alla Farm', $field->farm->name);
        $this->assertSame(1, $field->farm->fields()->count());
    }

    public function test_the_field_boundary_is_saved_as_a_polygon(): void
    {
        $field = $this->createField()->fresh();

        $this->assertSame('Polygon', $field->boundary['type']);
        $this->assertCount(4, $field->boundary['coordinates'][0]);
    }

    public function test_deleting_a_farm_deletes_its_fields(): void
    {
        $field = $this->createField();

        $field->farm->delete();

        $this->assertSame(0, Field::count());
    }
}