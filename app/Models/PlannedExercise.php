<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlannedExercise extends Model
{
    protected $fillable = [
        'training_day_id',
        'exercise_id',
        'client_id',
        'coach_id',
        'sets',
        'min_reps',
        'max_reps',
        'instruction',
        'rir',
        'video_url',
        'superset_id',
        'archived_at',
    ];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    public function trainingDay()
    {
        return $this->belongsTo(TrainingDay::class);
    }

    public function exercise()
    {
        return $this->belongsTo(Exercise::class);
    }

    public function exerciseLogs()
    {
        return $this->hasMany(ExerciseLog::class);
    }

    public function client()
    {
        return $this->belongsTo(User::class , 'client_id');
    }

    public function coach()
    {
        return $this->belongsTo(User::class , 'coach_id');
    }

    /**
     * Quita el ejercicio del plan sin perder historial: si tiene series registradas
     * se archiva, de lo contrario se elimina.
     */
    public function removeSafely(): void
    {
        if ($this->exerciseLogs()->exists()) {
            $this->update(['archived_at' => now()]);
            return;
        }

        $this->delete();
    }

    protected static function booted()
    {
        static::deleting(function ($exercise) {
            $exercise->exerciseLogs()->each(function ($log) {
                $log->delete();
            });
        });
    }
}
