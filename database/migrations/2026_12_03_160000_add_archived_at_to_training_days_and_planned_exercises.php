<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permite "archivar" días y ejercicios planificados que ya tienen sesiones registradas,
 * en lugar de eliminarlos al editar un plan (lo que borraba en cascada el historial).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('training_days', 'archived_at')) {
            Schema::table('training_days', function (Blueprint $table) {
                $table->timestamp('archived_at')->nullable()->index();
            });
        }

        if (!Schema::hasColumn('planned_exercises', 'archived_at')) {
            Schema::table('planned_exercises', function (Blueprint $table) {
                $table->timestamp('archived_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('training_days', 'archived_at')) {
            Schema::table('training_days', function (Blueprint $table) {
                $table->dropColumn('archived_at');
            });
        }

        if (Schema::hasColumn('planned_exercises', 'archived_at')) {
            Schema::table('planned_exercises', function (Blueprint $table) {
                $table->dropColumn('archived_at');
            });
        }
    }
};
