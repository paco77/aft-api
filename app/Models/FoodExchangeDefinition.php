<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodExchangeDefinition extends Model
{
    protected $fillable = [
        'food_id',
        'food_exchange_group_id',
        'grams_per_equivalent',
        'household_measure',
        'version',
        'is_current',
        'effective_from',
        'created_by',
    ];

    protected $casts = [
        'grams_per_equivalent' => 'float',
        'version' => 'integer',
        'is_current' => 'boolean',
        'effective_from' => 'datetime',
    ];

    public function food()
    {
        return $this->belongsTo(Food::class);
    }

    public function exchangeGroup()
    {
        return $this->belongsTo(FoodExchangeGroup::class, 'food_exchange_group_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }
}
