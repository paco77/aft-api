<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NutritionPlanExchange extends Model
{
    protected $fillable = [
        'nutrition_plan_id',
        'food_exchange_group_id',
        'daily_equivalents',
        'notes',
    ];

    protected $casts = [
        'daily_equivalents' => 'float',
    ];

    public function nutritionPlan()
    {
        return $this->belongsTo(NutritionPlan::class);
    }

    public function exchangeGroup()
    {
        return $this->belongsTo(FoodExchangeGroup::class, 'food_exchange_group_id');
    }
}
