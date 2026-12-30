<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientProgressLog;
use App\Models\CoachQuestionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireResponse;
use App\Models\User;
use App\Services\QuestionnaireEvaluationService;
use App\Services\QuestionnairePdfParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class QuestionnaireController extends Controller
{
    /**
     * Lista cuestionarios:
     * - Cliente: cuestionarios activos de su coach (filtrable por ?type=onboarding|review) con estado de respuesta.
     * - Coach: sus propios cuestionarios (activos e inactivos).
     * - Admin: todos los cuestionarios (filtrable por ?coach_id= y ?type=).
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $type = $request->query('type');

        $query = CoachQuestionnaire::with('questions')->withCount('responses')->latest();

        if ($type && in_array($type, [CoachQuestionnaire::TYPE_ONBOARDING, CoachQuestionnaire::TYPE_REVIEW])) {
            $query->where('type', $type);
        }

        if (in_array($user->role, ['client', 'usuario'], true)) {
            if (!$user->coach_id) {
                return response()->json([]);
            }
            $query->where('coach_id', $user->coach_id)->where('is_active', true);

            $questionnaires = $query->get();
            $clientResponses = QuestionnaireResponse::where('client_id', $user->id)
                ->whereIn('coach_questionnaire_id', $questionnaires->pluck('id'))
                ->latest('submitted_at')
                ->get()
                ->groupBy('coach_questionnaire_id');

            return response()->json($questionnaires->map(function ($q) use ($clientResponses) {
                $resps = $clientResponses->get($q->id, collect());
                return [
                    'id' => $q->id,
                    'coach_id' => $q->coach_id,
                    'title' => $q->title,
                    'description' => $q->description,
                    'type' => $q->type,
                    'type_label' => $q->type_label,
                    'is_active' => $q->is_active,
                    'already_submitted' => $resps->isNotEmpty(),
                    'submissions_count' => $resps->count(),
                    'last_submitted_at' => $resps->first()?->submitted_at,
                    'questions' => $q->questions,
                ];
            }));
        }

        if ($user->role === 'coach') {
            $query->where('coach_id', $user->id);
        } elseif ($request->filled('coach_id')) {
            $query->where('coach_id', $request->query('coach_id'));
        }

        return response()->json($query->get());
    }

    public function show(Request $request, CoachQuestionnaire $questionnaire)
    {
        $user = $request->user();

        if (in_array($user->role, ['client', 'usuario'], true)) {
            $hasPendingAlert = ClientProgressLog::where('client_id', $user->id)
                ->where('review_questionnaire_id', $questionnaire->id)
                ->where('request_review_questionnaire', true)
                ->whereNull('review_questionnaire_completed_at')
                ->exists();
            $belongsToCoach = $user->coach_id && (int) $questionnaire->coach_id === (int) $user->coach_id;
            if ((!$belongsToCoach && !$hasPendingAlert) || !$questionnaire->is_active) {
                return response()->json(['message' => 'No tienes acceso a este cuestionario.'], 403);
            }
        } elseif ($user->role === 'coach' && (int) $questionnaire->coach_id !== (int) $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $questionnaire->load('questions');

        return response()->json($questionnaire);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'super_admin', 'coach'])) {
            return response()->json(['message' => 'Solo coaches y administradores pueden crear cuestionarios.'], 403);
        }

        $validated = $this->validatePayload($request);

        $questionnaire = DB::transaction(function () use ($validated, $user) {
            $q = CoachQuestionnaire::create([
                'coach_id' => $user->id,
                'title' => trim($validated['title']),
                'description' => !empty($validated['description']) ? trim($validated['description']) : null,
                'type' => $validated['type'],
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            foreach (array_values($validated['questions']) as $index => $qData) {
                $q->questions()->create([
                    'question_text' => trim($qData['question_text']),
                    'question_type' => $qData['question_type'],
                    'options' => $qData['question_type'] === QuestionnaireQuestion::TYPE_CHECKBOX ? $qData['options'] : null,
                    'is_required' => (bool) ($qData['is_required'] ?? false),
                    'sort_order' => $index,
                ]);
            }

            return $q;
        });

        return response()->json($questionnaire->load('questions'), 201);
    }

    public function update(Request $request, CoachQuestionnaire $questionnaire)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'super_admin', 'coach'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->role === 'coach' && (int) $questionnaire->coach_id !== (int) $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $this->validatePayload($request);

        DB::transaction(function () use ($questionnaire, $validated) {
            $questionnaire->update([
                'title' => trim($validated['title']),
                'description' => !empty($validated['description']) ? trim($validated['description']) : null,
                'type' => $validated['type'],
                'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $questionnaire->is_active,
            ]);

            $existingById = $questionnaire->questions()->get()->keyBy('id');
            $keptIds = [];

            foreach (array_values($validated['questions']) as $index => $qData) {
                $payload = [
                    'question_text' => trim($qData['question_text']),
                    'question_type' => $qData['question_type'],
                    'options' => $qData['question_type'] === QuestionnaireQuestion::TYPE_CHECKBOX ? $qData['options'] : null,
                    'is_required' => (bool) ($qData['is_required'] ?? false),
                    'sort_order' => $index,
                ];

                $incomingId = !empty($qData['id']) ? (int) $qData['id'] : null;
                if ($incomingId && $existingById->has($incomingId)) {
                    $existingById->get($incomingId)->update($payload);
                    $keptIds[] = $incomingId;
                } else {
                    $created = $questionnaire->questions()->create($payload);
                    $keptIds[] = $created->id;
                }
            }

            $questionnaire->questions()->whereNotIn('id', $keptIds)->delete();
        });

        return response()->json($questionnaire->fresh()->load('questions'));
    }

    public function destroy(Request $request, CoachQuestionnaire $questionnaire)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'super_admin', 'coach'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->role === 'coach' && (int) $questionnaire->coach_id !== (int) $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $questionnaire->delete();

        return response()->json(['message' => 'Cuestionario eliminado correctamente.']);
    }

    /**
     * Importa un PDF temporalmente, extrae preguntas y crea el cuestionario (o devuelve el preview)
     * eliminando el archivo PDF inmediatamente después de procesarlo.
     */
    public function importPdf(Request $request, QuestionnairePdfParser $parser)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'super_admin', 'coach'])) {
            return response()->json(['message' => 'Solo coaches y administradores pueden importar cuestionarios.'], 403);
        }

        $request->validate([
            'pdf_file' => 'required|file|mimes:pdf|max:10240',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'type' => ['nullable', Rule::in([CoachQuestionnaire::TYPE_ONBOARDING, CoachQuestionnaire::TYPE_REVIEW])],
            'create_directly' => 'nullable|boolean',
        ]);

        $uploaded = $request->file('pdf_file');
        $originalBaseName = pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME);
        $titleSuggestion = trim(preg_replace('/[_\-]+/', ' ', $originalBaseName)) ?: 'Cuestionario Importado';

        $storedPath = $uploaded->store('temp_questionnaires', 'local');
        $fullPath = Storage::disk('local')->path($storedPath);

        try {
            $questions = $parser->parseFile($fullPath);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'No se pudo leer el contenido del archivo PDF.',
            ], 422);
        } finally {
            Storage::disk('local')->delete($storedPath);
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }

        if (empty($questions)) {
            return response()->json([
                'message' => 'No se detectaron preguntas en el PDF. Verifica que contenga texto seleccionable.',
            ], 422);
        }

        if ($request->boolean('create_directly', true)) {
            $title = trim((string) $request->input('title')) ?: $titleSuggestion;
            $type = $request->input('type') ?: CoachQuestionnaire::TYPE_ONBOARDING;

            $questionnaire = DB::transaction(function () use ($user, $title, $request, $type, $questions) {
                $q = CoachQuestionnaire::create([
                    'coach_id' => $user->id,
                    'title' => $title,
                    'description' => !empty($request->input('description')) ? trim((string) $request->input('description')) : null,
                    'type' => $type,
                    'is_active' => true,
                ]);

                foreach (array_values($questions) as $index => $qData) {
                    $q->questions()->create([
                        'question_text' => trim($qData['question_text']),
                        'question_type' => $qData['question_type'],
                        'options' => $qData['question_type'] === QuestionnaireQuestion::TYPE_CHECKBOX ? $qData['options'] : null,
                        'is_required' => (bool) ($qData['is_required'] ?? false),
                        'sort_order' => $index,
                    ]);
                }

                return $q;
            });

            return response()->json([
                'questionnaire' => $questionnaire->load('questions'),
                'pdf_deleted' => true,
            ], 201);
        }

        return response()->json([
            'title_suggestion' => $titleSuggestion,
            'questions' => $questions,
            'total_count' => count($questions),
            'pdf_deleted' => true,
        ]);
    }

    /**
     * Enviar respuestas de un cuestionario (cliente o coach en nombre de su cliente).
     */
    public function submitResponse(Request $request, CoachQuestionnaire $questionnaire)
    {
        $user = $request->user();
        $questionnaire->load('questions');

        $isClientUser = in_array($user->role, ['client', 'usuario'], true);

        if ($isClientUser) {
            $hasPendingAlertForQuestionnaire = ClientProgressLog::where('client_id', $user->id)
                ->where('review_questionnaire_id', $questionnaire->id)
                ->where('request_review_questionnaire', true)
                ->whereNull('review_questionnaire_completed_at')
                ->exists();

            $belongsToCoach = $user->coach_id && (int) $questionnaire->coach_id === (int) $user->coach_id;

            if ((!$belongsToCoach && !$hasPendingAlertForQuestionnaire) || !$questionnaire->is_active) {
                return response()->json(['message' => 'No tienes acceso a este cuestionario.'], 403);
            }
            $clientId = $user->id;
        } else {
            $request->validate([
                'client_id' => 'required|integer|exists:users,id',
            ]);
            $client = User::findOrFail($request->input('client_id'));
            if ($user->role === 'coach' && ((int) $questionnaire->coach_id !== (int) $user->id || (int) $client->coach_id !== (int) $user->id)) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            $clientId = $client->id;
        }

        $request->validate([
            'client_progress_log_id' => 'nullable|integer|exists:client_progress_logs,id',
            'answers' => 'present|array',
        ]);

        // Soporta mapa { question_id: valor } o lista [{ question_id, answer_text, selected_options }]
        $rawAnswers = $request->input('answers', []);
        $answersByQuestion = [];
        foreach ($rawAnswers as $key => $item) {
            if (is_array($item) && isset($item['question_id'])) {
                $answersByQuestion[(int) $item['question_id']] = $item;
            } else {
                $answersByQuestion[(int) $key] = $item;
            }
        }

        $structuredAnswers = [];
        foreach ($questionnaire->questions as $question) {
            $raw = $answersByQuestion[$question->id] ?? null;

            if ($question->question_type === QuestionnaireQuestion::TYPE_CHECKBOX) {
                $selectedRaw = is_array($raw) && array_key_exists('selected_options', $raw)
                    ? $raw['selected_options']
                    : (is_array($raw) ? $raw : []);

                $selected = array_values(array_filter(array_map(fn ($v) => trim((string) $v), (array) $selectedRaw), fn ($v) => $v !== ''));
                $allowedOptions = array_values(array_filter(array_map(fn ($v) => trim((string) $v), is_array($question->options) ? $question->options : []), fn ($v) => $v !== ''));
                $selected = array_values(array_intersect($selected, $allowedOptions));

                if ($question->is_required && count($selected) === 0) {
                    return response()->json([
                        'message' => "Debes seleccionar al menos una opción en: {$question->question_text}",
                        'errors' => ["answers.{$question->id}" => ["Pregunta obligatoria."]],
                    ], 422);
                }

                $structuredAnswers[] = [
                    'question_id' => $question->id,
                    'question_text' => $question->question_text,
                    'question_type' => $question->question_type,
                    'answer_text' => null,
                    'selected_options' => $selected,
                ];
            } else {
                $textRaw = is_array($raw) && array_key_exists('answer_text', $raw)
                    ? $raw['answer_text']
                    : (is_string($raw) ? $raw : '');
                $text = trim((string) $textRaw);

                if ($question->is_required && $text === '') {
                    return response()->json([
                        'message' => "La pregunta es obligatoria: {$question->question_text}",
                        'errors' => ["answers.{$question->id}" => ["Pregunta obligatoria."]],
                    ], 422);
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

        $client = User::findOrFail($clientId);
        $evaluationService = app(QuestionnaireEvaluationService::class);

        try {
            $saved = $evaluationService->saveForPeriod(
                $questionnaire,
                $client,
                $structuredAnswers,
                $request->input('period_key'),
                $request->filled('nutrition_plan_id') ? (int) $request->input('nutrition_plan_id') : null,
                is_array($request->input('metrics')) ? $request->input('metrics') : []
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 423);
        }

        $response = $saved['response'];
        if ($request->filled('client_progress_log_id') && !$response->client_progress_log_id) {
            $response->update(['client_progress_log_id' => (int) $request->input('client_progress_log_id')]);
        }

        return response()->json(
            $response->fresh()->load(['client:id,name,email', 'nutritionPlan:id,name,total_calories,target_calories']),
            $saved['was_updated'] ? 200 : 201
        );
    }

    /**
     * Devuelve las alertas pendientes de cuestionarios de seguimiento (revisión) para el cliente autenticado.
     */
    public function pendingAlerts(Request $request)
    {
        $user = $request->user();

        $pendingLogs = ClientProgressLog::with(['reviewQuestionnaire.questions'])
            ->where('client_id', $user->id)
            ->where('request_review_questionnaire', true)
            ->whereNull('review_questionnaire_completed_at')
            ->latest('recorded_at')
            ->latest('id')
            ->get();

        $alerts = [];
        foreach ($pendingLogs as $log) {
            $q = $log->reviewQuestionnaire;
            if (!$q || !$q->is_active) {
                continue;
            }
            $signedPath = URL::signedRoute('questionnaires.public.show', [
                'questionnaire' => $q->id,
                'client' => $user->id,
            ], absolute: false);

            $alerts[] = [
                'progress_log_id' => $log->id,
                'recorded_at' => $log->recorded_at,
                'evaluation_comments' => $log->comments,
                'questionnaire' => [
                    'id' => $q->id,
                    'title' => $q->title,
                    'description' => $q->description,
                    'type' => $q->type,
                    'type_label' => $q->type_label,
                    'questions' => $q->questions,
                ],
                'web_url' => url($signedPath),
            ];
        }

        return response()->json([
            'has_pending_review' => count($alerts) > 0,
            'count' => count($alerts),
            'pending_reviews' => $alerts,
        ]);
    }

    /**
     * Permite al coach (o admin) enviar una alerta al cliente para responder un cuestionario activo.
     */
    public function sendAlert(Request $request, User $client)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'super_admin', 'coach'])) {
            return response()->json(['message' => 'Solo coaches y administradores pueden enviar alertas.'], 403);
        }

        if ($user->role === 'coach' && (int) $client->coach_id !== (int) $user->id) {
            return response()->json(['message' => 'Solo puedes enviar alertas a tus propios clientes.'], 403);
        }

        $validated = $request->validate([
            'questionnaire_id' => 'required|integer|exists:coach_questionnaires,id',
        ]);

        $questionnaire = CoachQuestionnaire::where('id', $validated['questionnaire_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if ($user->role === 'coach' && (int) $questionnaire->coach_id !== (int) $user->id) {
            return response()->json(['message' => 'No tienes permiso para enviar este cuestionario.'], 403);
        }

        $existingAlert = ClientProgressLog::where('client_id', $client->id)
            ->where('review_questionnaire_id', $questionnaire->id)
            ->where('request_review_questionnaire', true)
            ->whereNull('review_questionnaire_completed_at')
            ->latest('id')
            ->first();

        if ($existingAlert) {
            $existingAlert->update([
                'recorded_at' => $existingAlert->recorded_at ?: now(),
                'updated_at' => now(),
            ]);
            $alertLog = $existingAlert->fresh();
        } else {
            $alertLog = ClientProgressLog::create([
                'client_id' => $client->id,
                'coach_id' => $client->coach_id ?: $user->id,
                'recorded_at' => now(),
                'comments' => "Cuestionario solicitado por tu coach: {$questionnaire->title}",
                'request_review_questionnaire' => true,
                'review_questionnaire_id' => $questionnaire->id,
                'review_questionnaire_completed_at' => null,
            ]);
        }

        return response()->json([
            'message' => "Alerta enviada a {$client->name} para contestar \"{$questionnaire->title}\".",
            'progress_log_id' => $alertLog->id,
            'questionnaire_id' => $questionnaire->id,
        ]);
    }

    /**
     * Devuelve los cuestionarios contestados por clientes que el coach aún no ha marcado como revisados.
     */
    public function coachPendingReviews(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'super_admin', 'coach'], true)) {
            return response()->json(['count' => 0, 'items' => []]);
        }

        $query = QuestionnaireResponse::with([
            'questionnaire:id,coach_id,title,type',
            'client:id,coach_id,name,email,profile_photo_path',
        ])
            ->whereNull('coach_viewed_at')
            ->latest('submitted_at')
            ->latest('id');

        if ($user->role === 'coach') {
            $query->where(function ($q) use ($user) {
                $q->whereHas('questionnaire', fn ($qq) => $qq->where('coach_id', $user->id))
                    ->orWhereHas('client', fn ($cq) => $cq->where('coach_id', $user->id));
            });
        }

        $responses = $query->limit(30)->get();

        $items = $responses->map(function (QuestionnaireResponse $resp) {
            return [
                'id' => $resp->id,
                'questionnaire_id' => $resp->coach_questionnaire_id,
                'questionnaire_title' => $resp->questionnaire?->title ?? 'Cuestionario',
                'questionnaire_type' => $resp->questionnaire?->type ?? 'onboarding',
                'questionnaire_type_label' => $resp->questionnaire?->type_label ?? 'Cuestionario',
                'client_id' => $resp->client_id,
                'client_name' => $resp->client?->name ?? 'Cliente',
                'client_email' => $resp->client?->email,
                'period_key' => $resp->period_key,
                'submitted_at' => $resp->submitted_at?->toIso8601String(),
                'answers' => $resp->answers ?? [],
            ];
        })->values();

        return response()->json([
            'count' => $items->count(),
            'items' => $items,
        ]);
    }

    /**
     * Marca una respuesta de cuestionario como revisada por el coach.
     */
    public function markResponseReviewed(Request $request, QuestionnaireResponse $response)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'super_admin', 'coach'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $response->loadMissing(['questionnaire:id,coach_id', 'client:id,coach_id']);

        if ($user->role === 'coach') {
            $ownsQuestionnaire = (int) ($response->questionnaire?->coach_id ?? 0) === (int) $user->id;
            $ownsClient = (int) ($response->client?->coach_id ?? 0) === (int) $user->id;
            if (!$ownsQuestionnaire && !$ownsClient) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $response->update([
            'coach_viewed_at' => now(),
        ]);

        return response()->json([
            'id' => $response->id,
            'coach_viewed_at' => $response->coach_viewed_at?->toIso8601String(),
            'message' => 'Cuestionario marcado como revisado.',
        ]);
    }

    /**
     * Consultar respuestas de un cuestionario.
     */
    public function responses(Request $request, CoachQuestionnaire $questionnaire)
    {
        $user = $request->user();

        if ($user->role === 'client') {
            if ((int) $questionnaire->coach_id !== (int) $user->coach_id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            $query = $questionnaire->responses()->where('client_id', $user->id);
        } elseif ($user->role === 'coach') {
            if ((int) $questionnaire->coach_id !== (int) $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            $query = $questionnaire->responses()->with('client:id,name,email');
            if ($request->filled('client_id')) {
                $query->where('client_id', $request->query('client_id'));
            }
        } else {
            $query = $questionnaire->responses()->with('client:id,name,email');
            if ($request->filled('client_id')) {
                $query->where('client_id', $request->query('client_id'));
            }
        }

        return response()->json($query->get());
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => ['required', Rule::in([CoachQuestionnaire::TYPE_ONBOARDING, CoachQuestionnaire::TYPE_REVIEW])],
            'is_active' => 'nullable|boolean',
            'questions' => 'required|array|min:1',
            'questions.*.question_text' => 'required|string|max:1000',
            'questions.*.question_type' => ['required', Rule::in([QuestionnaireQuestion::TYPE_OPEN, QuestionnaireQuestion::TYPE_CHECKBOX])],
            'questions.*.is_required' => 'nullable|boolean',
            'questions.*.options' => 'nullable|array',
            'questions.*.options.*' => 'nullable|string|max:255',
        ]);

        foreach ($validated['questions'] as $idx => &$q) {
            if ($q['question_type'] === QuestionnaireQuestion::TYPE_CHECKBOX) {
                $cleanOptions = array_values(array_filter(
                    array_map(fn ($opt) => trim((string) $opt), $q['options'] ?? []),
                    fn ($opt) => $opt !== ''
                ));

                if (count($cleanOptions) === 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "questions.{$idx}.options" => 'Las preguntas con opciones (check) deben incluir al menos una opción.',
                    ]);
                }

                $q['options'] = $cleanOptions;
            } else {
                $q['options'] = null;
            }
        }
        unset($q);

        return $validated;
    }
}
