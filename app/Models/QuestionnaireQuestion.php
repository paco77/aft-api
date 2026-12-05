<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionnaireQuestion extends Model
{
    public const TYPE_OPEN = 'open';
    public const TYPE_CHECKBOX = 'checkbox';

    protected $fillable = [
        'coach_questionnaire_id',
        'question_text',
        'question_type',
        'options',
        'is_required',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
        'is_required' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function questionnaire()
    {
        return $this->belongsTo(CoachQuestionnaire::class, 'coach_questionnaire_id');
    }
}
