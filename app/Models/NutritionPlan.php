<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User; // Assuming User model is in App\Models
use App\Models\NutritionPlanMeal; // Assuming NutritionPlanMeal model is in App\Models

class NutritionPlan extends Model
{
    public const MODALITY_GRAMS = 'grams';
    public const MODALITY_EQUIVALENTS = 'equivalents';
    public const MODALITY_COMBINED = 'combined';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'coach_id',
        'client_id',
        'name',
        'description',
        'total_calories',
        'total_protein',
        'total_carbs',
        'total_fat',
        'target_fiber',
        'total_fiber',
        'tdee',
        'target_calories',
        'gender',
        'weight',
        'height',
        'age',
        'activity_level',
        'formula',
        'objective',
        'modality',
        'status',
        'current_version',
        'published_at',
        'caloric_adjustment',
    ];

    protected $casts = [
        'total_calories' => 'float',
        'total_protein' => 'float',
        'total_carbs' => 'float',
        'total_fat' => 'float',
        'target_fiber' => 'float',
        'total_fiber' => 'float',
        'current_version' => 'integer',
        'published_at' => 'datetime',
    ];

    public function coach()
    {
        return $this->belongsTo(User::class , 'coach_id');
    }

    public function client()
    {
        return $this->belongsTo(User::class , 'client_id');
    }

    public function meals()
    {
        return $this->hasMany(NutritionPlanMeal::class);
    }

    public function planExchanges()
    {
        return $this->hasMany(NutritionPlanExchange::class);
    }

    public function substitutionGroups()
    {
        return $this->hasMany(NutritionSubstitutionGroup::class);
    }

    public function patientSubstitutions()
    {
        return $this->hasMany(NutritionPatientSubstitution::class);
    }

    public function versions()
    {
        return $this->hasMany(NutritionPlanVersion::class)->orderByDesc('version_number');
    }

    protected static function booted()
    {
        static::deleting(function ($plan) {
            $plan->meals()->each(function ($meal) {
                $meal->delete();
            });
        });
    }
}
