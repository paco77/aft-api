<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foods', function (Blueprint $table) {
            if (!Schema::hasColumn('foods', 'food_exchange_group_id')) {
                $table->foreignId('food_exchange_group_id')
                    ->nullable()
                    ->after('food_category_id')
                    ->constrained('food_exchange_groups')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('foods', 'food_exchange_subgroup_id')) {
                $table->foreignId('food_exchange_subgroup_id')
                    ->nullable()
                    ->after('food_exchange_group_id')
                    ->constrained('food_exchange_subgroups')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('foods', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
            if (!Schema::hasColumn('foods', 'gross_weight')) {
                $table->decimal('gross_weight', 8, 2)->nullable()->after('gram_weight');
            }
            if (!Schema::hasColumn('foods', 'edible_portion_pct')) {
                $table->decimal('edible_portion_pct', 5, 2)->nullable()->after('gross_weight');
            }
            if (!Schema::hasColumn('foods', 'edible_weight')) {
                $table->decimal('edible_weight', 8, 2)->nullable()->after('edible_portion_pct');
            }
            if (!Schema::hasColumn('foods', 'fiber')) {
                $table->decimal('fiber', 8, 2)->default(0)->after('fat');
            }
            if (!Schema::hasColumn('foods', 'sodium')) {
                $table->decimal('sodium', 8, 2)->default(0)->after('fiber');
            }
            if (!Schema::hasColumn('foods', 'fiber_per_100g')) {
                $table->decimal('fiber_per_100g', 8, 2)->nullable()->after('sodium');
            }
            if (!Schema::hasColumn('foods', 'sodium_per_100g')) {
                $table->decimal('sodium_per_100g', 8, 2)->nullable()->after('fiber_per_100g');
            }
            if (!Schema::hasColumn('foods', 'grams_per_equivalent')) {
                $table->decimal('grams_per_equivalent', 8, 2)->nullable()->after('sodium_per_100g');
            }
            if (!Schema::hasColumn('foods', 'equivalents_per_portion')) {
                $table->decimal('equivalents_per_portion', 8, 2)->nullable()->after('grams_per_equivalent');
            }
            if (!Schema::hasColumn('foods', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('equivalents_per_portion');
            }

            $table->index(['food_exchange_group_id', 'is_active'], 'foods_exchange_group_active_idx');
        });
    }

    public function down(): void
    {
        Schema::table('foods', function (Blueprint $table) {
            $table->dropIndex('foods_exchange_group_active_idx');

            if (Schema::hasColumn('foods', 'food_exchange_subgroup_id')) {
                $table->dropConstrainedForeignId('food_exchange_subgroup_id');
            }
            if (Schema::hasColumn('foods', 'food_exchange_group_id')) {
                $table->dropConstrainedForeignId('food_exchange_group_id');
            }

            $columns = array_values(array_filter([
                'description',
                'gross_weight',
                'edible_portion_pct',
                'edible_weight',
                'fiber',
                'sodium',
                'fiber_per_100g',
                'sodium_per_100g',
                'grams_per_equivalent',
                'equivalents_per_portion',
                'is_active',
            ], fn (string $col) => Schema::hasColumn('foods', $col)));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
