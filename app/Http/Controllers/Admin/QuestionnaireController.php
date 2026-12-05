<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientProgressLog;
use App\Models\CoachQuestionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireResponse;
use App\Models\User;
use App\Services\QuestionnairePdfParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class QuestionnaireController extends Controller
{
    private function authorizeAccess(?CoachQuestionnaire $questionnaire = null): void
    {
        $user = auth()->user();

        if (!in_array($user->role, ['admin', 'super_admin', 'coach'])) {
            abort(403, 'Solo coaches y administradores pueden gestionar cuestionarios.');
        }

        if ($questionnaire && $user->role === 'coach' && (int) $questionnaire->coach_id !== (int) $user->id) {
            abort(403, 'No tienes permiso para acceder a este cuestionario.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeAccess();

        $user = auth()->user();
        $query = CoachQuestionnaire::with(['coach', 'questions'])
            ->withCount(['questions', 'responses'])
            ->latest();

        if ($user->role === 'coach') {
            $query->where('coach_id', $user->id);
        }

        $questionnaires = $query->get();

        $onboardingQuestionnaires = $questionnaires->where('type', CoachQuestionnaire::TYPE_ONBOARDING)->values();
        $reviewQuestionnaires = $questionnaires->where('type', CoachQuestionnaire::TYPE_REVIEW)->values();

        return view('admin.questionnaires.index', compact(
            'questionnaires',
            'onboardingQuestionnaires',
            'reviewQuestionnaires'
        ));
    }

    public function create(Request $request)
    {
        $this->authorizeAccess();

        $defaultType = in_array($request->query('type'), [
            CoachQuestionnaire::TYPE_ONBOARDING,
            CoachQuestionnaire::TYPE_REVIEW,
        ]) ? $request->query('type') : CoachQuestionnaire::TYPE_ONBOARDING;

        return view('admin.questionnaires.create', compact('defaultType'));
    }

    public function store(Request $request)
    {
        $this->authorizeAccess();

        $validated = $this->validateQuestionnairePayload($request);

        $questionnaire = DB::transaction(function () use ($validated) {
            $q = CoachQuestionnaire::create([
                'coach_id' => auth()->id(),
                'title' => trim($validated['title']),
                'description' => !empty($validated['description']) ? trim($validated['description']) : null,
                'type' => $validated['type'],
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->syncQuestions($q, $validated['questions']);

            return $q;
        });

        return redirect()
            ->route('admin.questionnaires.show', $questionnaire)
            ->with('success', 'Cuestionario creado correctamente.');
    }

    public function show(CoachQuestionnaire $questionnaire)
    {
        $this->authorizeAccess($questionnaire);

        $questionnaire->load(['coach', 'questions', 'responses.client']);

        $clientQuery = User::where('role', 'client')->orderBy('name');
        if (auth()->user()->role === 'coach') {
            $clientQuery->where('coach_id', auth()->id());
        }
        $clients = $clientQuery->get();

        $clientShareLinks = [];
        foreach ($clients as $client) {
            $url = url(URL::signedRoute('questionnaires.public.show', [
                'questionnaire' => $questionnaire->id,
                'client' => $client->id,
            ], absolute: false));
            $phone = preg_replace('/[^0-9]/', '', (string) $client->phone);
            $waText = urlencode("Hola {$client->name}, por favor completa tu cuestionario \"{$questionnaire->title}\" desde este enlace: {$url}");
            $clientShareLinks[$client->id] = [
                'name' => $client->name,
                'url' => $url,
                'whatsapp_url' => $phone ? "https://wa.me/{$phone}?text={$waText}" : "https://wa.me/?text={$waText}",
            ];
        }

        return view('admin.questionnaires.show', compact('questionnaire', 'clients', 'clientShareLinks'));
    }

    public function edit(CoachQuestionnaire $questionnaire)
    {
        $this->authorizeAccess($questionnaire);

        $questionnaire->load('questions');

        return view('admin.questionnaires.edit', compact('questionnaire'));
    }

    public function update(Request $request, CoachQuestionnaire $questionnaire)
    {
        $this->authorizeAccess($questionnaire);

        $validated = $this->validateQuestionnairePayload($request);

        DB::transaction(function () use ($questionnaire, $validated) {
            $questionnaire->update([
                'title' => trim($validated['title']),
                'description' => !empty($validated['description']) ? trim($validated['description']) : null,
                'type' => $validated['type'],
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);

            $this->syncQuestions($questionnaire, $validated['questions']);
        });

        return redirect()
            ->route('admin.questionnaires.show', $questionnaire)
            ->with('success', 'Cuestionario actualizado correctamente.');
    }

    public function toggleActive(CoachQuestionnaire $questionnaire)
    {
        $this->authorizeAccess($questionnaire);

        $questionnaire->update(['is_active' => !$questionnaire->is_active]);

        return back()->with(
            'success',
            $questionnaire->is_active ? 'Cuestionario activado correctamente.' : 'Cuestionario pausado correctamente.'
        );
    }

    public function destroy(CoachQuestionnaire $questionnaire)
    {
        $this->authorizeAccess($questionnaire);

        $questionnaire->delete();

        return redirect()
            ->route('admin.questionnaires.index')
            ->with('success', 'Cuestionario eliminado correctamente.');
    }

    /**
     * Carga un PDF temporalmente, extrae sus preguntas (abiertas y con opciones check)
     * y elimina el archivo PDF inmediatamente después de procesarlo.
     */
    public function importPdf(Request $request, QuestionnairePdfParser $parser)
    {
        $this->authorizeAccess();

        $request->validate([
            'pdf_file' => 'required|file|mimes:pdf|max:10240',
            'create_directly' => 'nullable|boolean',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'type' => ['nullable', Rule::in([CoachQuestionnaire::TYPE_ONBOARDING, CoachQuestionnaire::TYPE_REVIEW])],
        ], [
            'pdf_file.required' => 'Selecciona un archivo PDF para importar.',
            'pdf_file.mimes' => 'El archivo debe tener formato PDF.',
            'pdf_file.max' => 'El PDF no puede superar los 10 MB.',
        ]);

        $uploaded = $request->file('pdf_file');
        $originalBaseName = pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME);
        $titleSuggestion = trim(preg_replace('/[_\-]+/', ' ', $originalBaseName)) ?: 'Cuestionario Importado';

        $storedPath = $uploaded->store('temp_questionnaires', 'local');
        $fullPath = Storage::disk('local')->path($storedPath);

        try {
            $questions = $parser->parseFile($fullPath);
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'No se pudo leer el contenido del archivo PDF. Asegúrate de que no esté protegido o dañado.',
                ], 422);
            }
            return back()->withErrors(['pdf_file' => 'No se pudo leer el contenido del archivo PDF.']);
        } finally {
            // Eliminar el PDF temporal siempre, ocurra éxito o error
            Storage::disk('local')->delete($storedPath);
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }

        if (empty($questions)) {
            $msg = 'No se detectaron preguntas en el PDF. Verifica que el documento contenga texto seleccionable (no solo imágenes escaneadas).';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }
            return back()->withErrors(['pdf_file' => $msg]);
        }

        // Opción 1: Crear el cuestionario directamente desde el modal de importación
        if ($request->boolean('create_directly')) {
            $title = trim((string) $request->input('title')) ?: $titleSuggestion;
            $type = $request->input('type') ?: CoachQuestionnaire::TYPE_ONBOARDING;

            $questionnaire = DB::transaction(function () use ($title, $request, $type, $questions) {
                $q = CoachQuestionnaire::create([
                    'coach_id' => auth()->id(),
                    'title' => $title,
                    'description' => !empty($request->input('description')) ? trim((string) $request->input('description')) : null,
                    'type' => $type,
                    'is_active' => true,
                ]);

                $this->syncQuestions($q, $questions);

                return $q;
            });

            if ($request->expectsJson()) {
                return response()->json([
                    'created' => true,
                    'questionnaire_id' => $questionnaire->id,
                    'redirect_url' => route('admin.questionnaires.edit', $questionnaire),
                    'questions_count' => count($questions),
                    'pdf_deleted' => true,
                ], 201);
            }

            return redirect()
                ->route('admin.questionnaires.edit', $questionnaire)
                ->with('success', 'Cuestionario creado con ' . count($questions) . ' preguntas importadas desde el PDF. El archivo PDF temporal fue eliminado. Puedes revisarlo o ajustarlo aquí.');
        }

        // Opción 2: Devolver JSON para cargar las preguntas en el constructor interactivo
        $openCount = collect($questions)->where('question_type', QuestionnaireQuestion::TYPE_OPEN)->count();
        $checkCount = collect($questions)->where('question_type', QuestionnaireQuestion::TYPE_CHECKBOX)->count();

        return response()->json([
            'title_suggestion' => $titleSuggestion,
            'questions' => $questions,
            'total_count' => count($questions),
            'open_count' => $openCount,
            'checkbox_count' => $checkCount,
            'pdf_deleted' => true,
        ]);
    }

    /**
     * Permite al coach registrar una respuesta para un cliente desde el panel.
     */
    public function storeResponse(Request $request, CoachQuestionnaire $questionnaire)
    {
        $this->authorizeAccess($questionnaire);

        $questionnaire->load('questions');

        $validated = $request->validate([
            'client_id' => 'required|integer|exists:users,id',
            'answers' => 'nullable|array',
        ]);

        $client = User::findOrFail($validated['client_id']);
        if (auth()->user()->role === 'coach' && (int) $client->coach_id !== (int) auth()->id()) {
            abort(403, 'Solo puedes registrar respuestas para tus propios clientes.');
        }

        $rawAnswers = $request->input('answers', []);
        $structuredAnswers = [];

        foreach ($questionnaire->questions as $question) {
            $val = $rawAnswers[$question->id] ?? null;

            if ($question->question_type === QuestionnaireQuestion::TYPE_CHECKBOX) {
                $selected = is_array($val) ? array_values(array_filter(array_map('trim', $val), fn ($v) => $v !== '')) : [];
                $allowedOptions = is_array($question->options) ? $question->options : [];
                $selected = array_values(array_intersect($selected, $allowedOptions));

                if ($question->is_required && count($selected) === 0) {
                    return back()
                        ->withErrors(['answers.' . $question->id => "Debes seleccionar al menos una opción en: \"{$question->question_text}\"."])
                        ->withInput();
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
                    return back()
                        ->withErrors(['answers.' . $question->id => "La pregunta \"{$question->question_text}\" es obligatoria."])
                        ->withInput();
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

        $response = QuestionnaireResponse::create([
            'coach_questionnaire_id' => $questionnaire->id,
            'client_id' => $client->id,
            'answers' => $structuredAnswers,
            'submitted_at' => now(),
        ]);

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

        return redirect()
            ->route('admin.questionnaires.show', $questionnaire)
            ->with('success', "Respuestas de {$client->name} guardadas correctamente.");
    }

    private function validateQuestionnairePayload(Request $request): array
    {
        $questions = $request->input('questions');
        if (is_string($questions)) {
            $decoded = json_decode($questions, true);
            $request->merge(['questions' => is_array($decoded) ? $decoded : []]);
        }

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
        ], [
            'questions.required' => 'Debes agregar al menos una pregunta al cuestionario.',
            'questions.min' => 'Debes agregar al menos una pregunta al cuestionario.',
            'questions.*.question_text.required' => 'Todas las preguntas deben tener texto.',
        ]);

        // Validar que cada pregunta de tipo checkbox tenga al menos 1 opción no vacía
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

    private function syncQuestions(CoachQuestionnaire $questionnaire, array $questions): void
    {
        $questionnaire->questions()->delete();

        foreach (array_values($questions) as $index => $qData) {
            $questionnaire->questions()->create([
                'question_text' => trim($qData['question_text']),
                'question_type' => $qData['question_type'],
                'options' => $qData['question_type'] === QuestionnaireQuestion::TYPE_CHECKBOX ? $qData['options'] : null,
                'is_required' => (bool) ($qData['is_required'] ?? true),
                'sort_order' => $index,
            ]);
        }
    }
}
