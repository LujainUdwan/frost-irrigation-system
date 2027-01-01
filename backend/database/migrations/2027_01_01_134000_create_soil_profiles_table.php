<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soil_profiles', function (Blueprint $table) {
            $table->id();

            // unique: each field has one soil profile only
            $table->foreignId('field_id')->unique()->constrained()->cascadeOnDelete();

            // Soil water content (m3/m3) at field capacity and wilting point
            $table->decimal('theta_fc', 4, 3);
            $table->decimal('theta_wp', 4, 3);

            $table->enum('source', ['soilgrids', 'farmer_choice', 'lab_test']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soil_profiles');
    }
};
