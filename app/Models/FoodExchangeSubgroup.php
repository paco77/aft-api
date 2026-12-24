<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodExchangeSubgroup extends Model
{
    protected $fillable = [
        'food_exchange_group_id',
        'name',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function group()
    {
        return $this->belongsTo(FoodExchangeGroup::class, 'food_exchange_group_id');
    }

    public function foods()
    {
        return $this->hasMany(Food::class, 'food_exchange_subgroup_id');
    }
}
