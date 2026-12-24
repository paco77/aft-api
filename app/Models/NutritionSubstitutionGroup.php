<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NutritionSubstitutionGroup extends Model
{
    protected $fillable = [
        'nutrition_plan_id',
        'nutrition_plan_meal_id',
        'food_exchange_group_id',
        'name',
        'equivalents',
        'allow_combinations',
        'restrictions',
        'is_active',
    ];

    protected $casts = [
        'equivalents' => 'float',
        'allow_combinations' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function nutritionPlan()
    {
        return $this->belongsTo(NutritionPlan::class);
    }

    public function meal()
    {
        return $this->belongsTo(NutritionPlanMeal::class, 'nutrition_plan_meal_id');
    }

    public function exchangeGroup()
    {
        return $this->belongsTo(FoodExchangeGroup::class, 'food_exchange_group_id');
    }

    public function options()
    {
        return $this->hasMany(NutritionSubstitutionOption::class);
    }

    public function activeOptions()
    {
        return $this->options()->where('is_active', true);
    }

    public function patientSubstitutions()
    {
        return $this->hasMany(NutritionPatientSubstitution::class);
    }
}
