<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ndvi_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            // Empty when clouds cover the field
            $table->decimal('ndvi', 5, 4)->nullable();
            $table->decimal('cloud_pct', 5, 2);

            // Only valid images are used to calculate Kc
            $table->boolean('is_valid');
            $table->timestamps();

            // One image for each field in each day
            $table->unique(['field_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ndvi_observations');
    }
};
