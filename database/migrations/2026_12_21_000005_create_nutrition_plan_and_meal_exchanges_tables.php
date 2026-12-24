<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nutrition_plan_exchanges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nutrition_plan_id')->constrained('nutrition_plans')->cascadeOnDelete();
            $table->foreignId('food_exchange_group_id')->constrained('food_exchange_groups')->cascadeOnDelete();
            $table->decimal('daily_equivalents', 6, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['nutrition_plan_id', 'food_exchange_group_id'], 'npe_plan_group_unique');
        });

        Schema::create('nutrition_meal_exchanges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nutrition_plan_meal_id')->constrained('nutrition_plan_meals')->cascadeOnDelete();
            $table->foreignId('food_exchange_group_id')->constrained('food_exchange_groups')->cascadeOnDelete();
            $table->unsignedTinyInteger('option')->default(1);
            $table->decimal('equivalents', 6, 2)->default(0);
            $table->boolean('is_interchangeable')->default(true);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['nutrition_plan_meal_id', 'food_exchange_group_id', 'option'],
                'nme_meal_group_opt_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nutrition_meal_exchanges');
        Schema::dropIfExists('nutrition_plan_exchanges');
    }
};
