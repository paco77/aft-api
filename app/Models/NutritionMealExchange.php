<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NutritionMealExchange extends Model
{
    protected $fillable = [
        'nutrition_plan_meal_id',
        'food_exchange_group_id',
        'option',
        'equivalents',
        'is_interchangeable',
        'notes',
    ];

    protected $casts = [
        'option' => 'integer',
        'equivalents' => 'float',
        'is_interchangeable' => 'boolean',
    ];

    public function meal()
    {
        return $this->belongsTo(NutritionPlanMeal::class, 'nutrition_plan_meal_id');
    }

    public function exchangeGroup()
    {
        return $this->belongsTo(FoodExchangeGroup::class, 'food_exchange_group_id');
    }
}
