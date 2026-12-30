<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questionnaire_responses', function (Blueprint $table) {
            $table->timestamp('coach_viewed_at')->nullable()->after('submitted_at');
            $table->index('coach_viewed_at', 'qr_coach_viewed_idx');
        });

        // Marcar respuestas históricas existentes como ya vistas para no generar alertas viejas
        DB::table('questionnaire_responses')
            ->whereNull('coach_viewed_at')
            ->update(['coach_viewed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('questionnaire_responses', function (Blueprint $table) {
            $table->dropIndex('qr_coach_viewed_idx');
            $table->dropColumn('coach_viewed_at');
        });
    }
};
