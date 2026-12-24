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
        'food_id',
        'food_exchange_group_id',
        'fatsecret_food_id',
        'name',
        'serving_size',
        'serving_unit',
        'equivalents',
        'is_interchangeable',
        'calories',
        'protein',
        'carbs',
        'fat',
        'fiber',
    ];

    protected $casts = [
        'option' => 'integer',
        'equivalents' => 'float',
        'is_interchangeable' => 'boolean',
        'calories' => 'float',
        'protein' => 'float',
        'carbs' => 'float',
        'fat' => 'float',
        'fiber' => 'float',
        'serving_size' => 'float',
    ];

    public function meal()
    {
        return $this->belongsTo(NutritionPlanMeal::class , 'nutrition_plan_meal_id');
    }

    public function food()
    {
        return $this->belongsTo(Food::class);
    }

    public function exchangeGroup()
    {
        return $this->belongsTo(FoodExchangeGroup::class, 'food_exchange_group_id');
    }
}
