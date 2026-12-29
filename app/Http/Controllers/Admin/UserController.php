<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CoachQuestionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireResponse;
use App\Models\User;
use App\Models\ClientProgressLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use App\Traits\ImageUploadTrait;

class UserController extends Controller
{
    use ImageUploadTrait;
    public function index()
    {
        $query = User::with(['coach', 'clients'])->latest();
        if (auth()->user()->role === 'coach') {
            $query->where('role', 'client')->where('coach_id', auth()->id());
        }
        $users = $query->get();

        // Cuestionarios activos del coach (o todos si es admin) para enviar desde la tabla de usuarios
        $qQuery = CoachQuestionnaire::where('is_active', true)->latest();
        if (auth()->user()->role === 'coach') {
            $qQuery->where('coach_id', auth()->id());
        }
        $activeQuestionnaires = $qQuery->get(['id', 'coach_id', 'title', 'type']);

        $currentPeriodKey = now()->format('Y-m');
        $questionnaireShareLinks = [];

        foreach ($users as $u) {
            if (!in_array($u->role, ['client', 'independiente'], true)) {
                continue;
            }
            $phone = preg_replace('/[^0-9]/', '', (string) $u->phone);
            $items = [];
            foreach ($activeQuestionnaires as $q) {
                if ($u->coach_id && (int) $q->coach_id !== (int) $u->coach_id) {
                    continue;
                }
                $signedUrl = url(URL::signedRoute('questionnaires.public.show', [
                    'questionnaire' => $q->id,
                    'client' => $u->id,
                    'period' => $currentPeriodKey,
                ], absolute: false));
                $waText = urlencode("Hola {$u->name}, por favor completa tu cuestionario \"{$q->title}\" desde este enlace: {$signedUrl}");
                $items[] = [
                    'id' => $q->id,
                    'title' => $q->title,
                    'type_label' => $q->type === CoachQuestionnaire::TYPE_REVIEW ? 'Revisión' : 'Base inicial',
                    'url' => $signedUrl,
                    'whatsapp_url' => $phone ? "https://wa.me/{$phone}?text={$waText}" : "https://wa.me/?text={$waText}",
                ];
            }
            if (!empty($items)) {
                $questionnaireShareLinks[$u->id] = [
                    'client_name' => $u->name,
                    'items' => $items,
                ];
            }
        }

        return view('admin.users.index', compact('users', 'questionnaireShareLinks', 'currentPeriodKey'));
    }

    /**
     * Activa una alerta pendiente en la app móvil (y panel del cliente) para que conteste el cuestionario elegido.
     */
    public function sendQuestionnaireAlert(Request $request, User $user)
    {
        $authUser = auth()->user();
        if ($authUser->role === 'coach' && (int) $user->coach_id !== (int) $authUser->id) {
            abort(403, 'Solo puedes enviar alertas a tus propios clientes.');
        }

        $validated = $request->validate([
            'questionnaire_id' => 'required|integer|exists:coach_questionnaires,id',
        ]);

        $questionnaire = CoachQuestionnaire::where('id', $validated['questionnaire_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if ($authUser->role === 'coach' && (int) $questionnaire->coach_id !== (int) $authUser->id) {
            abort(403, 'No tienes permiso para enviar este cuestionario.');
        }

        // Si ya existe una alerta pendiente para el mismo cliente y cuestionario, actualizarla sin duplicar
        $existingAlert = ClientProgressLog::where('client_id', $user->id)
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
        } else {
            ClientProgressLog::create([
                'client_id' => $user->id,
                'coach_id' => $user->coach_id ?: $authUser->id,
                'recorded_at' => now(),
                'comments' => "Cuestionario solicitado desde el panel: {$questionnaire->title}",
                'request_review_questionnaire' => true,
                'review_questionnaire_id' => $questionnaire->id,
                'review_questionnaire_completed_at' => null,
            ]);
        }

        $msg = "Alerta enviada a la app de {$user->name} para contestar \"{$questionnaire->title}\".";

        if ($request->expectsJson()) {
            return response()->json(['message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    public function create()
    {
        $coaches = User::where('role', 'coach')->get();
        $onboardingQuestionnaire = CoachQuestionnaire::with('questions')
            ->where('coach_id', auth()->id())
            ->where('type', CoachQuestionnaire::TYPE_ONBOARDING)
            ->where('is_active', true)
            ->latest()
            ->first();

        return view('admin.users.create', compact('coaches', 'onboardingQuestionnaire'));
    }

    public function store(Request $request)
    {
        $rules = [
            'username' => 'required|string|max:255|unique:users',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'training_info' => 'nullable|string',
            'profile_photo' => 'nullable|image|max:20480',
            'weight' => 'nullable|numeric',
            'height' => 'nullable|numeric',
            'age' => 'nullable|integer',
            'phone' => 'nullable|string|max:20',
            'training_time' => 'nullable|string',
            'objectives' => 'nullable|string',
            'front_photo' => 'nullable|image|max:20480',
            'side_photo' => 'nullable|image|max:20480',
            'back_photo' => 'nullable|image|max:20480',
        ];

        if (auth()->user()->isSuperAdmin()) {
            $rules['role'] = 'required|string|in:coach,client,usuario,admin,independiente,gimnasio';
            $rules['coach_id'] = 'nullable|exists:users,id';
            $rules['is_active'] = 'nullable|boolean';
        }

        $request->validate($rules);

        if (auth()->user()->isSuperAdmin()) {
            $role = $request->role;
            // Solo si el rol es client y se seleccionó un coach se asigna, de lo contrario null (desligado)
            $coach_id = ($role === 'client' && $request->filled('coach_id')) ? $request->coach_id : null;
            $is_active = $request->boolean('is_active', true);
        } else {
            $role = 'client';
            $coach_id = auth()->id();
            $is_active = true;
        }

        $user = User::create([
            'username' => $request->username,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $role,
            'coach_id' => $coach_id,
            'is_active' => $is_active,
            'training_info' => $request->training_info,
            'weight' => $request->weight,
            'height' => $request->height,
            'age' => $request->age,
            'phone' => $request->phone,
            'training_time' => $request->training_time,
            'objectives' => $request->objectives,
        ]);

        $updates = [];
        if ($request->hasFile('profile_photo')) {
            $updates['profile_photo_path'] = $this->processAndStoreImage($request->file('profile_photo'), "clients/{$user->id}/profile", 'profile');
        }
        if ($request->hasFile('front_photo')) {
            $updates['front_photo'] = $this->processAndStoreImage($request->file('front_photo'), "clients/{$user->id}/profile", 'front');
        }
        if ($request->hasFile('side_photo')) {
            $updates['side_photo'] = $this->processAndStoreImage($request->file('side_photo'), "clients/{$user->id}/profile", 'side');
        }
        if ($request->hasFile('back_photo')) {
            $updates['back_photo'] = $this->processAndStoreImage($request->file('back_photo'), "clients/{$user->id}/profile", 'back');
        }

        if (!empty($updates)) {
            $user->update($updates);
        }

        // Crear registro de progreso inicial si hay datos
        if (
            $request->filled('weight') ||
            $request->hasFile('front_photo') ||
            $request->hasFile('side_photo') ||
            $request->hasFile('back_photo') ||
            $request->has('metrics')
        ) {

            $measurements = null;
            if ($request->has('metrics') && is_array($request->metrics) && isset($request->metrics['keys']) && isset($request->metrics['values'])) {
                $measurements = [];
                foreach ($request->metrics['keys'] as $index => $key) {
                    $value = $request->metrics['values'][$index] ?? null;
                    if (!empty($key) && $value !== null && $value !== '') {
                        $measurements[$key] = $value;
                    }
                }
                if (empty($measurements)) {
                    $measurements = null;
                }
            }

            $logData = [
                'client_id' => $user->id,
                'coach_id' => $coach_id ?? ($role === User::ROLE_INDEPENDENT ? $user->id : null),
                'weight' => $request->weight,
                'measurements' => $measurements,
                'comments' => 'Registro inicial',
                'recorded_at' => now(),
            ];

            $progressLog = ClientProgressLog::create($logData);

            $logUpdates = [];
            if ($request->hasFile('front_photo')) {
                $logUpdates['front_photo_path'] = $this->processAndStoreImage($request->file('front_photo'), "clients/{$user->id}/progress/{$progressLog->id}", 'front');
            }
            if ($request->hasFile('side_photo')) {
                $logUpdates['side_photo_path'] = $this->processAndStoreImage($request->file('side_photo'), "clients/{$user->id}/progress/{$progressLog->id}", 'side');
            }
            if ($request->hasFile('back_photo')) {
                $logUpdates['back_photo_path'] = $this->processAndStoreImage($request->file('back_photo'), "clients/{$user->id}/progress/{$progressLog->id}", 'back');
            }

            if (!empty($logUpdates)) {
                $progressLog->update($logUpdates);
            }
        }

        // Guardar respuestas del cuestionario base si el coach las llenó al crear el cliente
        $questionnaireSaved = false;
        if ($role === 'client' && $request->filled('questionnaire_id') && is_array($request->input('questionnaire_answers'))) {
            $q = CoachQuestionnaire::with('questions')->find($request->input('questionnaire_id'));
            if ($q && ((int) $q->coach_id === (int) auth()->id() || auth()->user()->isSuperAdmin())) {
                $rawAnswers = $request->input('questionnaire_answers', []);
                $structuredAnswers = [];
                $hasAnyAnswer = false;

                foreach ($q->questions as $question) {
                    $val = $rawAnswers[$question->id] ?? null;
                    if ($question->question_type === QuestionnaireQuestion::TYPE_CHECKBOX) {
                        $selected = is_array($val)
                            ? array_values(array_filter(array_map('trim', $val), fn($v) => $v !== ''))
                            : [];
                        $allowedOptions = is_array($question->options) ? $question->options : [];
                        $selected = array_values(array_intersect($selected, $allowedOptions));
                        if (count($selected) > 0) {
                            $hasAnyAnswer = true;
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
                        if ($text !== '') {
                            $hasAnyAnswer = true;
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

                if ($hasAnyAnswer) {
                    QuestionnaireResponse::create([
                        'coach_questionnaire_id' => $q->id,
                        'client_id' => $user->id,
                        'answers' => $structuredAnswers,
                        'submitted_at' => now(),
                    ]);
                    $questionnaireSaved = true;
                }
            }
        }

        $redirect = redirect()->route('admin.users.index')->with(
            'success',
            $questionnaireSaved
            ? 'Usuario creado y cuestionario base guardado correctamente.'
            : 'Usuario creado correctamente.'
        );

        if ($request->boolean('notify_whatsapp') && !empty($user->phone)) {
            $welcomeText = "Hola {$user->name}, tu cuenta ha sido creada. Tu usuario es: {$user->username} y tu contraseña es: {$request->password}. Puedes iniciar sesión en la app.";

            // Si el cliente tiene un cuestionario inicial activo y no fue llenado en consulta, incluir enlace web directo
            if ($role === 'client' && !$questionnaireSaved && $coach_id) {
                $pendingOnboarding = CoachQuestionnaire::where('coach_id', $coach_id)
                    ->where('type', CoachQuestionnaire::TYPE_ONBOARDING)
                    ->where('is_active', true)
                    ->latest()
                    ->first();

                if ($pendingOnboarding) {
                    $publicLink = url(URL::signedRoute('questionnaires.public.show', [
                        'questionnaire' => $pendingOnboarding->id,
                        'client' => $user->id,
                    ], absolute: false));
                    $welcomeText .= "\n\nPor favor completa tu cuestionario inicial aquí (o desde tu app móvil): {$publicLink}";
                }
            }

            $message = urlencode($welcomeText);
            $phone = preg_replace('/[^0-9]/', '', $user->phone);
            $redirect->with('whatsapp_url', "https://wa.me/{$phone}?text={$message}");
        }

        return $redirect;
    }

    public function show(Request $request, User $user)
    {
        // Si el usuario logueado es coach, puede ver a sus propios clientes y a sí mismo
        if (auth()->user()->role === 'coach' && $user->id !== auth()->id() && ($user->role !== 'client' || $user->coach_id !== auth()->id())) {
            abort(403, 'No tienes permiso para ver este usuario.');
        }

        $user->load(['coach', 'clients']);

        // 1. Logs de Progreso ordenados del más reciente al más antiguo
        $progressLogs = $user->progressLogs()->orderBy('recorded_at', 'desc')->orderBy('id', 'desc')->get();
        $initialProgress = $progressLogs->last();

        // 2. Planes de Nutrición y Planes de Entrenamiento
        $nutritionPlans = \App\Models\NutritionPlan::where(function ($q) use ($user) {
            $q->where('client_id', $user->id);
            if ($user->role === 'coach') {
                $q->orWhere(function ($sub) use ($user) {
                    $sub->where('coach_id', $user->id)->where(function ($s) use ($user) {
                        $s->where('client_id', $user->id)->orWhereNull('client_id');
                    });
                });
            }
        })->latest()->get();
        $latestNutritionPlan = $nutritionPlans->first();
        $initialNutritionPlan = $nutritionPlans->last();

        $assignedPlans = \App\Models\MonthlyPlan::where(function ($q) use ($user) {
            $q->where('assigned_client_id', $user->id);
            if (in_array($user->role, ['coach', 'independiente'])) {
                $q->orWhere(function ($sub) use ($user) {
                    $sub->where('user_id', $user->id)->where(function ($s) use ($user) {
                        $s->where('assigned_client_id', $user->id)->orWhereNull('assigned_client_id');
                    });
                });
            }
        })
            ->with('trainingDays')
            ->latest()
            ->get();
        $latestPlan = $assignedPlans->first();

        // 3. Historial completo de Sesiones de Entrenamiento del usuario
        $allWorkoutSessions = \App\Models\WorkoutSession::where('user_id', $user->id)
            ->with(['trainingDay.monthlyPlan', 'exerciseLogs.plannedExercise.exercise.muscleGroup', 'exerciseLogs.setLogs'])
            ->orderBy('start_time', 'desc')
            ->get();

        // 4. Construir lista de meses disponibles para analizar (basado en registros reales + mes actual)
        $availableMonths = collect();
        $spanishMonths = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre'
        ];
        $spanishMonthsReverse = [
            'enero' => 1,
            'febrero' => 2,
            'marzo' => 3,
            'abril' => 4,
            'mayo' => 5,
            'junio' => 6,
            'julio' => 7,
            'agosto' => 8,
            'septiembre' => 9,
            'setiembre' => 9,
            'octubre' => 10,
            'noviembre' => 11,
            'diciembre' => 12
        ];

        $addMonthKey = function ($carbonDate) use (&$availableMonths, $spanishMonths) {
            if (!$carbonDate)
                return;
            $key = $carbonDate->format('Y-m');
            if (!$availableMonths->has($key)) {
                $mNum = (int) $carbonDate->format('n');
                $availableMonths->put($key, [
                    'key' => $key,
                    'year' => (int) $carbonDate->format('Y'),
                    'month' => $mNum,
                    'label' => ($spanishMonths[$mNum] ?? $carbonDate->format('F')) . ' ' . $carbonDate->format('Y'),
                ]);
            }
        };

        // Mes de registro inicial del usuario
        if ($user->created_at) {
            $addMonthKey(\Carbon\Carbon::parse($user->created_at));
        }
        // Meses de logs de progreso
        foreach ($progressLogs as $pLog) {
            if ($pLog->recorded_at) {
                $addMonthKey(\Carbon\Carbon::parse($pLog->recorded_at));
            }
        }
        // Meses de sesiones de entrenamiento
        foreach ($allWorkoutSessions as $wSess) {
            if ($wSess->start_time) {
                $addMonthKey(\Carbon\Carbon::parse($wSess->start_time));
            }
        }
        // Meses de planes mensuales asignados
        foreach ($assignedPlans as $mPlan) {
            $mLower = mb_strtolower(trim((string) $mPlan->month), 'UTF-8');
            $mNum = $spanishMonthsReverse[$mLower] ?? (is_numeric($mPlan->month) ? (int) $mPlan->month : null);
            $yNum = is_numeric($mPlan->year) ? (int) $mPlan->year : (int) now()->format('Y');
            if ($mNum && $mNum >= 1 && $mNum <= 12) {
                $addMonthKey(\Carbon\Carbon::createFromDate($yNum, $mNum, 1));
            } elseif ($mPlan->created_at) {
                $addMonthKey(\Carbon\Carbon::parse($mPlan->created_at));
            }
        }
        // Asegurar siempre el mes actual
        $addMonthKey(now());

        // Ordenar meses cronológicamente (de más antiguo a más reciente)
        $availableMonths = $availableMonths->sortKeys()->values();

        // Mes seleccionado por el usuario (por defecto el más reciente disponible)
        $selectedMonthKey = $request->query('month', $availableMonths->last()['key'] ?? now()->format('Y-m'));
        if (!$availableMonths->contains('key', $selectedMonthKey)) {
            $selectedMonthKey = $availableMonths->last()['key'] ?? now()->format('Y-m');
        }
        $selectedMonthObj = $availableMonths->firstWhere('key', $selectedMonthKey);
        $selectedDateStart = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonthKey)->startOfMonth();
        $selectedDateEnd = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonthKey)->endOfMonth();

        // 5. SECCIÓN 1: DATOS INICIALES DE REGISTRO DEL USUARIO
        $initialWeight = $user->weight ? (float) $user->weight : ($initialProgress && $initialProgress->weight ? (float) $initialProgress->weight : 0);
        $heightCm = $user->height ? (float) $user->height : ($initialNutritionPlan && $initialNutritionPlan->height ? (float) $initialNutritionPlan->height : 0);
        if ($heightCm > 0 && $heightCm < 3.0) {
            $heightCm = round($heightCm * 100);
        }
        $heightM = $heightCm > 0 ? ($heightCm / 100) : 0;
        $initialBmi = ($heightM > 0 && $initialWeight > 0) ? round($initialWeight / ($heightM * $heightM), 1) : 0;

        $extractMetric = function ($log, array $keywords) {
            if (!$log || !is_array($log->measurements))
                return null;
            foreach ($log->measurements as $k => $v) {
                $keyLower = mb_strtolower($k, 'UTF-8');
                foreach ($keywords as $kw) {
                    if (str_contains($keyLower, $kw)) {
                        $num = (float) preg_replace('/[^0-9.]/', '', str_replace(',', '.', (string) $v));
                        if ($num > 0)
                            return $num;
                    }
                }
            }
            return null;
        };

        $initialBodyFat = $extractMetric($initialProgress, ['grasa', 'fat', '%']);
        $initialLeanMass = $extractMetric($initialProgress, ['magra', 'muscul', 'lean', 'masa']);
        if (!$initialLeanMass && $initialWeight > 0 && $initialBodyFat) {
            $initialLeanMass = round($initialWeight * (1 - ($initialBodyFat / 100)), 1);
        }

        $initialTdee = $initialNutritionPlan && $initialNutritionPlan->tdee
            ? (int) round($initialNutritionPlan->tdee)
            : (($initialWeight > 0 && $heightCm > 0)
                ? (int) round(((10 * $initialWeight) + (6.25 * $heightCm) - (5 * ($user->age ?: 30)) + 5) * 1.35)
                : 0);
        $initialTargetCalories = $initialNutritionPlan
            ? (int) round($initialNutritionPlan->target_calories ?: ($initialNutritionPlan->total_calories ?: 0))
            : ($initialTdee > 0 ? ($initialTdee - 300) : 0);

        // 6. SECCIÓN 2, 3 y 4: DATOS DEL MES SELECCIONADO ($selectedMonthKey)
        // Logs de progreso registrados en ese mes
        $monthProgressLogs = $progressLogs->filter(function ($log) use ($selectedMonthKey) {
            return $log->recorded_at && \Carbon\Carbon::parse($log->recorded_at)->format('Y-m') === $selectedMonthKey;
        })->values();

        // El registro representativo del mes seleccionado (o el último hasta ese mes si no hubo en ese mes exacto)
        $selectedProgress = $monthProgressLogs->first() ?: $progressLogs->filter(function ($log) use ($selectedDateEnd) {
            return $log->recorded_at && \Carbon\Carbon::parse($log->recorded_at)->lte($selectedDateEnd);
        })->first();

        // Registro inmediato anterior al mes seleccionado para comparar deltas y fotos
        $previousProgress = $progressLogs->filter(function ($log) use ($selectedDateStart, $selectedProgress) {
            if (!$log->recorded_at)
                return false;
            if ($selectedProgress && $log->id === $selectedProgress->id)
                return false;
            return \Carbon\Carbon::parse($log->recorded_at)->lt($selectedDateStart);
        })->first();

        $monthWeight = $selectedProgress && $selectedProgress->weight
            ? (float) $selectedProgress->weight
            : $initialWeight;
        $prevMonthWeight = $previousProgress && $previousProgress->weight
            ? (float) $previousProgress->weight
            : $initialWeight;
        $weightDiff = ($monthWeight > 0 && $prevMonthWeight > 0) ? round($monthWeight - $prevMonthWeight, 1) : 0;

        $monthBodyFat = $extractMetric($selectedProgress, ['grasa', 'fat', '%']) ?? $initialBodyFat;
        $prevMonthBodyFat = $extractMetric($previousProgress, ['grasa', 'fat', '%']) ?? $initialBodyFat;
        $bodyFatDiff = ($monthBodyFat && $prevMonthBodyFat) ? round($monthBodyFat - $prevMonthBodyFat, 1) : 0;

        $monthLeanMass = $extractMetric($selectedProgress, ['magra', 'muscul', 'lean', 'masa']);
        if (!$monthLeanMass && $monthWeight > 0 && $monthBodyFat) {
            $monthLeanMass = round($monthWeight * (1 - ($monthBodyFat / 100)), 1);
        }

        // Sesiones de entrenamiento realizadas en el mes seleccionado
        $workoutSessions = $allWorkoutSessions->filter(function ($sess) use ($selectedMonthKey) {
            return $sess->start_time && \Carbon\Carbon::parse($sess->start_time)->format('Y-m') === $selectedMonthKey;
        })->values();

        // Si en el mes seleccionado no hay sesiones pero el usuario tiene sesiones en otros meses,
        // guardamos también el total para informar o permitir ver todas
        $totalTonnage = 0;
        $rpeValues = [];
        $sessionMetrics = [];

        foreach ($allWorkoutSessions as $sess) {
            $sessTonnage = 0;
            $sessRpes = [];
            $maxLift = 0;

            foreach ($sess->exerciseLogs as $exLog) {
                foreach ($exLog->setLogs as $set) {
                    $w = (float) ($set->weight ?: 0);
                    $r = (int) ($set->reps ?: 0);
                    $sessTonnage += ($w * $r);
                    if ($w > $maxLift) {
                        $maxLift = $w;
                    }
                    if (!empty($set->rpe) && is_numeric($set->rpe)) {
                        $sessRpes[] = (float) $set->rpe;
                        $rpeValues[] = (float) $set->rpe;
                    }
                }
            }

            // Si la sesión corresponde al mes seleccionado, acumular para el tonelaje mensual
            if ($sess->start_time && \Carbon\Carbon::parse($sess->start_time)->format('Y-m') === $selectedMonthKey) {
                $totalTonnage += $sessTonnage;
            }

            $avgSessRpe = count($sessRpes) > 0 ? round(array_sum($sessRpes) / count($sessRpes), 1) : null;

            $durationMin = $sess->duration;
            if (!$durationMin && $sess->start_time && $sess->end_time) {
                $durationMin = \Carbon\Carbon::parse($sess->start_time)->diffInMinutes(\Carbon\Carbon::parse($sess->end_time));
            }
            if (!$durationMin) {
                $durationMin = $sess->trainingDay->estimated_minutes ?? 60;
            }

            $sessionMetrics[$sess->id] = [
                'tonnage' => $sessTonnage,
                'rpe' => $avgSessRpe,
                'duration' => $durationMin,
                'is_pr' => $maxLift >= 60,
            ];
        }

        $monthlyTonnage = $totalTonnage;
        $globalRpe = count($rpeValues) > 0 ? round(array_sum($rpeValues) / count($rpeValues), 1) : null;

        // Determinar qué plan de entrenamiento se está visualizando (por separado)
        $selectedPlanId = $request->query('plan_id');
        $selectedPlan = null;

        if ($selectedPlanId && is_numeric($selectedPlanId)) {
            $selectedPlan = $assignedPlans->firstWhere('id', (int) $selectedPlanId);
        }

        // Si no se especificó plan_id explícito o no se encontró, seleccionar el plan correspondiente al mes actual o el más reciente
        if (!$selectedPlan && $selectedPlanId !== 'free') {
            $selectedPlan = $assignedPlans->first(function ($p) use ($selectedMonthObj, $spanishMonthsReverse) {
                if (!$selectedMonthObj)
                    return false;
                $mLower = mb_strtolower(trim((string) $p->month), 'UTF-8');
                $mNum = $spanishMonthsReverse[$mLower] ?? (is_numeric($p->month) ? (int) $p->month : null);
                return $mNum === $selectedMonthObj['month'] && (int) $p->year === $selectedMonthObj['year'];
            }) ?: $latestPlan;
        }

        $monthPlan = $selectedPlan ?: $latestPlan;

        $prescribedSessionsCount = $monthPlan && $monthPlan->days_per_week ? ($monthPlan->days_per_week * 4) : 20;
        $completedSessionsCount = $workoutSessions->count();
        $adherenceRate = $prescribedSessionsCount > 0 ? min(100, (int) round(($completedSessionsCount / $prescribedSessionsCount) * 100)) : 0;

        $hasFreeSessions = $allWorkoutSessions->whereNull('training_day_id')->isNotEmpty();

        // 7. Agrupar sesiones por día de entrenamiento del plan seleccionado (sin mezclar con otros planes)
        $groupedDays = collect();

        if ($selectedPlan && $selectedPlanId !== 'free') {
            // Mostrar días activos del plan y también días archivados que aún tengan sesiones registradas
            foreach ($selectedPlan->allTrainingDays()->orderBy('day_number')->get() as $tDay) {
                $daySessions = $allWorkoutSessions->where('training_day_id', $tDay->id)->sortByDesc('start_time')->values();
                if ($tDay->archived_at !== null && $daySessions->isEmpty()) {
                    continue;
                }
                $dNum = (int) ($tDay->day_number ?: 1);
                $baseLabel = $tDay->label ?: ('Día ' . $dNum);
                $groupedDays->put('day_' . $tDay->id, [
                    'id' => $tDay->id,
                    'day_number' => $dNum,
                    'label' => $tDay->archived_at !== null ? ($baseLabel . ' (Archivado)') : $baseLabel,
                    'description' => $tDay->description,
                    'comment' => $tDay->comment,
                    'estimated_minutes' => $tDay->estimated_minutes ?? 60,
                    'muscle_groups' => $tDay->muscle_groups,
                    'plan_name' => ($selectedPlan->split_type ?: $selectedPlan->name),
                    'sessions' => $daySessions,
                    'sessions_count' => $daySessions->count(),
                    'last_session_date' => $daySessions->first()?->start_time,
                ]);
            }
        } elseif ($selectedPlanId === 'free') {
            // Mostrar únicamente sesiones libres
            $freeSessions = $allWorkoutSessions->whereNull('training_day_id')->sortByDesc('start_time')->values();
            if ($freeSessions->isNotEmpty()) {
                $groupedDays->put('free', [
                    'id' => null,
                    'day_number' => 9999,
                    'label' => 'Sesiones Libres / Sin Plan',
                    'description' => 'Entrenamientos realizados fuera de un plan mensual',
                    'comment' => null,
                    'estimated_minutes' => 60,
                    'muscle_groups' => null,
                    'plan_name' => 'Entrenamiento Libre',
                    'sessions' => $freeSessions,
                    'sessions_count' => $freeSessions->count(),
                    'last_session_date' => $freeSessions->first()?->start_time,
                ]);
            }
        } else {
            // Fallback si el usuario no tiene ningún plan
            $freeSessions = $allWorkoutSessions->sortByDesc('start_time')->values();
            if ($freeSessions->isNotEmpty()) {
                $groupedDays->put('all', [
                    'id' => null,
                    'day_number' => 1,
                    'label' => 'Sesiones de Entrenamiento',
                    'description' => 'Entrenamientos registrados',
                    'comment' => null,
                    'estimated_minutes' => 60,
                    'muscle_groups' => null,
                    'plan_name' => 'General',
                    'sessions' => $freeSessions,
                    'sessions_count' => $freeSessions->count(),
                    'last_session_date' => $freeSessions->first()?->start_time,
                ]);
            }
        }

        // Ordenar los días de entreno por day_number (Día 1, Día 2, Día 3...)
        $groupedTrainingDays = $groupedDays->sortBy('day_number')->values();
        $planSessionsTotalCount = $groupedTrainingDays->sum('sessions_count');

        // 8. Cuestionarios respondidos por este cliente y enlaces firmados de cuestionarios activos del coach
        $clientQuestionnaireResponses = QuestionnaireResponse::with('questionnaire')
            ->where('client_id', $user->id)
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        $coachIdForQ = $user->coach_id ?: (auth()->user()->role === 'coach' ? auth()->id() : null);
        $coachActiveQuestionnaires = $coachIdForQ
            ? CoachQuestionnaire::where('coach_id', $coachIdForQ)
                ->where('is_active', true)
                ->orderByRaw("CASE WHEN type = 'onboarding' THEN 0 ELSE 1 END")
                ->latest()
                ->get()
            : collect();

        $questionnaireShareLinks = [];
        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $user->phone);
        foreach ($coachActiveQuestionnaires as $qItem) {
            $url = url(URL::signedRoute('questionnaires.public.show', [
                'questionnaire' => $qItem->id,
                'client' => $user->id,
            ], absolute: false));
            $waText = urlencode("Hola {$user->name}, por favor completa tu cuestionario \"{$qItem->title}\" aquí: {$url}");
            $questionnaireShareLinks[$qItem->id] = [
                'url' => $url,
                'whatsapp_url' => $cleanPhone ? "https://wa.me/{$cleanPhone}?text={$waText}" : "https://wa.me/?text={$waText}",
            ];
        }

        return view('admin.users.show', compact(
            'user',
            'progressLogs',
            'initialProgress',
            'monthProgressLogs',
            'selectedProgress',
            'previousProgress',
            'latestNutritionPlan',
            'initialNutritionPlan',
            'assignedPlans',
            'latestPlan',
            'monthPlan',
            'selectedPlan',
            'selectedPlanId',
            'hasFreeSessions',
            'planSessionsTotalCount',
            'allWorkoutSessions',
            'workoutSessions',
            'groupedTrainingDays',
            'sessionMetrics',
            'availableMonths',
            'selectedMonthKey',
            'selectedMonthObj',
            'initialWeight',
            'heightCm',
            'initialBmi',
            'initialBodyFat',
            'initialLeanMass',
            'initialTdee',
            'initialTargetCalories',
            'monthWeight',
            'prevMonthWeight',
            'weightDiff',
            'monthBodyFat',
            'bodyFatDiff',
            'monthLeanMass',
            'monthlyTonnage',
            'globalRpe',
            'completedSessionsCount',
            'prescribedSessionsCount',
            'adherenceRate',
            'clientQuestionnaireResponses',
            'coachActiveQuestionnaires',
            'questionnaireShareLinks'
        ));
    }

    public function storeProgress(Request $request, User $user)
    {
        if (auth()->user()->role === 'coach' && $user->id !== auth()->id() && ($user->role !== 'client' || $user->coach_id !== auth()->id())) {
            abort(403, 'No tienes permiso para registrar progreso de este usuario.');
        }

        $validated = $request->validate([
            'weight' => 'nullable|numeric',
            'body_fat' => 'nullable|numeric',
            'lean_mass' => 'nullable|numeric',
            'front_photo' => 'nullable|image|max:20480',
            'side_photo' => 'nullable|image|max:20480',
            'back_photo' => 'nullable|image|max:20480',
            'comments' => 'nullable|string',
            'recorded_at' => 'nullable|date',
            'request_review_questionnaire' => 'nullable|boolean',
            'review_questionnaire_id' => 'nullable|integer|exists:coach_questionnaires,id',
        ]);

        $measurements = [];
        if ($request->filled('body_fat')) {
            $measurements['Grasa Corporal (%)'] = $request->body_fat . '%';
        }
        if ($request->filled('lean_mass')) {
            $measurements['Masa Magra (kg)'] = $request->lean_mass . ' kg';
        }
        if ($request->has('metrics') && is_array($request->metrics) && isset($request->metrics['keys']) && isset($request->metrics['values'])) {
            foreach ($request->metrics['keys'] as $index => $key) {
                $value = $request->metrics['values'][$index] ?? null;
                if (!empty($key) && $value !== null && $value !== '') {
                    $measurements[$key] = $value;
                }
            }
        }

        $requestAlert = $request->boolean('request_review_questionnaire');
        $reviewQuestionnaireId = null;
        if ($requestAlert) {
            $coachIdForReview = $user->coach_id ?: auth()->id();
            if (!empty($validated['review_questionnaire_id'])) {
                $reviewQuestionnaireId = (int) $validated['review_questionnaire_id'];
            } else {
                $reviewQuestionnaireId = CoachQuestionnaire::where('coach_id', $coachIdForReview)
                    ->where('type', CoachQuestionnaire::TYPE_REVIEW)
                    ->where('is_active', true)
                    ->latest()
                    ->value('id');
            }
        }

        $progressLog = ClientProgressLog::create([
            'client_id' => $user->id,
            'coach_id' => auth()->id(),
            'weight' => $validated['weight'] ?? $user->weight,
            'measurements' => !empty($measurements) ? $measurements : null,
            'comments' => $validated['comments'] ?? 'Check-in mensual registrado',
            'request_review_questionnaire' => $requestAlert && $reviewQuestionnaireId !== null,
            'review_questionnaire_id' => $reviewQuestionnaireId,
            'recorded_at' => $validated['recorded_at'] ?? now(),
        ]);

        if (!empty($validated['weight'])) {
            $user->update(['weight' => $validated['weight']]);
        }

        $logUpdates = [];
        if ($request->hasFile('front_photo')) {
            $logUpdates['front_photo_path'] = $this->processAndStoreImage($request->file('front_photo'), "clients/{$user->id}/progress/{$progressLog->id}", 'front');
        }
        if ($request->hasFile('side_photo')) {
            $logUpdates['side_photo_path'] = $this->processAndStoreImage($request->file('side_photo'), "clients/{$user->id}/progress/{$progressLog->id}", 'side');
        }
        if ($request->hasFile('back_photo')) {
            $logUpdates['back_photo_path'] = $this->processAndStoreImage($request->file('back_photo'), "clients/{$user->id}/progress/{$progressLog->id}", 'back');
        }

        if (!empty($logUpdates)) {
            $progressLog->update($logUpdates);
        }

        return redirect()->route('admin.users.show', $user)->with('success', 'Nueva medición y check-in registrados correctamente.');
    }

    public function edit(User $user)
    {
        if (auth()->user()->role === 'coach' && $user->id !== auth()->id() && ($user->role !== 'client' || $user->coach_id !== auth()->id())) {
            abort(403, 'No tienes permiso para editar este usuario.');
        }
        $coaches = User::where('role', 'coach')->where('id', '!=', $user->id)->get();
        return view('admin.users.edit', compact('user', 'coaches'));
    }

    public function update(Request $request, User $user)
    {
        if (auth()->user()->role === 'coach' && $user->id !== auth()->id() && ($user->role !== 'client' || $user->coach_id !== auth()->id())) {
            abort(403, 'No tienes permiso para editar este usuario.');
        }

        $rules = [
            'username' => 'required|string|max:255|unique:users,username,' . $user->id,
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
            'training_info' => 'nullable|string',
            'profile_photo' => 'nullable|image|max:20480',
            'weight' => 'nullable|numeric',
            'height' => 'nullable|numeric',
            'age' => 'nullable|integer',
            'phone' => 'nullable|string|max:20',
            'training_time' => 'nullable|string',
            'objectives' => 'nullable|string',
            'front_photo' => 'nullable|image|max:20480',
            'side_photo' => 'nullable|image|max:20480',
            'back_photo' => 'nullable|image|max:20480',
        ];

        if (auth()->user()->isSuperAdmin()) {
            $rules['role'] = 'required|string|in:coach,client,usuario,admin,independiente,gimnasio';
            $rules['coach_id'] = 'nullable|exists:users,id';
            $rules['is_active'] = 'nullable|boolean';
        }

        $request->validate($rules);

        if (auth()->user()->isSuperAdmin()) {
            $role = $request->role;
            // Si el rol es coach u otro diferente de client, coach_id debe ser null.
            // Si el rol es client y se envió coach_id con valor, se asigna; si está vacío/desligado, es null.
            $coach_id = ($role === 'client' && $request->filled('coach_id')) ? $request->coach_id : null;
        } else {
            $role = 'client';
            $coach_id = auth()->id();
        }

        $userData = [
            'username' => $request->username,
            'name' => $request->name,
            'email' => $request->email,
            'role' => $role,
            'coach_id' => $coach_id,
            'training_info' => $request->training_info,
            'weight' => $request->weight,
            'height' => $request->height,
            'age' => $request->age,
            'phone' => $request->phone,
            'training_time' => $request->training_time,
            'objectives' => $request->objectives,
        ];

        if (auth()->user()->isSuperAdmin()) {
            if ($user->id === auth()->id() && !$request->boolean('is_active', true)) {
                return back()->with('error', 'No puedes desactivar tu propia cuenta de superadministrador.')->withInput();
            }
            $userData['is_active'] = $request->boolean('is_active', false);
        }

        $wasActive = (bool) $user->is_active;

        if ($request->hasFile('profile_photo')) {
            $userData['profile_photo_path'] = $this->processAndStoreImage($request->file('profile_photo'), "clients/{$user->id}/profile", 'profile');
        }
        if ($request->hasFile('front_photo')) {
            $userData['front_photo'] = $this->processAndStoreImage($request->file('front_photo'), "clients/{$user->id}/profile", 'front');
        }
        if ($request->hasFile('side_photo')) {
            $userData['side_photo'] = $this->processAndStoreImage($request->file('side_photo'), "clients/{$user->id}/profile", 'side');
        }
        if ($request->hasFile('back_photo')) {
            $userData['back_photo'] = $this->processAndStoreImage($request->file('back_photo'), "clients/{$user->id}/profile", 'back');
        }

        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);

        // Si subieron nuevas fotos o agregaron métricas, creamos un nuevo registro de progreso
        if (
            $request->hasFile('front_photo') ||
            $request->hasFile('side_photo') ||
            $request->hasFile('back_photo') ||
            $request->has('metrics')
        ) {
            $measurements = null;
            if ($request->has('metrics') && is_array($request->metrics) && isset($request->metrics['keys']) && isset($request->metrics['values'])) {
                $measurements = [];
                foreach ($request->metrics['keys'] as $index => $key) {
                    $value = $request->metrics['values'][$index] ?? null;
                    if (!empty($key) && $value !== null && $value !== '') {
                        $measurements[$key] = $value;
                    }
                }
                if (empty($measurements)) {
                    $measurements = null;
                }
            }

            ClientProgressLog::create([
                'client_id' => $user->id,
                'coach_id' => $coach_id ?? $user->coach_id ?? ($role === User::ROLE_INDEPENDENT ? $user->id : null),
                'weight' => $request->weight,
                'measurements' => $measurements,
                'comments' => 'Actualizado desde el perfil',
                'front_photo_path' => $userData['front_photo'] ?? null,
                'side_photo_path' => $userData['side_photo'] ?? null,
                'back_photo_path' => $userData['back_photo'] ?? null,
                'recorded_at' => now(),
            ]);
        }

        $affectedClients = 0;
        if ($wasActive && !$user->is_active && ($user->role === 'coach' || $user->clients()->exists())) {
            $affectedClients = $user->deactivateWithClients();
        }

        $successMessage = $affectedClients > 0
            ? "Usuario actualizado correctamente. Se desactivaron automáticamente sus {$affectedClients} cliente(s) asociados."
            : 'Usuario actualizado correctamente.';

        return redirect()->route('admin.users.index')->with('success', $successMessage);
    }

    public function progress(User $user)
    {
        if (auth()->user()->role === 'coach' && $user->id !== auth()->id() && ($user->role !== 'client' || $user->coach_id !== auth()->id())) {
            abort(403, 'No tienes permiso para ver el progreso de este usuario.');
        }

        $progressLogs = $user->progressLogs()
            ->with([
                'reviewQuestionnaire:id,title,type',
                'questionnaireResponses.questionnaire:id,title,type',
                'questionnaireResponses.nutritionPlan:id,name',
            ])
            ->latest('recorded_at')
            ->latest('id')
            ->get();

        // Respaldo por periodo (YYYY-MM) para evaluaciones cuyo cuestionario se contestó en el mismo mes sin client_progress_log_id directo
        $responsesByPeriod = QuestionnaireResponse::with(['questionnaire:id,title,type', 'nutritionPlan:id,name'])
            ->where('client_id', $user->id)
            ->orderByDesc('submitted_at')
            ->get()
            ->groupBy(fn ($r) => $r->period_key ?: ($r->submitted_at ?? $r->created_at)?->format('Y-m'));

        return view('admin.users.progress', compact('user', 'progressLogs', 'responsesByPeriod'));
    }

    public function nutritionPlans(User $user)
    {
        if (auth()->user()->role === 'coach' && $user->id !== auth()->id() && ($user->role !== 'client' || $user->coach_id !== auth()->id())) {
            abort(403, 'No tienes permiso para ver los planes de este usuario.');
        }

        // Utilizar la relación de NutritionPlan donde el usuario es el cliente o planes personales del coach
        $nutritionPlans = \App\Models\NutritionPlan::where(function ($q) use ($user) {
            $q->where('client_id', $user->id);
            if ($user->role === 'coach') {
                $q->orWhere(function ($sub) use ($user) {
                    $sub->where('coach_id', $user->id)->where(function ($s) use ($user) {
                        $s->where('client_id', $user->id)->orWhereNull('client_id');
                    });
                });
            }
        })->latest()->get();

        $clientQuery = User::where('role', 'client');
        if (auth()->user()->role === 'coach') {
            $clientQuery->where(function ($q) {
                $q->where('coach_id', auth()->id())
                    ->orWhereNull('coach_id');
            });
        }
        $clients = $clientQuery->orderBy('name')->get();
        if (in_array(auth()->user()->role, ['coach', 'independiente']) && !$clients->contains('id', auth()->id())) {
            $clients->prepend(auth()->user());
        }

        return view('admin.users.nutrition-plans', compact('user', 'nutritionPlans', 'clients'));
    }

    public function plans(User $user)
    {
        if (auth()->user()->role === 'coach' && $user->id !== auth()->id() && ($user->role !== 'client' || $user->coach_id !== auth()->id())) {
            abort(403, 'No tienes permiso para ver los planes de este usuario.');
        }

        $plans = \App\Models\MonthlyPlan::where(function ($q) use ($user) {
            $q->where('assigned_client_id', $user->id);
            if (in_array($user->role, ['coach', 'independiente'])) {
                $q->orWhere(function ($sub) use ($user) {
                    $sub->where('user_id', $user->id)->where(function ($s) use ($user) {
                        $s->where('assigned_client_id', $user->id)->orWhereNull('assigned_client_id');
                    });
                });
            }
        })
            ->with(['user', 'assignedClient', 'trainingDays.plannedExercises.exercise.muscleGroup'])
            ->latest()
            ->get();

        $clientQuery = User::where('role', 'client');
        if (auth()->user()->role === 'coach') {
            $clientQuery->where(function ($q) {
                $q->where('coach_id', auth()->id())
                    ->orWhereNull('coach_id');
            });
        }
        $clients = $clientQuery->orderBy('name')->get();
        if (in_array(auth()->user()->role, ['coach', 'independiente']) && !$clients->contains('id', auth()->id())) {
            $clients->prepend(auth()->user());
        }

        return view('admin.users.plans', compact('user', 'plans', 'clients'));
    }

    public function editProgress(User $user, ClientProgressLog $progress)
    {
        if (auth()->user()->role === 'coach' && $user->id !== auth()->id() && ($user->role !== 'client' || $user->coach_id !== auth()->id())) {
            abort(403, 'No tienes permiso para editar el progreso de este usuario.');
        }

        if ($progress->client_id !== $user->id) {
            abort(404, 'Progreso no encontrado para este usuario.');
        }

        return view('admin.users.progress_edit', compact('user', 'progress'));
    }

    public function updateProgress(Request $request, User $user, ClientProgressLog $progress)
    {
        if (auth()->user()->role === 'coach' && $user->id !== auth()->id() && ($user->role !== 'client' || $user->coach_id !== auth()->id())) {
            abort(403, 'No tienes permiso para modificar el progreso de este usuario.');
        }

        if ($progress->client_id !== $user->id) {
            abort(404, 'Progreso no encontrado para este usuario.');
        }

        $validated = $request->validate([
            'weight' => 'nullable|numeric',
            'measurements' => 'nullable|array',
            'front_photo' => 'nullable|image|max:20480',
            'side_photo' => 'nullable|image|max:20480',
            'back_photo' => 'nullable|image|max:20480',
            'comments' => 'nullable|string',
            'recorded_at' => 'nullable|date',
        ]);

        $logUpdates = [];
        if (array_key_exists('weight', $validated))
            $logUpdates['weight'] = $validated['weight'];
        if (array_key_exists('comments', $validated))
            $logUpdates['comments'] = $validated['comments'];
        if (array_key_exists('recorded_at', $validated))
            $logUpdates['recorded_at'] = $validated['recorded_at'];

        if ($request->has('measurements') && is_array($request->measurements) && isset($request->measurements['keys']) && isset($request->measurements['values'])) {
            $measurements = [];
            foreach ($request->measurements['keys'] as $index => $key) {
                $value = $request->measurements['values'][$index] ?? null;
                if (!empty($key) && $value !== null && $value !== '') {
                    $measurements[$key] = $value;
                }
            }
            $logUpdates['measurements'] = empty($measurements) ? null : $measurements;
        }

        if ($request->hasFile('front_photo')) {
            $logUpdates['front_photo_path'] = $this->processAndStoreImage($request->file('front_photo'), "clients/{$user->id}/progress/{$progress->id}", 'front');
        }
        if ($request->hasFile('side_photo')) {
            $logUpdates['side_photo_path'] = $this->processAndStoreImage($request->file('side_photo'), "clients/{$user->id}/progress/{$progress->id}", 'side');
        }
        if ($request->hasFile('back_photo')) {
            $logUpdates['back_photo_path'] = $this->processAndStoreImage($request->file('back_photo'), "clients/{$user->id}/progress/{$progress->id}", 'back');
        }

        if (!empty($logUpdates)) {
            $progress->update($logUpdates);
        }

        return redirect()->route('admin.users.progress', $user)->with('success', 'Progreso actualizado correctamente.');
    }

    public function destroyProgress(User $user, ClientProgressLog $progress)
    {
        if (
            auth()->user()->role === 'coach'
            && (int) $user->id !== (int) auth()->id()
            && ($user->role !== 'client' || (int) $user->coach_id !== (int) auth()->id())
        ) {
            abort(403, 'No tienes permiso para eliminar el progreso de este usuario.');
        }

        if ((int) $progress->client_id !== (int) $user->id) {
            abort(404, 'Progreso no encontrado para este usuario.');
        }

        foreach (['front_photo_path', 'side_photo_path', 'back_photo_path'] as $col) {
            if ($progress->{$col}) {
                try {
                    \Illuminate\Support\Facades\Storage::disk('s3')->delete($progress->{$col});
                } catch (\Throwable $e) {
                    // Ignorar fallo de storage al eliminar el registro
                }
            }
        }

        $progress->delete();

        return back()->with('success', 'Registro de progreso eliminado correctamente.');
    }

    /**
     * Activa o desactiva la alerta para que el cliente llene el cuestionario de seguimiento de esa revisión.
     */
    public function toggleReviewAlert(Request $request, User $user, ClientProgressLog $progress)
    {
        if (
            auth()->user()->role === 'coach'
            && (int) $user->id !== (int) auth()->id()
            && ($user->role !== 'client' || (int) $user->coach_id !== (int) auth()->id())
        ) {
            abort(403, 'No tienes permiso para modificar alertas de este usuario.');
        }

        if ((int) $progress->client_id !== (int) $user->id) {
            abort(404, 'Evaluación no encontrada para este usuario.');
        }

        $currentlyActive = $progress->request_review_questionnaire && is_null($progress->review_questionnaire_completed_at);

        if ($currentlyActive) {
            $progress->update([
                'request_review_questionnaire' => false,
            ]);
            return back()->with('success', 'Alerta de cuestionario de seguimiento desactivada.');
        }

        $coachIdForReview = $user->coach_id ?: auth()->id();
        $reviewQId = $request->input('review_questionnaire_id')
            ?: $progress->review_questionnaire_id
            ?: CoachQuestionnaire::where('coach_id', $coachIdForReview)
                ->where('type', CoachQuestionnaire::TYPE_REVIEW)
                ->where('is_active', true)
                ->latest()
                ->value('id');

        if (!$reviewQId) {
            return back()->withErrors([
                'review_alert' => 'Primero crea y activa un cuestionario de tipo "Cada Revisión" en el módulo de Cuestionarios.',
            ]);
        }

        $progress->update([
            'request_review_questionnaire' => true,
            'review_questionnaire_id' => $reviewQId,
            'review_questionnaire_completed_at' => null,
        ]);

        return back()->with('success', 'Alerta activada: al cliente le aparecerá el aviso para llenar su cuestionario de seguimiento.');
    }
    public function toggleStatus(User $user)
    {
        $actor = auth()->user();
        $canCoachManageClient = $actor->role === 'coach'
            && $user->role === 'client'
            && (int) $user->coach_id === (int) $actor->id;

        if (!$actor->isSuperAdmin() && !$canCoachManageClient) {
            abort(403, 'No tienes permiso para activar o desactivar este usuario.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        $isDeactivating = (bool) $user->is_active;

        if ($isDeactivating) {
            $affectedClients = $user->deactivateWithClients();

            if ($user->role === 'coach' || $user->clients()->exists()) {
                return back()->with('success', "El coach \"{$user->name}\" y sus {$affectedClients} cliente(s) asociados han sido desactivados correctamente.");
            }

            return back()->with('success', "El usuario \"{$user->name}\" ha sido desactivado correctamente.");
        } else {
            $user->is_active = true;
            $user->save();
            return back()->with('success', "El usuario \"{$user->name}\" ha sido activado correctamente.");
        }
    }

    public function destroy(User $user)
    {
        if (auth()->user()->role === 'coach' && ($user->role !== 'client' || $user->coach_id !== auth()->id())) {
            abort(403, 'No tienes permiso para eliminar este usuario.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'Usuario eliminado correctamente.');
    }
}
