<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NutritionPlanVersion extends Model
{
    protected $fillable = [
        'nutrition_plan_id',
        'version_number',
        'status',
        'modality',
        'published_by',
        'change_notes',
        'snapshot',
        'published_at',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'snapshot' => 'array',
        'published_at' => 'datetime',
    ];

    public function nutritionPlan()
    {
        return $this->belongsTo(NutritionPlan::class);
    }

    public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
