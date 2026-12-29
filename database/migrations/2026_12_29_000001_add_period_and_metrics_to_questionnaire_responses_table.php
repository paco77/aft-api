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
            $table->unsignedSmallInteger('period_year')->nullable()->after('client_progress_log_id');
            $table->unsignedTinyInteger('period_month')->nullable()->after('period_year');
            $table->string('period_key', 7)->nullable()->after('period_month');
            $table->foreignId('nutrition_plan_id')
                ->nullable()
                ->after('period_key')
                ->constrained('nutrition_plans', 'id', 'qr_nutrition_plan_fk')
                ->nullOnDelete();
            $table->boolean('is_closed')->default(false)->after('nutrition_plan_id');
            $table->timestamp('closed_at')->nullable()->after('is_closed');

            // Métricas de tendencia (escala 1-10)
            $table->decimal('metric_adherence', 4, 1)->nullable()->after('closed_at');
            $table->decimal('metric_hunger', 4, 1)->nullable()->after('metric_adherence');
            $table->decimal('metric_digestion', 4, 1)->nullable()->after('metric_hunger');
            $table->decimal('metric_hydration', 4, 1)->nullable()->after('metric_digestion');
            $table->decimal('metric_energy', 4, 1)->nullable()->after('metric_hydration');

            $table->index(['coach_questionnaire_id', 'client_id', 'period_key'], 'qr_q_client_period_idx');
            $table->index(['client_id', 'period_key'], 'qr_client_period_idx');
        });

        // Backfill non-destructive para respuestas históricas existentes
        $existing = DB::table('questionnaire_responses')->select('id', 'submitted_at', 'created_at')->get();
        foreach ($existing as $row) {
            $ts = $row->submitted_at ?: $row->created_at;
            if ($ts) {
                $dt = \Carbon\Carbon::parse($ts);
                DB::table('questionnaire_responses')
                    ->where('id', $row->id)
                    ->update([
                        'period_year' => (int) $dt->year,
                        'period_month' => (int) $dt->month,
                        'period_key' => $dt->format('Y-m'),
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('questionnaire_responses', function (Blueprint $table) {
            $table->dropIndex('qr_q_client_period_idx');
            $table->dropIndex('qr_client_period_idx');
            $table->dropForeign('qr_nutrition_plan_fk');
            $table->dropColumn([
                'period_year',
                'period_month',
                'period_key',
                'nutrition_plan_id',
                'is_closed',
                'closed_at',
                'metric_adherence',
                'metric_hunger',
                'metric_digestion',
                'metric_hydration',
                'metric_energy',
            ]);
        });
    }
};
