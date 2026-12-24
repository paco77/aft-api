<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_exchange_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_id')->constrained('foods')->cascadeOnDelete();
            $table->foreignId('food_exchange_group_id')->constrained('food_exchange_groups')->cascadeOnDelete();
            $table->decimal('grams_per_equivalent', 8, 2);
            $table->string('household_measure', 100)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->timestamp('effective_from')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['food_id', 'is_current'], 'fed_food_current_idx');
            $table->index(['food_exchange_group_id', 'is_current'], 'fed_group_current_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_exchange_definitions');
    }
};
