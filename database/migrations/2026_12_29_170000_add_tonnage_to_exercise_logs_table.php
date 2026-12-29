<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('exercise_logs', 'tonnage')) {
            Schema::table('exercise_logs', function (Blueprint $table) {
                $table->decimal('tonnage', 12, 2)->default(0)->after('planned_exercise_id');
            });
        }

        // Backfill del tonelaje histórico (SUM(weight * reps)) para todos los exercise_logs existentes
        $totals = DB::table('set_logs')
            ->select('exercise_log_id', DB::raw('ROUND(COALESCE(SUM(COALESCE(weight, 0) * COALESCE(reps, 0)), 0), 2) as total_tonnage'))
            ->groupBy('exercise_log_id')
            ->get();

        foreach ($totals as $row) {
            DB::table('exercise_logs')
                ->where('id', $row->exercise_log_id)
                ->update(['tonnage' => (float) $row->total_tonnage]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('exercise_logs', 'tonnage')) {
            Schema::table('exercise_logs', function (Blueprint $table) {
                $table->dropColumn('tonnage');
            });
        }
    }
};
