<?php

namespace App\Http\Controllers;

use App\Models\ClientProgressLog;
use App\Models\CoachQuestionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireResponse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class PublicQuestionnaireController extends Controller
{
    public function show(Request $request, CoachQuestionnaire $questionnaire, User $client)
    {
        if (!$questionnaire->is_active) {
            abort(404, 'Este cuestionario ya no está disponible.');
        }

        if ($client->coach_id && (int) $questionnaire->coach_id !== (int) $client->coach_id) {
            abort(403, 'Este cuestionario no corresponde a tu coach.');
        }

        $questionnaire->load(['coach', 'questions']);

        $previousSubmissionsCount = QuestionnaireResponse::where('coach_questionnaire_id', $questionnaire->id)
            ->where('client_id', $client->id)
            ->count();

        $submitUrl = URL::signedRoute('questionnaires.public.submit', [
            'questionnaire' => $questionnaire->id,
            'client' => $client->id,
        ], absolute: false);

        return view('questionnaires.public_form', compact(
            'questionnaire',
            'client',
            'submitUrl',
            'previousSubmissionsCount'
        ));
    }

    public function submit(Request $request, CoachQuestionnaire $questionnaire, User $client)
    {
        if (!$questionnaire->is_active) {
            abort(404, 'Este cuestionario ya no está disponible.');
        }

        if ($client->coach_id && (int) $questionnaire->coach_id !== (int) $client->coach_id) {
            abort(403, 'Este cuestionario no corresponde a tu coach.');
        }

        $questionnaire->load(['coach', 'questions']);

        $rawAnswers = $request->input('answers', []);
        $structuredAnswers = [];

        foreach ($questionnaire->questions as $question) {
            $val = $rawAnswers[$question->id] ?? null;

            if ($question->question_type === QuestionnaireQuestion::TYPE_CHECKBOX) {
                $selected = is_array($val)
                    ? array_values(array_filter(array_map('trim', $val), fn ($v) => $v !== ''))
                    : [];
                $allowedOptions = is_array($question->options) ? $question->options : [];
                $selected = array_values(array_intersect($selected, $allowedOptions));

                $structuredAnswers[] = [
                    'question_id' => $question->id,
                    'question_text' => $question->question_text,
                    'question_type' => $question->question_type,
                    'answer_text' => null,
                    'selected_options' => $selected,
                ];
            } else {
                $text = is_string($val) ? trim($val) : '';

                $structuredAnswers[] = [
                    'question_id' => $question->id,
                    'question_text' => $question->question_text,
                    'question_type' => $question->question_type,
                    'answer_text' => $text,
                    'selected_options' => [],
                ];
            }
        }

        $response = QuestionnaireResponse::create([
            'coach_questionnaire_id' => $questionnaire->id,
            'client_id' => $client->id,
            'answers' => $structuredAnswers,
            'submitted_at' => now(),
        ]);

        // Marcar alerta de revisión como completada si estaba pendiente para este cliente
        $pendingLog = ClientProgressLog::where('client_id', $client->id)
            ->where('request_review_questionnaire', true)
            ->whereNull('review_questionnaire_completed_at')
            ->where(function ($q) use ($questionnaire) {
                $q->where('review_questionnaire_id', $questionnaire->id)
                  ->orWhereNull('review_questionnaire_id');
            })
            ->latest('recorded_at')
            ->latest('id')
            ->first();

        if ($pendingLog && ($questionnaire->type === CoachQuestionnaire::TYPE_REVIEW || (int) $pendingLog->review_questionnaire_id === (int) $questionnaire->id)) {
            $pendingLog->update(['review_questionnaire_completed_at' => now()]);
            $response->update(['client_progress_log_id' => $pendingLog->id]);
        }

        return view('questionnaires.public_thanks', compact('questionnaire', 'client'));
    }
}
