<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MonthlyPlanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Incluye sesiones de días archivados (conservados por historial), agrupadas por número de día
        $logsByDay = [];
        $allDays = $this->allTrainingDays()->with('workoutSessions.exerciseLogs.setLogs')->get();
        foreach ($allDays as $day) {
            foreach ($day->workoutSessions as $session) {
                $logsByDay[(int) $day->day_number][] = $session;
            }
        }
        ksort($logsByDay);

        $logs = [];
        foreach ($logsByDay as $dayNumber => $daySessions) {
            usort($daySessions, fn ($a, $b) => $a->id <=> $b->id);
            $sessions = [];
            foreach ($daySessions as $index => $session) {
                $exercises = [];
                foreach ($session->exerciseLogs as $exLog) {
                    $computedTonnage = round($exLog->setLogs->reduce(
                        fn ($carry, $set) => $carry + ((float) ($set->weight ?? 0) * (float) ($set->reps ?? 0)),
                        0.0
                    ), 2);
                    $tonnage = ($exLog->tonnage !== null && (float) $exLog->tonnage > 0)
                        ? round((float) $exLog->tonnage, 2)
                        : $computedTonnage;

                    $exercises[] = [
                        'exerciseId' => $exLog->planned_exercise_id,
                        'tonnage' => $tonnage,
                        'setLogs' => $exLog->setLogs->map(function ($set) {
                            return [
                                'reps' => $set->reps,
                                'weight' => $set->weight,
                            ];
                        }),
                    ];
                }
                $sessions[] = [
                    'sessionNumber' => $index + 1,
                    'date' => $session->start_time->toIso8601String(),
                    'duration' => $session->duration,
                    'exercises' => $exercises,
                    'comment' => $session->comments,
                ];
            }

            if (!empty($sessions)) {
                $logs[] = [
                    'dayNumber' => $dayNumber,
                    'sessions' => $sessions,
                ];
            }
        }

        return [
            'id' => $this->id,
            'coach' => new UserResource($this->user),
            'client' => new UserResource($this->assignedClient),
            'assigned_client_id' => $this->assigned_client_id,
            'month' => $this->month,
            'year' => $this->year,
            'days_per_week' => $this->days_per_week,
            'split_type' => $this->split_type,
            'comment' => $this->comment,
            'training_days' => TrainingDayResource::collection($this->trainingDays),
            'logs' => $logs,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
