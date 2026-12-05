<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('client_progress_logs', 'request_review_questionnaire')) {
            Schema::table('client_progress_logs', function (Blueprint $table) {
                $table->boolean('request_review_questionnaire')->default(false)->after('comments');
            });
        }

        if (!Schema::hasColumn('client_progress_logs', 'review_questionnaire_id')) {
            Schema::table('client_progress_logs', function (Blueprint $table) {
                $table->unsignedBigInteger('review_questionnaire_id')->nullable()->after('request_review_questionnaire');
                $table->index('review_questionnaire_id');
            });
        }

        if (!Schema::hasColumn('client_progress_logs', 'review_questionnaire_completed_at')) {
            Schema::table('client_progress_logs', function (Blueprint $table) {
                $table->timestamp('review_questionnaire_completed_at')->nullable()->after('review_questionnaire_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('client_progress_logs', function (Blueprint $table) {
            if (Schema::hasColumn('client_progress_logs', 'review_questionnaire_completed_at')) {
                $table->dropColumn('review_questionnaire_completed_at');
            }
            if (Schema::hasColumn('client_progress_logs', 'review_questionnaire_id')) {
                $table->dropColumn('review_questionnaire_id');
            }
            if (Schema::hasColumn('client_progress_logs', 'request_review_questionnaire')) {
                $table->dropColumn('request_review_questionnaire');
            }
        });
    }
};
