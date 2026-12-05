<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoachQuestionnaire extends Model
{
    public const TYPE_ONBOARDING = 'onboarding';
    public const TYPE_REVIEW = 'review';

    protected $fillable = [
        'coach_id',
        'title',
        'description',
        'type',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function coach()
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    public function questions()
    {
        return $this->hasMany(QuestionnaireQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    public function responses()
    {
        return $this->hasMany(QuestionnaireResponse::class)->latest('submitted_at')->latest('id');
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === self::TYPE_REVIEW
            ? 'Cada Revisión'
            : 'Nuevos Clientes';
    }
}
