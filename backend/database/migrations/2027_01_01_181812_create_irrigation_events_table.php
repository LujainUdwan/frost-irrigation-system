<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('irrigation_events', function (Blueprint $table) {
            $table->id();

            // Empty when the farmer irrigated without a recommendation
            $table->foreignId('recommendation_id')->nullable()
                ->constrained('irrigation_recommendations')->nullOnDelete();

            $table->foreignId('field_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('hours', 5, 2)->nullable();
            $table->decimal('amount_mm', 6, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('irrigation_events');
    }
};
