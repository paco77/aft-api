<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NutritionSubstitutionOption extends Model
{
    protected $fillable = [
        'nutrition_substitution_group_id',
        'food_id',
        'combination_label',
        'combination_items',
        'quantity',
        'unit',
        'equivalents',
        'is_combination',
        'is_active',
    ];

    protected $casts = [
        'combination_items' => 'array',
        'quantity' => 'float',
        'equivalents' => 'float',
        'is_combination' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function substitutionGroup()
    {
        return $this->belongsTo(NutritionSubstitutionGroup::class, 'nutrition_substitution_group_id');
    }

    public function food()
    {
        return $this->belongsTo(Food::class);
    }
}
