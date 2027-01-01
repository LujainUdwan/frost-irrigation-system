<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_balance_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->cascadeOnDelete();
            $table->foreignId('season_id')->constrained('crop_seasons')->cascadeOnDelete();
            $table->date('date');

            // Crop coefficient and where it came from
            $table->decimal('kc', 5, 3);
            $table->enum('kc_source', ['ndvi', 'fao56_table']);

            // Crop water use, before and after water stress (ks)
            $table->decimal('etc_mm', 5, 2);
            $table->decimal('ks', 4, 3);
            $table->decimal('etc_adj_mm', 5, 2);

            // Water that entered the soil
            $table->decimal('p_eff_mm', 6, 2);
            $table->decimal('irrigation_mm', 6, 2);

            // Root depth and allowed water depletion on this day
            $table->decimal('zr_m', 5, 3);
            $table->decimal('p', 4, 3);

            // Total water, easily used water, and missing water in the root zone
            $table->decimal('taw_mm', 6, 2);
            $table->decimal('raw_mm', 6, 2);
            $table->decimal('dr_mm', 6, 2);
            $table->timestamps();

            // One row for each field in each day
            $table->unique(['field_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_balance_daily');
    }
};
