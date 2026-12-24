<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Food extends Model
{
    protected $table = 'foods';

    protected $fillable = [
        'food_category_id',
        'food_exchange_group_id',
        'food_exchange_subgroup_id',
        'subcategory',
        'name',
        'description',
        'state',
        'portion_type',
        'portion_detail',
        'base_quantity',
        'base_unit',
        'gram_weight',
        'gross_weight',
        'edible_portion_pct',
        'edible_weight',
        'calories',
        'protein',
        'carbs',
        'fat',
        'fiber',
        'sodium',
        'fiber_per_100g',
        'sodium_per_100g',
        'grams_per_equivalent',
        'equivalents_per_portion',
        'is_active',
    ];

    protected $casts = [
        'base_quantity' => 'float',
        'gram_weight' => 'float',
        'gross_weight' => 'float',
        'edible_portion_pct' => 'float',
        'edible_weight' => 'float',
        'calories' => 'float',
        'protein' => 'float',
        'carbs' => 'float',
        'fat' => 'float',
        'fiber' => 'float',
        'sodium' => 'float',
        'fiber_per_100g' => 'float',
        'sodium_per_100g' => 'float',
        'grams_per_equivalent' => 'float',
        'equivalents_per_portion' => 'float',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(FoodCategory::class, 'food_category_id');
    }

    public function exchangeGroup()
    {
        return $this->belongsTo(FoodExchangeGroup::class, 'food_exchange_group_id');
    }

    public function exchangeSubgroup()
    {
        return $this->belongsTo(FoodExchangeSubgroup::class, 'food_exchange_subgroup_id');
    }

    public function exchangeDefinitions()
    {
        return $this->hasMany(FoodExchangeDefinition::class);
    }

    public function currentExchangeDefinition()
    {
        return $this->hasOne(FoodExchangeDefinition::class)->where('is_current', true)->latestOfMany('version');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
