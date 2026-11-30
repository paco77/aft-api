<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\NutritionPlanMeal;

class MealFood extends Model
{
    protected $table = 'meal_foods';

    protected $fillable = [
        'nutrition_plan_meal_id',
        'option',
        'fatsecret_food_id',
        'name',
        'serving_size',
        'serving_unit',
        'calories',
        'protein',
        'carbs',
        'fat',
    ];

    protected $casts = [
        'option' => 'integer',
        'calories' => 'float',
        'protein' => 'float',
        'carbs' => 'float',
        'fat' => 'float',
        'serving_size' => 'float',
    ];

    public function meal()
    {
        return $this->belongsTo(NutritionPlanMeal::class , 'nutrition_plan_meal_id');
    }
}
