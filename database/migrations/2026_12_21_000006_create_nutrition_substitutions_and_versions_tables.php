<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('nutrition_plan_versions')) {
            Schema::create('nutrition_plan_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nutrition_plan_id')->constrained('nutrition_plans', 'id', 'npv_plan_fk')->cascadeOnDelete();
                $table->unsignedInteger('version_number');
                $table->string('status', 20)->default('published');
                $table->string('modality', 20)->default('grams');
                $table->foreignId('published_by')->nullable()->constrained('users', 'id', 'npv_user_fk')->nullOnDelete();
                $table->text('change_notes')->nullable();
                $table->longText('snapshot');
                $table->timestamp('published_at');
                $table->timestamps();

                $table->unique(['nutrition_plan_id', 'version_number'], 'npv_plan_version_unique');
            });
        }

        if (!Schema::hasTable('nutrition_substitution_groups')) {
            Schema::create('nutrition_substitution_groups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nutrition_plan_id')->constrained('nutrition_plans', 'id', 'nsg_plan_fk')->cascadeOnDelete();
                $table->foreignId('nutrition_plan_meal_id')->nullable()->constrained('nutrition_plan_meals', 'id', 'nsg_meal_fk')->cascadeOnDelete();
                $table->foreignId('food_exchange_group_id')->nullable()->constrained('food_exchange_groups', 'id', 'nsg_group_fk')->nullOnDelete();
                $table->string('name', 120);
                $table->decimal('equivalents', 6, 2)->default(1);
                $table->boolean('allow_combinations')->default(false);
                $table->text('restrictions')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['nutrition_plan_id', 'is_active'], 'nsg_plan_active_idx');
            });
        }

        if (!Schema::hasTable('nutrition_substitution_options')) {
            Schema::create('nutrition_substitution_options', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nutrition_substitution_group_id')
                    ->constrained('nutrition_substitution_groups', 'id', 'nso_sub_group_fk')
                    ->cascadeOnDelete();
                $table->foreignId('food_id')->nullable()->constrained('foods', 'id', 'nso_food_fk')->nullOnDelete();
                $table->string('combination_label', 180)->nullable();
                $table->json('combination_items')->nullable();
                $table->decimal('quantity', 8, 2)->nullable();
                $table->string('unit', 30)->default('g');
                $table->decimal('equivalents', 6, 2)->default(1);
                $table->boolean('is_combination')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['nutrition_substitution_group_id', 'is_active'], 'nso_group_active_idx');
            });
        }

        if (!Schema::hasTable('nutrition_patient_substitutions')) {
            Schema::create('nutrition_patient_substitutions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nutrition_plan_id')->constrained('nutrition_plans', 'id', 'nps_plan_fk')->cascadeOnDelete();
                $table->foreignId('nutrition_plan_version_id')
                    ->nullable()
                    ->constrained('nutrition_plan_versions', 'id', 'nps_version_fk')
                    ->nullOnDelete();
                $table->foreignId('nutrition_plan_meal_id')
                    ->nullable()
                    ->constrained('nutrition_plan_meals', 'id', 'nps_meal_fk')
                    ->nullOnDelete();
                $table->foreignId('nutrition_substitution_group_id')
                    ->constrained('nutrition_substitution_groups', 'id', 'nps_sub_group_fk')
                    ->cascadeOnDelete();
                $table->foreignId('nutrition_substitution_option_id')
                    ->constrained('nutrition_substitution_options', 'id', 'nps_sub_opt_fk')
                    ->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('users', 'id', 'nps_patient_fk')->cascadeOnDelete();
                $table->foreignId('original_food_id')->nullable()->constrained('foods', 'id', 'nps_orig_food_fk')->nullOnDelete();
                $table->decimal('applied_equivalents', 6, 2)->default(1);
                $table->timestamp('substituted_at');
                $table->string('notes')->nullable();
                $table->timestamps();

                $table->index(['patient_id', 'nutrition_plan_id', 'substituted_at'], 'nps_patient_plan_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nutrition_patient_substitutions');
        Schema::dropIfExists('nutrition_substitution_options');
        Schema::dropIfExists('nutrition_substitution_groups');
        Schema::dropIfExists('nutrition_plan_versions');
    }
};
