<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coach_questionnaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type', 30)->default('onboarding'); // onboarding (nuevos clientes) | review (cada revisión)
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['coach_id', 'type']);
        });

        Schema::create('questionnaire_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_questionnaire_id')->constrained('coach_questionnaires')->cascadeOnDelete();
            $table->text('question_text');
            $table->string('question_type', 30)->default('open'); // open | checkbox
            $table->json('options')->nullable(); // Opciones para preguntas tipo checkbox
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['coach_questionnaire_id', 'sort_order']);
        });

        Schema::create('questionnaire_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_questionnaire_id')->constrained('coach_questionnaires')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('client_progress_log_id')->nullable()->constrained('client_progress_logs')->nullOnDelete();
            $table->json('answers');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['coach_questionnaire_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questionnaire_responses');
        Schema::dropIfExists('questionnaire_questions');
        Schema::dropIfExists('coach_questionnaires');
    }
};
