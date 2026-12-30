<?php

namespace App\Services;

use App\Models\ClientProgressLog;
use App\Models\CoachQuestionnaire;
use App\Models\NutritionPlan;
use App\Models\QuestionnaireResponse;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class QuestionnaireEvaluationService
{
    public const METRIC_LABELS = [
        'adherence' => 'Adherencia',
        'hunger' => 'Hambre / Saciedad',
        'digestion' => 'Digestión',
        'hydration' => 'Hidratación',
        'energy' => 'Energía',
    ];

    /**
     * Normaliza un periodo "YYYY-MM" (o el mes actual por defecto).
     */
    public function resolvePeriod(?string $periodKey = null): array
    {
        if ($periodKey && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', trim($periodKey), $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
        } else {
            $now = now();
            $year = (int) $now->year;
            $month = (int) $now->month;
        }

        $dt = Carbon::createFromDate($year, $month, 1);

        return [
            'period_year' => $year,
            'period_month' => $month,
            'period_key' => $dt->format('Y-m'),
            'label' => ucfirst($dt->locale('es')->translatedFormat('F Y')),
        ];
    }

    /**
     * Obtiene la respuesta existente para un cliente y periodo específico (si existe).
     */
    public function findForPeriod(CoachQuestionnaire $questionnaire, int $clientId, ?string $periodKey = null): ?QuestionnaireResponse
    {
        $period = $this->resolvePeriod($periodKey);

        return QuestionnaireResponse::where('coach_questionnaire_id', $questionnaire->id)
            ->where('client_id', $clientId)
            ->where('period_key', $period['period_key'])
            ->first();
    }

    /**
     * Guarda o actualiza (si el periodo sigue abierto) la evaluación de un cliente para un periodo.
     * - Una sola respuesta por (cuestionario, cliente, periodo).
     * - Editable mientras no se cierre el periodo.
     * - Nunca sobrescribe meses anteriores.
     * - Vincula automáticamente el plan nutricional vigente en ese mes.
     *
     * @return array{response: QuestionnaireResponse, was_updated: bool, period: array}
     */
    public function saveForPeriod(
        CoachQuestionnaire $questionnaire,
        User $client,
        array $structuredAnswers,
        ?string $periodKey = null,
        ?int $nutritionPlanId = null,
        array $explicitMetrics = [],
        bool $submittedByCoach = false
    ): array {
        $period = $this->resolvePeriod($periodKey);

        $existing = QuestionnaireResponse::where('coach_questionnaire_id', $questionnaire->id)
            ->where('client_id', $client->id)
            ->where('period_key', $period['period_key'])
            ->first();

        if ($existing && $existing->is_closed) {
            throw new InvalidArgumentException("La evaluación de {$period['label']} ya está cerrada y no puede modificarse.");
        }

        // Relacionar con el plan nutricional vigente durante ese mes
        $resolvedPlanId = $nutritionPlanId ?: $this->resolveActiveNutritionPlanForPeriod($client->id, $period['period_year'], $period['period_month'])?->id;

        // Extraer métricas de tendencia (1–10) desde las respuestas y/o valores explícitos
        $extracted = $this->extractWellnessMetrics($structuredAnswers);
        $metrics = [];
        foreach (array_keys(self::METRIC_LABELS) as $key) {
            $explicitVal = $explicitMetrics[$key] ?? null;
            if ($explicitVal !== null && $explicitVal !== '' && is_numeric($explicitVal)) {
                $metrics[$key] = max(1.0, min(10.0, round((float) $explicitVal, 1)));
            } else {
                $metrics[$key] = $extracted[$key];
            }
        }

        $wasUpdated = false;

        $response = DB::transaction(function () use (
            $existing,
            $questionnaire,
            $client,
            $period,
            $resolvedPlanId,
            $metrics,
            $structuredAnswers,
            $submittedByCoach,
            &$wasUpdated
        ) {
            $payload = [
                'period_year' => $period['period_year'],
                'period_month' => $period['period_month'],
                'period_key' => $period['period_key'],
                'nutrition_plan_id' => $resolvedPlanId,
                'metric_adherence' => $metrics['adherence'],
                'metric_hunger' => $metrics['hunger'],
                'metric_digestion' => $metrics['digestion'],
                'metric_hydration' => $metrics['hydration'],
                'metric_energy' => $metrics['energy'],
                'answers' => $structuredAnswers,
                'submitted_at' => now(),
                'coach_viewed_at' => $submittedByCoach ? now() : null,
            ];

            if ($existing) {
                $existing->update($payload);
                $response = $existing->fresh();
                $wasUpdated = true;
            } else {
                $response = QuestionnaireResponse::create(array_merge([
                    'coach_questionnaire_id' => $questionnaire->id,
                    'client_id' => $client->id,
                    'is_closed' => false,
                ], $payload));
            }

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

            return $response->fresh(['nutritionPlan', 'progressLog']);
        });

        return [
            'response' => $response,
            'was_updated' => $wasUpdated,
            'period' => $period,
        ];
    }

    /**
     * Encuentra el plan nutricional vigente para un cliente durante el mes indicado.
     */
    public function resolveActiveNutritionPlanForPeriod(int $clientId, int $year, int $month): ?NutritionPlan
    {
        $endOfMonth = Carbon::createFromDate($year, $month, 1)->endOfMonth();

        // 1. Plan publicado/vigente del cliente creado en o antes de terminar ese mes
        $planInMonth = NutritionPlan::where('client_id', $clientId)
            ->where('created_at', '<=', $endOfMonth)
            ->orderByRaw("CASE WHEN status = 'published' THEN 1 ELSE 0 END DESC")
            ->orderByDesc('created_at')
            ->first();

        if ($planInMonth) {
            return $planInMonth;
        }

        // 2. Fallback al plan más reciente del cliente
        return NutritionPlan::where('client_id', $clientId)
            ->orderByRaw("CASE WHEN status = 'published' THEN 1 ELSE 0 END DESC")
            ->orderByDesc('created_at')
            ->first();
    }

    /**
     * Extrae puntuaciones normalizadas (1 a 10) de adherencia, hambre, digestión, hidratación y energía
     * a partir de las respuestas del cuestionario.
     *
     * @return array{adherence: ?float, hunger: ?float, digestion: ?float, hydration: ?float, energy: ?float}
     */
    public function extractWellnessMetrics(array $structuredAnswers): array
    {
        $keywords = [
            'adherence' => ['adherencia', 'apego', 'cumpl', 'seguiste el plan', 'siguiendo el plan', 'plan nutricional'],
            'hunger' => ['hambre', 'saciedad', 'apetito', 'antojo', 'ansiedad por comer'],
            'digestion' => ['digestion', 'digestivo', 'estomago', 'inflamacion', 'distension', 'gases', 'transito', 'evacuacion'],
            'hydration' => ['hidratacion', 'agua', 'liquido', 'litros'],
            'energy' => ['energia', 'cansancio', 'fatiga', 'rendimiento', 'vitalidad', 'sueño', 'sueno'],
        ];

        $scores = [
            'adherence' => null,
            'hunger' => null,
            'digestion' => null,
            'hydration' => null,
            'energy' => null,
        ];

        foreach ($structuredAnswers as $ans) {
            $qNorm = Str::lower(Str::ascii((string) ($ans['question_text'] ?? '')));
            if ($qNorm === '') {
                continue;
            }

            $rawAnswer = '';
            if (!empty($ans['selected_options']) && is_array($ans['selected_options'])) {
                $rawAnswer = implode(' ', $ans['selected_options']);
            } elseif (!empty($ans['answer_text'])) {
                $rawAnswer = (string) $ans['answer_text'];
            }
            if (trim($rawAnswer) === '') {
                continue;
            }

            foreach ($keywords as $metricKey => $words) {
                if ($scores[$metricKey] !== null) {
                    continue;
                }
                foreach ($words as $w) {
                    if (str_contains($qNorm, $w)) {
                        $parsed = $this->parseAnswerToScore($rawAnswer, $metricKey);
                        if ($parsed !== null) {
                            $scores[$metricKey] = $parsed;
                        }
                        break;
                    }
                }
            }
        }

        return $scores;
    }

    /**
     * Construye el historial y tendencias mensuales de un cliente combinando:
     * - Tendencias de adherencia, hambre, digestión, hidratación y energía
     * - Plan nutricional vigente en cada mes
     * - Registros de peso, % grasa y medidas (ClientProgressLog) de ese mismo periodo
     */
    public function buildClientTrends(User $client, ?int $coachId = null): array
    {
        $query = QuestionnaireResponse::with(['questionnaire:id,title,type,coach_id', 'nutritionPlan:id,name,total_calories,target_calories,modality', 'progressLog'])
            ->where('client_id', $client->id);

        if ($coachId !== null) {
            $query->whereHas('questionnaire', fn ($q) => $q->where('coach_id', $coachId));
        }

        $responses = $query
            ->orderBy('period_year', 'asc')
            ->orderBy('period_month', 'asc')
            ->orderBy('submitted_at', 'asc')
            ->get();

        $progressLogs = ClientProgressLog::where('client_id', $client->id)
            ->orderBy('recorded_at', 'asc')
            ->get();

        $periods = [];
        foreach ($responses as $resp) {
            $pKey = $resp->period_key ?: ($resp->submitted_at ?? $resp->created_at)->format('Y-m');
            $pYear = $resp->period_year ?: (int) substr($pKey, 0, 4);
            $pMonth = $resp->period_month ?: (int) substr($pKey, 5, 2);

            // Buscar registro de progreso más cercano dentro del mismo mes
            $monthLog = $resp->progressLog;
            if (!$monthLog) {
                $monthStart = Carbon::createFromDate($pYear, $pMonth, 1)->startOfMonth();
                $monthEnd = Carbon::createFromDate($pYear, $pMonth, 1)->endOfMonth();
                $monthLog = $progressLogs
                    ->filter(fn ($log) => $log->recorded_at && $log->recorded_at->between($monthStart, $monthEnd))
                    ->last();
            }

            $periods[] = [
                'response_id' => $resp->id,
                'period_key' => $pKey,
                'period_label' => $resp->period_label,
                'is_closed' => (bool) $resp->is_closed,
                'questionnaire_title' => $resp->questionnaire?->title ?? 'Cuestionario',
                'nutrition_plan' => $resp->nutritionPlan ? [
                    'id' => $resp->nutritionPlan->id,
                    'name' => $resp->nutritionPlan->name ?: 'Plan Nutricional',
                    'calories' => $resp->nutritionPlan->total_calories ?: $resp->nutritionPlan->target_calories,
                ] : null,
                'metrics' => [
                    'adherence' => $resp->metric_adherence,
                    'hunger' => $resp->metric_hunger,
                    'digestion' => $resp->metric_digestion,
                    'hydration' => $resp->metric_hydration,
                    'energy' => $resp->metric_energy,
                ],
                'progress' => $monthLog ? [
                    'weight' => $monthLog->weight,
                    'body_fat' => $monthLog->body_fat_percentage ?? $monthLog->body_fat ?? null,
                    'waist' => $monthLog->waist ?? null,
                    'recorded_at' => $monthLog->recorded_at?->format('d/m/Y'),
                ] : null,
            ];
        }

        // Calcular resumen y dirección de tendencia (último vs penúltimo con dato) para cada una de las 5 métricas
        $summary = [];
        foreach (self::METRIC_LABELS as $key => $label) {
            $values = [];
            foreach ($periods as $p) {
                if ($p['metrics'][$key] !== null) {
                    $values[] = (float) $p['metrics'][$key];
                }
            }
            $latest = !empty($values) ? end($values) : null;
            $prev = count($values) >= 2 ? $values[count($values) - 2] : null;
            $delta = ($latest !== null && $prev !== null) ? round($latest - $prev, 1) : null;
            $direction = 'neutral';
            if ($delta !== null) {
                $direction = $delta > 0.2 ? 'up' : ($delta < -0.2 ? 'down' : 'stable');
            }

            $summary[$key] = [
                'label' => $label,
                'latest' => $latest,
                'previous' => $prev,
                'delta' => $delta,
                'direction' => $direction,
                'average' => !empty($values) ? round(array_sum($values) / count($values), 1) : null,
                'samples' => count($values),
            ];
        }

        return [
            'client_id' => $client->id,
            'client_name' => $client->name,
            'periods' => array_reverse($periods), // Más reciente primero para lectura rápida
            'summary' => $summary,
            'clinical_note' => 'Importante: las respuestas deben interpretarse en conjunto con los registros de peso, medidas y progreso; por sí solas no determinan si el plan nutricional está funcionando.',
        ];
    }

    protected function parseAnswerToScore(string $rawAnswer, string $metricKey): ?float
    {
        $norm = Str::lower(Str::ascii(trim($rawAnswer)));

        // Porcentaje explícito: "85%" -> 8.5
        if (preg_match('/(\d{1,3})\s*%/u', $norm, $m)) {
            $pct = (float) $m[1];
            return max(1.0, min(10.0, round($pct / 10.0, 1)));
        }

        // Litros de agua: "2.5 litros" o "3 L" -> escala sobre 3L = 10
        if ($metricKey === 'hydration' && preg_match('/(\d+(?:[\.,]\d+)?)\s*(?:l|lt|lts|litro|litros)\b/u', $norm, $m)) {
            $liters = (float) str_replace(',', '.', $m[1]);
            return max(1.0, min(10.0, round(($liters / 3.0) * 10.0, 1)));
        }

        // Número directo (ej. "8", "8/10", "4/5")
        if (preg_match('/^(\d+(?:[\.,]\d+)?)\s*(?:\/\s*(\d+))?$/u', $norm, $m)) {
            $val = (float) str_replace(',', '.', $m[1]);
            $scale = isset($m[2]) && (float) $m[2] > 0 ? (float) $m[2] : ($val <= 5 ? 5.0 : 10.0);
            if ($scale <= 5.0 && $val <= 5.0) {
                return max(1.0, min(10.0, round(($val / 5.0) * 10.0, 1)));
            }
            if ($val <= 10.0) {
                return max(1.0, min(10.0, round($val, 1)));
            }
        }

        // Escalas textuales en español
        if (preg_match('/\b(excelente|muy buena|muy bueno|totalmente|optima|100|alta|muy alta|perfecta|sin problemas)\b/u', $norm)) {
            return 9.5;
        }
        if (preg_match('/\b(buena|bueno|bien|adecuada|controlada|constante|casi siempre|si)\b/u', $norm)) {
            return 7.5;
        }
        if (preg_match('/\b(regular|moderada|moderado|media|medio|a veces|parcial)\b/u', $norm)) {
            return 5.5;
        }
        if (preg_match('/\b(baja|mala|malo|poca|poco|dificil|incomoda|frecuente)\b/u', $norm)) {
            return 3.0;
        }
        if (preg_match('/\b(muy mala|muy baja|pesima|nula|nada|no)\b/u', $norm)) {
            return 1.5;
        }

        return null;
    }
}
