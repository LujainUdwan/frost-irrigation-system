<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crops', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en')->unique();

            // Crop coefficient in each growth stage
            $table->decimal('kc_ini', 4, 2);
            $table->decimal('kc_mid', 4, 2);
            $table->decimal('kc_end', 4, 2);

            // Length of each growth stage in days
            $table->unsignedSmallInteger('l_ini_days');
            $table->unsignedSmallInteger('l_dev_days');
            $table->unsignedSmallInteger('l_mid_days');
            $table->unsignedSmallInteger('l_late_days');

            // Root depth and allowed water depletion
            $table->decimal('zr_max_m', 4, 2);
            $table->decimal('p_table', 4, 2);

            // Line equation: Kc_r = a * NDVI + b
            $table->decimal('ndvi_kc_a', 6, 3);
            $table->decimal('ndvi_kc_b', 6, 3);

            $table->decimal('frost_critical_temp_c', 4, 1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crops');
    }
};