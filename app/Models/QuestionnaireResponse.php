<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionnaireResponse extends Model
{
    protected $fillable = [
        'coach_questionnaire_id',
        'client_id',
        'client_progress_log_id',
        'answers',
        'submitted_at',
    ];

    protected $casts = [
        'answers' => 'array',
        'submitted_at' => 'datetime',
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
}
