<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlyPlan extends Model
{
    protected $fillable = [
        'user_id',
        'assigned_client_id',
        'month',
        'year',
        'days_per_week',
        'split_type',
        'comment',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedClient()
    {
        return $this->belongsTo(User::class , 'assigned_client_id');
    }

    /**
     * Días activos del plan (excluye los archivados que solo se conservan por su historial).
     */
    public function trainingDays()
    {
        return $this->hasMany(TrainingDay::class)->whereNull('archived_at');
    }

    /**
     * Todos los días, incluidos los archivados (para historial de sesiones).
     */
    public function allTrainingDays()
    {
        return $this->hasMany(TrainingDay::class);
    }

    public function getNameAttribute()
    {
        return $this->split_type ?: ($this->month . ' ' . $this->year);
    }

    protected static function booted()
    {
        static::deleting(function ($plan) {
            $plan->allTrainingDays()->each(function ($day) {
                $day->delete();
            });
        });
    }
}
