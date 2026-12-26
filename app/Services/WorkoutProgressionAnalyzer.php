<?php

namespace App\Services;

use App\Models\User;
use App\Models\WorkoutSession;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class WorkoutProgressionAnalyzer
{
    /**
     * Construye la matriz de progresión sesión por sesión para un atleta,
     * con soporte de filtro por plan/mesociclo, día de entrenamiento y comparación con otro plan.
     */
    public function buildMatrix(
        User $user,
        ?int $planId = null,
        ?int $comparePlanId = null,
        ?int $dayNumber = null,
        bool $showAllPlans = false
    ): array {
        $allSessions = WorkoutSession::where('user_id', $user->id)
            ->with([
                'trainingDay.monthlyPlan',
                'exerciseLogs' => fn ($q) => $q->orderBy('id'),
                'exerciseLogs.plannedExercise.exercise.muscleGroup',
                'exerciseLogs.setLogs' => fn ($q) => $q->orderBy('set_number')->orderBy('id'),
            ])
            ->orderBy('start_time', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // 1. Catálogo de planes (mesociclos) disponibles para este usuario
        $plansMap = [];
        foreach ($allSessions as $s) {
            $plan = $s->trainingDay?->monthlyPlan;
            if ($plan) {
                if (!isset($plansMap[$plan->id])) {
                    $plansMap[$plan->id] = [
                        'id' => $plan->id,
                        'name' => $plan->name ?: ('Plan #' . $plan->id),
                        'sessions_count' => 0,
                        'latest_at' => $s->start_time?->timestamp ?? 0,
                    ];
                }
                $plansMap[$plan->id]['sessions_count']++;
                $plansMap[$plan->id]['latest_at'] = max($plansMap[$plan->id]['latest_at'], $s->start_time?->timestamp ?? 0);
            }
        }
        usort($plansMap, fn ($a, $b) => $b['latest_at'] <=> $a['latest_at']);

        // Mostrar solo el último plan por defecto, salvo que el usuario elija ver todos los planes
        if ($showAllPlans) {
            $planId = null;
            $comparePlanId = null;
        } elseif ($planId === null && !empty($plansMap)) {
            $planId = $plansMap[0]['id'];
        }

        // Días disponibles dentro del plan seleccionado (o de todas las sesiones)
        $daysMap = [];
        foreach ($allSessions as $s) {
            if ($planId && (int) ($s->trainingDay?->monthly_plan_id ?? 0) !== (int) $planId) {
                continue;
            }
            if ($s->trainingDay) {
                $dn = (int) $s->trainingDay->day_number;
                if (!isset($daysMap[$dn])) {
                    $daysMap[$dn] = [
                        'day_number' => $dn,
                        'label' => $s->trainingDay->label ?: ('Día ' . $dn),
                    ];
                }
            }
        }
        ksort($daysMap);

        // 2. Filtrar sesiones actuales y de comparación
        $currentSessions = $this->filterSessions($allSessions, $planId, $dayNumber);
        $compareSessions = ($comparePlanId && $comparePlanId !== $planId)
            ? $this->filterSessions($allSessions, $comparePlanId, $dayNumber)
            : collect();

        $comparePlanName = null;
        if ($comparePlanId) {
            foreach ($plansMap as $pm) {
                if ((int) $pm['id'] === (int) $comparePlanId) {
                    $comparePlanName = $pm['name'];
                    break;
                }
            }
        }

        // 3. Construir columnas ordenadas: [comparación...] + [actuales...]
        $columns = [];
        $cmpIdx = 1;
        foreach ($compareSessions as $s) {
            $columns[] = $this->makeColumnMeta($s, 'M' . $cmpIdx++, $comparePlanName ?: 'Anterior', true);
        }
        $curIdx = 1;
        foreach ($currentSessions as $s) {
            $dateLabel = $s->start_time
                ? Carbon::parse($s->start_time)->locale('es')->translatedFormat('j M')
                : ('S' . $curIdx);
            if ($showAllPlans && $s->trainingDay?->monthlyPlan?->name) {
                $dateLabel .= ' · ' . $s->trainingDay->monthlyPlan->name;
            }
            $columns[] = $this->makeColumnMeta($s, 'S' . $curIdx++, $dateLabel, false);
        }

        // 4. Recorrer columnas y armar filas por ejercicio
        $rowsMap = [];
        $orderedSessionObjects = $compareSessions->concat($currentSessions)->values();

        foreach ($orderedSessionObjects as $colIndex => $session) {
            $position = 0;
            foreach ($session->exerciseLogs as $exLog) {
                $position++;
                $planned = $exLog->plannedExercise;
                $exercise = $planned?->exercise;
                $exKey = $exercise?->id ? ('ex_' . $exercise->id) : ('pe_' . ($planned?->id ?? $exLog->id));
                $exName = $exercise?->name ?? ($planned?->name ?? 'Ejercicio #' . $exLog->id);
                $muscleName = $exercise?->muscleGroup?->name ?? '';
                $plannedNotes = trim((string) ($planned?->notes ?? ''));

                if (!isset($rowsMap[$exKey])) {
                    $rowsMap[$exKey] = [
                        'key' => $exKey,
                        'exercise_id' => $exercise?->id,
                        'name' => $exName,
                        'muscle_group' => $muscleName,
                        'note' => $plannedNotes !== '' ? $plannedNotes : null,
                        'cells' => [],
                        'first_order' => $position,
                        'latest_at' => $session->start_time?->timestamp ?? 0,
                    ];
                } else {
                    if (!$rowsMap[$exKey]['note'] && $plannedNotes !== '') {
                        $rowsMap[$exKey]['note'] = $plannedNotes;
                    }
                    $rowsMap[$exKey]['latest_at'] = max($rowsMap[$exKey]['latest_at'], $session->start_time?->timestamp ?? 0);
                }

                // Evaluar todas las series de este ejercicio en esta sesión
                $sets = [];
                $bestSet = null;
                $bestE1rm = -1.0;

                foreach ($exLog->setLogs as $setLog) {
                    $weight = (float) ($setLog->weight ?? 0);
                    $reps = (int) ($setLog->reps ?? 0);
                    $rpe = $setLog->rpe !== null ? (float) $setLog->rpe : null;
                    $rir = $rpe !== null ? max(0.0, round(10.0 - $rpe, 1)) : null;
                    $e1rm = $this->estimate1RM($weight, $reps);

                    $setData = [
                        'set_number' => (int) ($setLog->set_number ?? (count($sets) + 1)),
                        'weight' => $weight,
                        'reps' => $reps,
                        'rpe' => $rpe,
                        'rir' => $rir,
                        'e1rm' => $e1rm,
                    ];
                    $sets[] = $setData;

                    if (
                        $e1rm > $bestE1rm
                        || (abs($e1rm - $bestE1rm) < 0.001 && $bestSet && ($weight > $bestSet['weight'] || ($weight === $bestSet['weight'] && $reps > $bestSet['reps'])))
                    ) {
                        $bestE1rm = $e1rm;
                        $bestSet = $setData;
                    }
                }

                if (!$bestSet) {
                    continue;
                }

                $rowsMap[$exKey]['cells'][$colIndex] = [
                    'session_id' => $session->id,
                    'position' => $position,
                    'weight' => $bestSet['weight'],
                    'reps' => $bestSet['reps'],
                    'rpe' => $bestSet['rpe'],
                    'rir' => $bestSet['rir'],
                    'e1rm' => $bestSet['e1rm'],
                    'sets' => $sets,
                    'sets_count' => count($sets),
                    'session_comment' => trim((string) ($session->comments ?? '')),
                ];
            }
        }

        // 5. Calcular progresión (deltas, colores, cambio de orden y récord personal)
        $rows = [];
        foreach ($rowsMap as $row) {
            $prevCell = null;
            $maxE1rmSoFar = null;
            $evaluatedCells = [];

            foreach ($columns as $colIdx => $col) {
                if (!isset($row['cells'][$colIdx])) {
                    $evaluatedCells[$colIdx] = null;
                    continue;
                }

                $cell = $row['cells'][$colIdx];
                $weight = (float) $cell['weight'];
                $reps = (int) $cell['reps'];
                $e1rm = (float) $cell['e1rm'];

                $orderChanged = false;
                $isPr = false;
                $status = 'baseline';
                $subLabel = $cell['rir'] !== null
                    ? ('RIR ' . $this->fmtNum($cell['rir']))
                    : ($cell['rpe'] !== null ? ('RPE ' . $this->fmtNum($cell['rpe'])) : 'Base');

                if ($prevCell !== null) {
                    $wDiff = round($weight - (float) $prevCell['weight'], 2);
                    $rDiff = $reps - (int) $prevCell['reps'];
                    $prevE1rm = (float) $prevCell['e1rm'];
                    $e1rmDiffPct = $prevE1rm > 0 ? (($e1rm - $prevE1rm) / $prevE1rm) * 100.0 : 0.0;

                    $orderChanged = ((int) $cell['position'] !== (int) $prevCell['position']);

                    // Formato compacto de delta: "+2.5 =r", "= +1r", "+2.5 -1r", "= =r"
                    $wPart = abs($wDiff) < 0.01 ? '=' : (($wDiff > 0 ? '+' : '') . $this->fmtNum($wDiff));
                    $rPart = $rDiff === 0 ? '=r' : (($rDiff > 0 ? '+' : '') . $rDiff . 'r');
                    $subLabel = "{$wPart} {$rPart}";

                    if ($wDiff > 0 && $rDiff >= 0) {
                        $status = 'strong_up';
                    } elseif ($e1rmDiffPct >= 3.0) {
                        $status = 'strong_up';
                    } elseif ($e1rm > $prevE1rm + 0.05 || ($wDiff == 0 && $rDiff > 0)) {
                        $status = 'up';
                    } elseif (abs($wDiff) < 0.01 && $rDiff === 0) {
                        $status = 'same';
                    } elseif ($e1rm < $prevE1rm - 0.05 || ($wDiff == 0 && $rDiff < 0)) {
                        $status = 'down';
                    } else {
                        $status = 'same';
                    }

                    if ($maxE1rmSoFar !== null && $e1rm > $maxE1rmSoFar + 0.05) {
                        $isPr = true;
                    }
                }

                $maxE1rmSoFar = $maxE1rmSoFar === null ? $e1rm : max($maxE1rmSoFar, $e1rm);
                $prevCell = $cell;

                $cell['status'] = $status;
                $cell['sub_label'] = $subLabel;
                $cell['order_changed'] = $orderChanged;
                $cell['is_pr'] = $isPr;
                $cell['top_label'] = $this->fmtNum($weight) . '×' . $reps;

                $evaluatedCells[$colIdx] = $cell;
            }

            // Invertir celdas para mostrar de la sesión más reciente (izquierda) a la más antigua (derecha)
            $row['cells'] = array_reverse($evaluatedCells);
            $rows[] = $row;
        }

        // Invertir columnas para mostrar de la sesión más reciente a la más antigua
        $columns = array_reverse($columns);

        // Ordenar ejercicios de los más recientes a los más antiguos (desempate por orden en la sesión)
        usort($rows, function ($a, $b) {
            if (($b['latest_at'] ?? 0) !== ($a['latest_at'] ?? 0)) {
                return ($b['latest_at'] ?? 0) <=> ($a['latest_at'] ?? 0);
            }
            return $a['first_order'] <=> $b['first_order'];
        });

        return [
            'plans' => array_values($plansMap),
            'days' => array_values($daysMap),
            'selected_plan_id' => $planId,
            'show_all_plans' => $showAllPlans,
            'total_sessions' => $allSessions->count(),
            'compare_plan_id' => $comparePlanId,
            'selected_day_number' => $dayNumber,
            'columns' => $columns,
            'rows' => $rows,
        ];
    }

    protected function filterSessions(Collection $sessions, ?int $planId, ?int $dayNumber): Collection
    {
        return $sessions->filter(function (WorkoutSession $s) use ($planId, $dayNumber) {
            if ($planId && (int) ($s->trainingDay?->monthly_plan_id ?? 0) !== (int) $planId) {
                return false;
            }
            if ($dayNumber !== null && (int) ($s->trainingDay?->day_number ?? 0) !== (int) $dayNumber) {
                return false;
            }
            return $s->exerciseLogs->isNotEmpty();
        })->values();
    }

    protected function makeColumnMeta(WorkoutSession $session, string $code, string $subtitle, bool $isComparison): array
    {
        return [
            'session_id' => $session->id,
            'code' => $code,
            'subtitle' => $subtitle,
            'is_comparison' => $isComparison,
            'day_label' => $session->trainingDay?->label ?? '',
            'date_full' => $session->start_time?->format('d/m/Y H:i') ?? '',
            'comments' => trim((string) ($session->comments ?? '')),
        ];
    }

    protected function estimate1RM(float $weight, int $reps): float
    {
        if ($weight <= 0 || $reps <= 0) {
            return (float) $reps;
        }
        return round($weight * (1 + ($reps / 30.0)), 2);
    }

    protected function fmtNum(float $num): string
    {
        $rounded = round($num, 1);
        return fmod($rounded, 1.0) == 0.0 ? (string) (int) $rounded : (string) $rounded;
    }
}
