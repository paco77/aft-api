<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExerciseLog extends Model
{
    protected $fillable = [
        'workout_session_id',
        'planned_exercise_id',
        'tonnage',
    ];

    protected $casts = [
        'tonnage' => 'float',
    ];

    public function recalculateTonnage(): float
    {
        $total = (float) $this->setLogs()
            ->selectRaw('COALESCE(SUM(COALESCE(weight, 0) * COALESCE(reps, 0)), 0) as total')
            ->value('total');

        $rounded = round($total, 2);
        $this->updateQuietly(['tonnage' => $rounded]);

        return $rounded;
    }

    public function workoutSession()
    {
        return $this->belongsTo(WorkoutSession::class);
    }

    public function plannedExercise()
    {
        return $this->belongsTo(PlannedExercise::class);
    }

    public function setLogs()
    {
        return $this->hasMany(SetLog::class);
    }

    protected static function booted()
    {
        static::deleting(function ($log) {
            $log->setLogs()->delete();
        });
    }
}
