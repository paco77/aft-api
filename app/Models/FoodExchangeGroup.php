<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodExchangeGroup extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'short_name',
        'color',
        'calories_per_eq',
        'protein_per_eq',
        'carbs_per_eq',
        'fat_per_eq',
        'fiber_per_eq',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'calories_per_eq' => 'float',
        'protein_per_eq' => 'float',
        'carbs_per_eq' => 'float',
        'fat_per_eq' => 'float',
        'fiber_per_eq' => 'float',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function subgroups()
    {
        return $this->hasMany(FoodExchangeSubgroup::class);
    }

    public function foods()
    {
        return $this->hasMany(Food::class, 'food_exchange_group_id');
    }

    public function exchangeDefinitions()
    {
        return $this->hasMany(FoodExchangeDefinition::class, 'food_exchange_group_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
