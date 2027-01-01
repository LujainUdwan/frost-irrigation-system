<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('frost_forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->cascadeOnDelete();
            $table->date('night_date');

            // Raw: from the weather forecast. Corrected: from the Python model
            $table->decimal('tmin_raw_c', 5, 2);
            $table->decimal('tmin_corrected_c', 5, 2)->nullable();

            // From 0 to 1, for example 0.8 means 80%
            $table->decimal('frost_probability', 4, 3)->nullable();

            $table->enum('risk_level', ['low', 'medium', 'high']);
            $table->string('model_version')->nullable();
            $table->timestamps();

            // One forecast for each field in each night
            $table->unique(['field_id', 'night_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('frost_forecasts');
    }
};
