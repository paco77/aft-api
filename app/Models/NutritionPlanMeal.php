<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NutritionPlanMeal extends Model
{
    protected $fillable = [
        'nutrition_plan_id',
        'name',
        'time',
    ];

    public function nutritionPlan()
    {
        return $this->belongsTo(NutritionPlan::class);
    }

    public function foods()
    {
        return $this->hasMany(MealFood::class);
    }

    public function exchanges()
    {
        return $this->hasMany(NutritionMealExchange::class, 'nutrition_plan_meal_id');
    }

    public function exchangesOption1()
    {
        return $this->exchanges()->where(function ($q) {
            $q->where('option', 1)->orWhereNull('option');
        });
    }

    public function exchangesOption2()
    {
        return $this->exchanges()->where('option', 2);
    }

    public function substitutionGroups()
    {
        return $this->hasMany(NutritionSubstitutionGroup::class, 'nutrition_plan_meal_id');
    }

    public function foodsOption1()
    {
        return $this->foods()->where(function ($q) {
            $q->where('option', 1)->orWhereNull('option');
        });
    }

    public function foodsOption2()
    {
        return $this->foods()->where('option', 2);
    }

    public function getTotalsForOption(int $option = 1): array
    {
        $foods = $this->foods->filter(function ($f) use ($option) {
            return ($f->option ?? 1) == $option;
        });

        return [
            'calories' => round($foods->sum('calories'), 2),
            'protein' => round($foods->sum('protein'), 2),
            'carbs' => round($foods->sum('carbs'), 2),
            'fat' => round($foods->sum('fat'), 2),
            'count' => $foods->count(),
        ];
    }

    public function compareOptions(): array
    {
        $t1 = $this->getTotalsForOption(1);
        $t2 = $this->getTotalsForOption(2);

        $calcDiff = function ($val1, $val2) {
            $base = max((float)$val1, (float)$val2);
            if ($base <= 0) return 0.0;
            return round((abs((float)$val1 - (float)$val2) / $base) * 100, 2);
        };

        $diffCal = $calcDiff($t1['calories'], $t2['calories']);
        $diffProt = $calcDiff($t1['protein'], $t2['protein']);
        $diffCarbs = $calcDiff($t1['carbs'], $t2['carbs']);
        $diffFat = $calcDiff($t1['fat'], $t2['fat']);

        $threshold = 10.0;
        $hasOption2 = $t2['count'] > 0;
        $isValid = (!$hasOption2 || $t1['count'] === 0) || (
            $diffCal <= $threshold &&
            $diffProt <= $threshold &&
            $diffCarbs <= $threshold &&
            $diffFat <= $threshold
        );

        return [
            'option_1' => $t1,
            'option_2' => $t2,
            'threshold' => $threshold,
            'has_option_2' => $hasOption2,
            'diff' => [
                'calories' => $diffCal,
                'protein' => $diffProt,
                'carbs' => $diffCarbs,
                'fat' => $diffFat,
            ],
            'diff_calories' => $diffCal,
            'diff_protein' => $diffProt,
            'diff_carbs' => $diffCarbs,
            'diff_fat' => $diffFat,
            'is_valid' => $isValid,
            'meets_rule' => $isValid,
            'exceeded' => array_filter([
                'calories' => $hasOption2 && $diffCal > $threshold,
                'protein' => $hasOption2 && $diffProt > $threshold,
                'carbs' => $hasOption2 && $diffCarbs > $threshold,
                'fat' => $hasOption2 && $diffFat > $threshold,
            ]),
        ];
    }

    protected static function booted()
    {
        static::deleting(function ($meal) {
            $meal->foods()->delete();
        });
    }
}
