<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NutritionPatientSubstitution extends Model
{
    protected $fillable = [
        'nutrition_plan_id',
        'nutrition_plan_version_id',
        'nutrition_plan_meal_id',
        'nutrition_substitution_group_id',
        'nutrition_substitution_option_id',
        'patient_id',
        'original_food_id',
        'applied_equivalents',
        'substituted_at',
        'notes',
    ];

    protected $casts = [
        'applied_equivalents' => 'float',
        'substituted_at' => 'datetime',
    ];

    public function nutritionPlan()
    {
        return $this->belongsTo(NutritionPlan::class);
    }

    public function planVersion()
    {
        return $this->belongsTo(NutritionPlanVersion::class, 'nutrition_plan_version_id');
    }

    public function meal()
    {
        return $this->belongsTo(NutritionPlanMeal::class, 'nutrition_plan_meal_id');
    }

    public function substitutionGroup()
    {
        return $this->belongsTo(NutritionSubstitutionGroup::class, 'nutrition_substitution_group_id');
    }

    public function substitutionOption()
    {
        return $this->belongsTo(NutritionSubstitutionOption::class, 'nutrition_substitution_option_id');
    }

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function originalFood()
    {
        return $this->belongsTo(Food::class, 'original_food_id');
    }
}
