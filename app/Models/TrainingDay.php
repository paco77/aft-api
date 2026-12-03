<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingDay extends Model
{
    protected $fillable = [
        'user_id',
        'monthly_plan_id',
        'label',
        'description',
        'day_number',
        'estimated_minutes',
        'muscle_groups',
        'target_volumes',
        'comment',
        'archived_at',
    ];

    protected $casts = [
        'muscle_groups' => 'array',
        'target_volumes' => 'array',
        'estimated_minutes' => 'integer',
        'archived_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function monthlyPlan()
    {
        return $this->belongsTo(MonthlyPlan::class);
    }

    /**
     * Ejercicios activos del día (excluye los archivados).
     */
    public function plannedExercises()
    {
        return $this->hasMany(PlannedExercise::class)->whereNull('archived_at');
    }

    /**
     * Todos los ejercicios, incluidos los archivados.
     */
    public function allPlannedExercises()
    {
        return $this->hasMany(PlannedExercise::class);
    }

    public function workoutSessions()
    {
        return $this->hasMany(WorkoutSession::class);
    }

    /**
     * Quita el día del plan sin perder historial: si tiene sesiones registradas se archiva,
     * de lo contrario se elimina definitivamente.
     */
    public function removeSafely(): void
    {
        if ($this->workoutSessions()->exists()) {
            $this->plannedExercises()->get()->each(fn ($pe) => $pe->removeSafely());
            $this->update(['archived_at' => now()]);
            return;
        }

        $this->delete();
    }

    protected static function booted()
    {
        static::deleting(function ($day) {
            $day->allPlannedExercises()->each(function ($exercise) {
                $exercise->delete();
            });
            $day->workoutSessions()->each(function ($session) {
                $session->delete();
            });
        });
    }
}
