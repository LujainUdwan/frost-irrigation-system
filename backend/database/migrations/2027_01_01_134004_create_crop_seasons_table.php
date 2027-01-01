<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crop_seasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->cascadeOnDelete();

            // restrict: a crop that is used in a season cannot be deleted
            $table->foreignId('crop_id')->constrained()->restrictOnDelete();

            $table->date('planting_date')->nullable();

            // Empty harvest date means this is the current season
            $table->date('harvest_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crop_seasons');
    }
};
