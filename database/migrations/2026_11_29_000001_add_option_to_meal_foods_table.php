<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('meal_foods') && !Schema::hasColumn('meal_foods', 'option')) {
            Schema::table('meal_foods', function (Blueprint $table) {
                $table->unsignedTinyInteger('option')->default(1)->after('nutrition_plan_meal_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('meal_foods') && Schema::hasColumn('meal_foods', 'option')) {
            Schema::table('meal_foods', function (Blueprint $table) {
                $table->dropColumn('option');
            });
        }
    }
};
