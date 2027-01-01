<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('boundary');
            $table->decimal('area_dunum', 8, 2);
            $table->boolean('is_greenhouse')->default(false);
            $table->enum('irrigation_system', ['drip', 'sprinkler', 'surface']);

            // Drip and sprinkler only
            $table->decimal('row_spacing_m', 5, 2)->nullable();
            $table->decimal('emitter_spacing_m', 5, 2)->nullable();
            $table->decimal('emitter_flow_lph', 8, 2)->nullable();

            // Surface only
            $table->decimal('field_flow_m3h', 8, 2)->nullable();

            $table->decimal('efficiency', 3, 2);

            // Terrain values for the frost model
            $table->decimal('elevation_m', 7, 2)->nullable();
            $table->decimal('relative_elevation_m', 7, 2)->nullable();
            $table->decimal('slope_deg', 4, 2)->nullable();
            $table->decimal('sky_view_factor', 4, 3)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fields');
    }
};