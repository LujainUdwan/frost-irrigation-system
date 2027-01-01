<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('irrigation_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->cascadeOnDelete();
            $table->foreignId('season_id')->constrained('crop_seasons')->cascadeOnDelete();
            $table->date('date');

            // Net: water the roots need. Gross: water to pump, with losses
            $table->decimal('net_mm', 6, 2);
            $table->decimal('gross_m3_per_dunum', 6, 2);
            $table->decimal('hours', 5, 2);

            $table->enum('time_of_day', ['early_morning', 'evening', 'night']);
            $table->text('reason');
            $table->enum('status', ['pending', 'done', 'skipped'])->default('pending');
            $table->timestamps();

            // One recommendation for each field in each day
            $table->unique(['field_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('irrigation_recommendations');
    }
};
