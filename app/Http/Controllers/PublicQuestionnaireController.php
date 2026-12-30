<?php

namespace App\Http\Controllers;

use App\Models\CoachQuestionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireResponse;
use App\Models\User;
use App\Services\QuestionnaireEvaluationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;

class PublicQuestionnaireController extends Controller
{
    public function __construct(
        protected QuestionnaireEvaluationService $evaluationService
    ) {}

    public function show(Request $request, CoachQuestionnaire $questionnaire, User $client)
    {
        if (!$questionnaire->is_active) {
            abort(404, 'Este cuestionario ya no está disponible.');
        }

        if ($client->coach_id && (int) $questionnaire->coach_id !== (int) $client->coach_id) {
            abort(403, 'Este cuestionario no corresponde a tu coach.');
        }

        $questionnaire->load(['coach', 'questions']);

        $period = $this->evaluationService->resolvePeriod($request->query('period'));
        $existingResponse = $this->evaluationService->findForPeriod($questionnaire, $client->id, $period['period_key']);
        $isClosed = (bool) ($existingResponse?->is_closed ?? false);

        // Pre-cargar respuestas existentes si el periodo sigue abierto (por ID o por texto como respaldo)
        $existingAnswersByQuestion = [];
        if ($existingResponse && is_array($existingResponse->answers)) {
            $byText = [];
            foreach ($existingResponse->answers as $ans) {
                if (!empty($ans['question_id'])) {
                    $existingAnswersByQuestion[(int) $ans['question_id']] = $ans;
                }
                if (!empty($ans['question_text'])) {
                    $byText[mb_strtolower(trim((string) $ans['question_text']))] = $ans;
                }
            }
            foreach ($questionnaire->questions as $q) {
                if (!isset($existingAnswersByQuestion[$q->id])) {
                    $key = mb_strtolower(trim((string) $q->question_text));
                    if (isset($byText[$key])) {
                        $existingAnswersByQuestion[$q->id] = $byText[$key];
                    }
                }
            }
        }

        $previousSubmissionsCount = QuestionnaireResponse::where('coach_questionnaire_id', $questionnaire->id)
            ->where('client_id', $client->id)
            ->count();

        $submitUrl = URL::signedRoute('questionnaires.public.submit', [
            'questionnaire' => $questionnaire->id,
            'client' => $client->id,
            'period' => $period['period_key'],
        ], absolute: false);

        return view('questionnaires.public_form', compact(
            'questionnaire',
            'client',
            'submitUrl',
            'previousSubmissionsCount',
            'period',
            'existingResponse',
            'existingAnswersByQuestion',
            'isClosed'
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

        $periodKey = $request->input('period_key') ?: $request->query('period');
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

                if ($question->is_required && count($selected) === 0) {
                    return redirect()
                        ->to(URL::signedRoute('questionnaires.public.show', [
                            'questionnaire' => $questionnaire->id,
                            'client' => $client->id,
                            'period' => $periodKey ?: now()->format('Y-m'),
                        ], absolute: false))
                        ->with('error', "Debes seleccionar al menos una opción en la pregunta obligatoria: \"{$question->question_text}\".");
                }

                $structuredAnswers[] = [
                    'question_id' => $question->id,
                    'question_text' => $question->question_text,
                    'question_type' => $question->question_type,
                    'answer_text' => null,
                    'selected_options' => $selected,
                ];
            } else {
                $text = is_string($val) ? trim($val) : '';

                if ($question->is_required && $text === '') {
                    return redirect()
                        ->to(URL::signedRoute('questionnaires.public.show', [
                            'questionnaire' => $questionnaire->id,
                            'client' => $client->id,
                            'period' => $periodKey ?: now()->format('Y-m'),
                        ], absolute: false))
                        ->with('error', "La pregunta obligatoria \"{$question->question_text}\" no puede quedar vacía.");
                }

                $structuredAnswers[] = [
                    'question_id' => $question->id,
                    'question_text' => $question->question_text,
                    'question_type' => $question->question_type,
                    'answer_text' => $text,
                    'selected_options' => [],
                ];
            }
        }

        try {
            $saved = $this->evaluationService->saveForPeriod(
                $questionnaire,
                $client,
                $structuredAnswers,
                $periodKey
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->to(URL::signedRoute('questionnaires.public.show', [
                    'questionnaire' => $questionnaire->id,
                    'client' => $client->id,
                    'period' => $periodKey ?: now()->format('Y-m'),
                ], absolute: false))
                ->with('error', $e->getMessage());
        }

        return view('questionnaires.public_thanks', [
            'questionnaire' => $questionnaire,
            'client' => $client,
            'period' => $saved['period'],
            'wasUpdated' => $saved['was_updated'],
        ]);
    }
}
