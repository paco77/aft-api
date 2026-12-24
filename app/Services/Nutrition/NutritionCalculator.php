<?php

namespace App\Services\Nutrition;

use App\Models\FoodExchangeGroup;
use App\Models\NutritionPlan;

class NutritionCalculator
{
    public function __construct(
        protected ExchangeCalculator $exchangeCalculator
    ) {}

    /**
     * Calcula los nutrientes totales, por comida, equivalentes, diferencia y % de cumplimiento
     * para planes en modalidad 'grams', 'equivalents' o 'combined', evitando doble conteo.
     */
    public function calculatePlan(NutritionPlan $plan, int $option = 1): array
    {
        $plan->loadMissing([
            'meals.foods.exchangeGroup',
            'meals.exchanges.exchangeGroup',
            'planExchanges.exchangeGroup',
        ]);

        $modality = $plan->modality ?: NutritionPlan::MODALITY_GRAMS;

        $targets = [
            'calories' => round((float) ($plan->target_calories ?: $plan->total_calories ?: 0), 2),
            'protein' => round((float) ($plan->total_protein ?? 0), 2),
            'carbs' => round((float) ($plan->total_carbs ?? 0), 2),
            'fat' => round((float) ($plan->total_fat ?? 0), 2),
            'fiber' => round((float) ($plan->target_fiber ?? 0), 2),
        ];

        $dailyTotals = $this->emptyMacros();
        $dailyEquivalentsByGroup = [];
        $mealsBreakdown = [];

        foreach ($plan->meals as $meal) {
            $mealExchanges = $meal->exchanges->filter(fn ($ex) => (int) ($ex->option ?? 1) === $option);
            $mealFoods = $meal->foods->filter(fn ($f) => (int) ($f->option ?? 1) === $option);

            $exchangeTotals = $this->emptyMacros();
            $foodTotals = $this->emptyMacros();
            $mealEquivalentsByGroup = [];
            $coveredExchangeGroupIds = [];

            // 1. Sumar equivalentes asignados a la comida (modalidad equivalents o combined)
            if ($modality !== NutritionPlan::MODALITY_GRAMS) {
                foreach ($mealExchanges as $ex) {
                    $eq = (float) $ex->equivalents;
                    if ($eq <= 0 || !$ex->exchangeGroup) {
                        continue;
                    }
                    $group = $ex->exchangeGroup;
                    $coveredExchangeGroupIds[$group->id] = true;

                    $nutrients = $this->exchangeCalculator->calculateGroupNutrients($group, $eq);
                    $this->accumulate($exchangeTotals, $nutrients);
                    $this->addGroupEquivalents($mealEquivalentsByGroup, $group, $eq);
                    $this->addGroupEquivalents($dailyEquivalentsByGroup, $group, $eq);
                }
            }

            // 2. Sumar alimentos específicos (modalidad grams o combined) sin duplicar nutrientes
            if ($modality !== NutritionPlan::MODALITY_EQUIVALENTS) {
                foreach ($mealFoods as $foodItem) {
                    // Evitar doble conteo en planes combinados: si el alimento está marcado como
                    // intercambiable y su grupo SMAE ya tiene equivalentes contabilizados en esta comida, omitir.
                    if (
                        $modality === NutritionPlan::MODALITY_COMBINED
                        && $foodItem->is_interchangeable
                        && $foodItem->food_exchange_group_id
                        && isset($coveredExchangeGroupIds[$foodItem->food_exchange_group_id])
                    ) {
                        continue;
                    }

                    $itemNutrients = [
                        'calories' => (float) $foodItem->calories,
                        'protein' => (float) $foodItem->protein,
                        'carbs' => (float) $foodItem->carbs,
                        'fat' => (float) $foodItem->fat,
                        'fiber' => (float) ($foodItem->fiber ?? 0),
                    ];
                    $this->accumulate($foodTotals, $itemNutrients);

                    if ($foodItem->food_exchange_group_id && (float) ($foodItem->equivalents ?? 0) > 0 && $foodItem->exchangeGroup) {
                        $this->addGroupEquivalents($mealEquivalentsByGroup, $foodItem->exchangeGroup, (float) $foodItem->equivalents);
                        $this->addGroupEquivalents($dailyEquivalentsByGroup, $foodItem->exchangeGroup, (float) $foodItem->equivalents);
                    }
                }
            }

            $mealTotals = $this->sumMacroArrays($foodTotals, $exchangeTotals);
            $this->accumulate($dailyTotals, $mealTotals);

            $mealsBreakdown[] = [
                'meal_id' => $meal->id,
                'name' => $meal->name,
                'time' => $meal->time,
                'totals' => $this->roundMacros($mealTotals),
                'foods_totals' => $this->roundMacros($foodTotals),
                'exchanges_totals' => $this->roundMacros($exchangeTotals),
                'equivalents_by_group' => array_values($mealEquivalentsByGroup),
                'total_equivalents' => round(array_sum(array_column($mealEquivalentsByGroup, 'equivalents')), 2),
            ];
        }

        // Si el plan es por equivalentes y aún no tiene comidas distribuidas, calcular desde planExchanges diarios
        if ($modality === NutritionPlan::MODALITY_EQUIVALENTS && count($mealsBreakdown) === 0 && $plan->planExchanges->isNotEmpty()) {
            foreach ($plan->planExchanges as $pe) {
                $eq = (float) $pe->daily_equivalents;
                if ($eq <= 0 || !$pe->exchangeGroup) {
                    continue;
                }
                $nutrients = $this->exchangeCalculator->calculateGroupNutrients($pe->exchangeGroup, $eq);
                $this->accumulate($dailyTotals, $nutrients);
                $this->addGroupEquivalents($dailyEquivalentsByGroup, $pe->exchangeGroup, $eq);
            }
        }

        $roundedTotals = $this->roundMacros($dailyTotals);
        $totalEquivalents = round(array_sum(array_column($dailyEquivalentsByGroup, 'equivalents')), 2);

        return [
            'modality' => $modality,
            'option' => $option,
            'targets' => $targets,
            'totals' => array_merge($roundedTotals, ['total_equivalents' => $totalEquivalents]),
            'differences' => $this->calculateDifferences($targets, $roundedTotals),
            'compliance_pct' => $this->calculateCompliance($targets, $roundedTotals),
            'equivalents_by_group' => array_values($dailyEquivalentsByGroup),
            'meals' => $mealsBreakdown,
        ];
    }

    /**
     * Calcula resultados nutricionales directamente desde un payload en memoria (para vista en vivo del constructor).
     *
     * @param array<int, array<string, mixed>> $mealsPayload
     * @param array<string, float|int> $targets
     */
    public function calculateFromPayload(
        array $mealsPayload,
        array $targets = [],
        string $modality = NutritionPlan::MODALITY_GRAMS
    ): array {
        $groupsById = FoodExchangeGroup::all()->keyBy('id');

        $normalizedTargets = [
            'calories' => round((float) ($targets['calories'] ?? 0), 2),
            'protein' => round((float) ($targets['protein'] ?? 0), 2),
            'carbs' => round((float) ($targets['carbs'] ?? 0), 2),
            'fat' => round((float) ($targets['fat'] ?? 0), 2),
            'fiber' => round((float) ($targets['fiber'] ?? 0), 2),
        ];

        $dailyTotals = $this->emptyMacros();
        $dailyEquivalentsByGroup = [];
        $mealsBreakdown = [];

        foreach ($mealsPayload as $idx => $mealData) {
            $exchangeTotals = $this->emptyMacros();
            $foodTotals = $this->emptyMacros();
            $mealEquivalentsByGroup = [];
            $coveredGroupIds = [];

            if ($modality !== NutritionPlan::MODALITY_GRAMS) {
                foreach (($mealData['exchanges'] ?? []) as $ex) {
                    $groupId = (int) ($ex['food_exchange_group_id'] ?? 0);
                    $eq = (float) ($ex['equivalents'] ?? 0);
                    $group = $groupsById->get($groupId);
                    if (!$group || $eq <= 0) {
                        continue;
                    }
                    $coveredGroupIds[$groupId] = true;
                    $nutrients = $this->exchangeCalculator->calculateGroupNutrients($group, $eq);
                    $this->accumulate($exchangeTotals, $nutrients);
                    $this->addGroupEquivalents($mealEquivalentsByGroup, $group, $eq);
                    $this->addGroupEquivalents($dailyEquivalentsByGroup, $group, $eq);
                }
            }

            if ($modality !== NutritionPlan::MODALITY_EQUIVALENTS) {
                foreach (($mealData['foods'] ?? []) as $foodItem) {
                    $groupId = (int) ($foodItem['food_exchange_group_id'] ?? 0);
                    $isInterchangeable = (bool) ($foodItem['is_interchangeable'] ?? false);

                    if ($modality === NutritionPlan::MODALITY_COMBINED && $isInterchangeable && $groupId && isset($coveredGroupIds[$groupId])) {
                        continue;
                    }

                    $this->accumulate($foodTotals, [
                        'calories' => (float) ($foodItem['calories'] ?? 0),
                        'protein' => (float) ($foodItem['protein'] ?? 0),
                        'carbs' => (float) ($foodItem['carbs'] ?? 0),
                        'fat' => (float) ($foodItem['fat'] ?? 0),
                        'fiber' => (float) ($foodItem['fiber'] ?? 0),
                    ]);

                    $eq = (float) ($foodItem['equivalents'] ?? 0);
                    if ($groupId && $eq > 0 && ($group = $groupsById->get($groupId))) {
                        $this->addGroupEquivalents($mealEquivalentsByGroup, $group, $eq);
                        $this->addGroupEquivalents($dailyEquivalentsByGroup, $group, $eq);
                    }
                }
            }

            $mealTotals = $this->sumMacroArrays($foodTotals, $exchangeTotals);
            $this->accumulate($dailyTotals, $mealTotals);

            $mealsBreakdown[] = [
                'index' => $idx,
                'name' => $mealData['name'] ?? ('Comida ' . ($idx + 1)),
                'totals' => $this->roundMacros($mealTotals),
                'foods_totals' => $this->roundMacros($foodTotals),
                'exchanges_totals' => $this->roundMacros($exchangeTotals),
                'equivalents_by_group' => array_values($mealEquivalentsByGroup),
                'total_equivalents' => round(array_sum(array_column($mealEquivalentsByGroup, 'equivalents')), 2),
            ];
        }

        $roundedTotals = $this->roundMacros($dailyTotals);

        return [
            'modality' => $modality,
            'targets' => $normalizedTargets,
            'totals' => array_merge($roundedTotals, [
                'total_equivalents' => round(array_sum(array_column($dailyEquivalentsByGroup, 'equivalents')), 2),
            ]),
            'differences' => $this->calculateDifferences($normalizedTargets, $roundedTotals),
            'compliance_pct' => $this->calculateCompliance($normalizedTargets, $roundedTotals),
            'equivalents_by_group' => array_values($dailyEquivalentsByGroup),
            'meals' => $mealsBreakdown,
        ];
    }

    protected function emptyMacros(): array
    {
        return ['calories' => 0.0, 'protein' => 0.0, 'carbs' => 0.0, 'fat' => 0.0, 'fiber' => 0.0];
    }

    protected function accumulate(array &$target, array $source): void
    {
        foreach (['calories', 'protein', 'carbs', 'fat', 'fiber'] as $key) {
            $target[$key] += (float) ($source[$key] ?? 0);
        }
    }

    protected function sumMacroArrays(array $a, array $b): array
    {
        $res = [];
        foreach (['calories', 'protein', 'carbs', 'fat', 'fiber'] as $key) {
            $res[$key] = ($a[$key] ?? 0.0) + ($b[$key] ?? 0.0);
        }
        return $res;
    }

    protected function roundMacros(array $macros): array
    {
        return array_map(fn ($v) => round((float) $v, 2), $macros);
    }

    protected function addGroupEquivalents(array &$map, FoodExchangeGroup $group, float $equivalents): void
    {
        if (!isset($map[$group->id])) {
            $map[$group->id] = [
                'food_exchange_group_id' => $group->id,
                'name' => $group->name,
                'short_name' => $group->short_name ?: $group->name,
                'slug' => $group->slug,
                'color' => $group->color,
                'equivalents' => 0.0,
            ];
        }
        $map[$group->id]['equivalents'] = round($map[$group->id]['equivalents'] + $equivalents, 2);
    }

    protected function calculateDifferences(array $targets, array $totals): array
    {
        $diff = [];
        foreach (['calories', 'protein', 'carbs', 'fat', 'fiber'] as $key) {
            $diff[$key] = round(($totals[$key] ?? 0) - ($targets[$key] ?? 0), 2);
        }
        return $diff;
    }

    protected function calculateCompliance(array $targets, array $totals): array
    {
        $pct = [];
        foreach (['calories', 'protein', 'carbs', 'fat', 'fiber'] as $key) {
            $target = (float) ($targets[$key] ?? 0);
            $pct[$key] = $target > 0 ? round(((float) ($totals[$key] ?? 0) / $target) * 100, 1) : 0.0;
        }
        return $pct;
    }
}
