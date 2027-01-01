<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weather_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            // Needed for the irrigation calculations
            $table->decimal('et0_mm', 5, 2);
            $table->decimal('precip_mm', 6, 2);

            // Needed for the frost warning
            $table->decimal('tmin_c', 5, 2);
            $table->decimal('tmax_c', 5, 2);
            $table->decimal('dew_point_c', 5, 2)->nullable();
            $table->decimal('wind_speed_ms', 5, 2)->nullable();
            $table->decimal('cloud_cover_pct', 5, 2)->nullable();

            // true: forecast for a coming day, false: a past day
            $table->boolean('is_forecast');
            $table->timestamps();

            // One row for each farm in each day
            $table->unique(['farm_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weather_daily');
    }
};
