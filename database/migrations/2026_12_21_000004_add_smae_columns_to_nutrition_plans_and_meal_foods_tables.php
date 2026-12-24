<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nutrition_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('nutrition_plans', 'modality')) {
                $table->string('modality', 20)->default('grams')->after('objective');
            }
            if (!Schema::hasColumn('nutrition_plans', 'status')) {
                $table->string('status', 20)->default('published')->after('modality');
            }
            if (!Schema::hasColumn('nutrition_plans', 'current_version')) {
                $table->unsignedInteger('current_version')->default(1)->after('status');
            }
            if (!Schema::hasColumn('nutrition_plans', 'target_fiber')) {
                $table->decimal('target_fiber', 8, 2)->nullable()->after('total_fat');
            }
            if (!Schema::hasColumn('nutrition_plans', 'total_fiber')) {
                $table->decimal('total_fiber', 8, 2)->default(0)->after('target_fiber');
            }
            if (!Schema::hasColumn('nutrition_plans', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('current_version');
            }

            $table->index(['client_id', 'status'], 'np_client_status_idx');
            $table->index(['coach_id', 'modality'], 'np_coach_modality_idx');
        });

        Schema::table('meal_foods', function (Blueprint $table) {
            if (!Schema::hasColumn('meal_foods', 'food_id')) {
                $table->foreignId('food_id')
                    ->nullable()
                    ->after('option')
                    ->constrained('foods')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('meal_foods', 'food_exchange_group_id')) {
                $table->foreignId('food_exchange_group_id')
                    ->nullable()
                    ->after('food_id')
                    ->constrained('food_exchange_groups')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('meal_foods', 'equivalents')) {
                $table->decimal('equivalents', 6, 2)->nullable()->after('serving_unit');
            }
            if (!Schema::hasColumn('meal_foods', 'is_interchangeable')) {
                $table->boolean('is_interchangeable')->default(false)->after('equivalents');
            }
            if (!Schema::hasColumn('meal_foods', 'fiber')) {
                $table->decimal('fiber', 8, 2)->default(0)->after('fat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('meal_foods', function (Blueprint $table) {
            if (Schema::hasColumn('meal_foods', 'food_exchange_group_id')) {
                $table->dropConstrainedForeignId('food_exchange_group_id');
            }
            if (Schema::hasColumn('meal_foods', 'food_id')) {
                $table->dropConstrainedForeignId('food_id');
            }

            $mealCols = array_values(array_filter([
                'equivalents',
                'is_interchangeable',
                'fiber',
            ], fn (string $col) => Schema::hasColumn('meal_foods', $col)));

            if (!empty($mealCols)) {
                $table->dropColumn($mealCols);
            }
        });

        Schema::table('nutrition_plans', function (Blueprint $table) {
            $table->dropIndex('np_client_status_idx');
            $table->dropIndex('np_coach_modality_idx');

            $planCols = array_values(array_filter([
                'modality',
                'status',
                'current_version',
                'target_fiber',
                'total_fiber',
                'published_at',
            ], fn (string $col) => Schema::hasColumn('nutrition_plans', $col)));

            if (!empty($planCols)) {
                $table->dropColumn($planCols);
            }
        });
    }
};
