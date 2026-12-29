<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExerciseLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sets = SetLogResource::collection($this->setLogs);
        $computedTonnage = round($this->setLogs->reduce(
            fn ($carry, $set) => $carry + ((float) ($set->weight ?? 0) * (float) ($set->reps ?? 0)),
            0.0
        ), 2);
        $tonnage = ($this->tonnage !== null && (float) $this->tonnage > 0)
            ? round((float) $this->tonnage, 2)
            : $computedTonnage;

        return [
            'id' => $this->id,
            'planned_exercise' => new PlannedExerciseResource($this->plannedExercise),
            'tonnage' => $tonnage,
            'setLogs' => $sets,
            'set_logs' => $sets,
            'sets' => $sets, // Keep for compat
        ];
    }
}
