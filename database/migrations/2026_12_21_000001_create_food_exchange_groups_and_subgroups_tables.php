<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_exchange_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('short_name', 40)->nullable();
            $table->string('color', 20)->nullable();
            $table->decimal('calories_per_eq', 8, 2)->default(0);
            $table->decimal('protein_per_eq', 8, 2)->default(0);
            $table->decimal('carbs_per_eq', 8, 2)->default(0);
            $table->decimal('fat_per_eq', 8, 2)->default(0);
            $table->decimal('fiber_per_eq', 8, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('food_exchange_subgroups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_exchange_group_id')
                ->constrained('food_exchange_groups')
                ->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['food_exchange_group_id', 'slug'], 'fes_group_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_exchange_subgroups');
        Schema::dropIfExists('food_exchange_groups');
    }
};
