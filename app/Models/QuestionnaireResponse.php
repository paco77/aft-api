<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class QuestionnaireResponse extends Model
{
    protected $fillable = [
        'coach_questionnaire_id',
        'client_id',
        'client_progress_log_id',
        'period_year',
        'period_month',
        'period_key',
        'nutrition_plan_id',
        'is_closed',
        'closed_at',
        'metric_adherence',
        'metric_hunger',
        'metric_digestion',
        'metric_hydration',
        'metric_energy',
        'answers',
        'submitted_at',
        'coach_viewed_at',
    ];

    protected $casts = [
        'period_year' => 'integer',
        'period_month' => 'integer',
        'is_closed' => 'boolean',
        'closed_at' => 'datetime',
        'metric_adherence' => 'float',
        'metric_hunger' => 'float',
        'metric_digestion' => 'float',
        'metric_hydration' => 'float',
        'metric_energy' => 'float',
        'answers' => 'array',
        'submitted_at' => 'datetime',
        'coach_viewed_at' => 'datetime',
    ];

    public function questionnaire()
    {
        return $this->belongsTo(CoachQuestionnaire::class, 'coach_questionnaire_id');
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function progressLog()
    {
        return $this->belongsTo(ClientProgressLog::class, 'client_progress_log_id');
    }

    public function nutritionPlan()
    {
        return $this->belongsTo(NutritionPlan::class, 'nutrition_plan_id');
    }

    public function scopeUnreadByCoach($query)
    {
        return $query->whereNull('coach_viewed_at');
    }

    public function getPeriodLabelAttribute(): string
    {
        if ($this->period_year && $this->period_month) {
            return ucfirst(Carbon::createFromDate($this->period_year, $this->period_month, 1)->locale('es')->translatedFormat('F Y'));
        }
        $dt = $this->submitted_at ?? $this->created_at;
        return $dt ? ucfirst($dt->locale('es')->translatedFormat('F Y')) : 'Sin periodo';
    }
}
