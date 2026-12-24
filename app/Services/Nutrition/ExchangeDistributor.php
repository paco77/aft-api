<?php

namespace App\Services\Nutrition;

use App\Models\NutritionMealExchange;
use App\Models\NutritionPlan;
use App\Models\NutritionPlanExchange;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExchangeDistributor
{
    /**
     * Genera una propuesta editable de distribución automática de equivalentes diarios
     * entre los tiempos de comida configurados, respetando pasos fraccionados (0.25 o 0.5)
     * y restricciones por comida, garantizando cuadre exacto con el total diario.
     *
     * @param array<int, float> $dailyEquivalentsByGroup [food_exchange_group_id => daily_equivalents]
     * @param array<int, array<string, mixed>> $mealsConfig [['name' => 'Desayuno', 'weight_pct' => 25, 'excluded_group_ids' => []], ...]
     * @param array<string, mixed> $options ['step' => 0.5, 'objective' => 'mantenimiento']
     */
    public function distributeAutomatically(
        array $dailyEquivalentsByGroup,
        array $mealsConfig,
        array $options = []
    ): array {
        if (empty($mealsConfig)) {
            throw new InvalidArgumentException('Debe indicar al menos un tiempo de comida para distribuir equivalentes.');
        }

        $step = (float) ($options['step'] ?? 0.5);
        if (!in_array($step, [0.25, 0.5, 1.0], true)) {
            $step = 0.5;
        }

        $mealCount = count($mealsConfig);
        $defaultWeights = $this->defaultMealWeights($mealCount);

        $normalizedMeals = [];
        $weightSum = 0.0;
        foreach (array_values($mealsConfig) as $idx => $meal) {
            $w = isset($meal['weight_pct']) && (float) $meal['weight_pct'] > 0
                ? (float) $meal['weight_pct']
                : $defaultWeights[$idx];
            $weightSum += $w;
            $normalizedMeals[$idx] = [
                'index' => $idx,
                'meal_id' => $meal['meal_id'] ?? null,
                'name' => $meal['name'] ?? ('Comida ' . ($idx + 1)),
                'weight_pct' => $w,
                'excluded_group_ids' => array_map('intval', $meal['excluded_group_ids'] ?? []),
                'exchanges' => [],
            ];
        }

        // Normalizar pesos para que sumen 100%
        foreach ($normalizedMeals as $idx => $m) {
            $normalizedMeals[$idx]['weight_ratio'] = $weightSum > 0 ? ($m['weight_pct'] / $weightSum) : (1 / $mealCount);
        }

        foreach ($dailyEquivalentsByGroup as $groupId => $dailyEqRaw) {
            $groupId = (int) $groupId;
            $dailyEq = round((float) $dailyEqRaw, 2);
            if ($dailyEq <= 0) {
                continue;
            }

            // Determinar comidas elegibles (no excluidas por restricción/preferencia)
            $eligibleIndexes = [];
            foreach ($normalizedMeals as $idx => $meal) {
                if (!in_array($groupId, $meal['excluded_group_ids'], true)) {
                    $eligibleIndexes[] = $idx;
                }
            }
            if (empty($eligibleIndexes)) {
                $eligibleIndexes = array_keys($normalizedMeals);
            }

            $eligibleWeightSum = 0.0;
            foreach ($eligibleIndexes as $idx) {
                $eligibleWeightSum += $normalizedMeals[$idx]['weight_ratio'];
            }

            // Asignación inicial cuantizada al paso más cercano (hacia abajo)
            $allocated = [];
            $allocatedSum = 0.0;
            $remainders = [];

            foreach ($eligibleIndexes as $idx) {
                $share = $eligibleWeightSum > 0
                    ? ($normalizedMeals[$idx]['weight_ratio'] / $eligibleWeightSum)
                    : (1 / count($eligibleIndexes));
                $exact = $dailyEq * $share;
                $floored = floor($exact / $step) * $step;
                $floored = round($floored, 2);

                $allocated[$idx] = $floored;
                $allocatedSum = round($allocatedSum + $floored, 2);
                $remainders[$idx] = $exact - $floored;
            }

            // Repartir el remanente en incrementos de $step priorizando mayor residuo / peso
            $leftover = round($dailyEq - $allocatedSum, 2);
            arsort($remainders);
            $orderedIndexes = array_keys($remainders);

            $guard = 0;
            while ($leftover >= ($step - 0.001) && $guard < 500) {
                foreach ($orderedIndexes as $idx) {
                    if ($leftover < ($step - 0.001)) {
                        break;
                    }
                    $allocated[$idx] = round($allocated[$idx] + $step, 2);
                    $leftover = round($leftover - $step, 2);
                }
                $guard++;
            }

            // Si queda un residuo menor al paso (ej. dailyEq = 1.25 con step = 0.5), aplicarlo a la comida principal
            if (abs($leftover) >= 0.01) {
                $primaryIdx = $orderedIndexes[0];
                $allocated[$primaryIdx] = round($allocated[$primaryIdx] + $leftover, 2);
            }

            foreach ($allocated as $idx => $eqValue) {
                $normalizedMeals[$idx]['exchanges'][$groupId] = $eqValue;
            }
        }

        $mealDistributions = [];
        foreach ($normalizedMeals as $idx => $meal) {
            unset($meal['weight_ratio']);
            $normalizedMeals[$idx] = $meal;
            $mealDistributions[$idx] = $meal['exchanges'];
        }

        return [
            'meals' => $normalizedMeals,
            'validation' => $this->validateDistribution($dailyEquivalentsByGroup, $mealDistributions),
        ];
    }

    /**
     * Valida que los equivalentes distribuidos entre comidas coincidan exactamente
     * con los equivalentes diarios asignados por cada grupo SMAE.
     *
     * @param array<int, float> $dailyEquivalentsByGroup [group_id => daily_eq]
     * @param array<int, array<int, float>> $mealDistributions [meal_key => [group_id => eq]]
     */
    public function validateDistribution(array $dailyEquivalentsByGroup, array $mealDistributions): array
    {
        $distributedTotals = [];
        foreach ($mealDistributions as $mealGroups) {
            foreach ($mealGroups as $groupId => $eq) {
                $groupId = (int) $groupId;
                $distributedTotals[$groupId] = round(($distributedTotals[$groupId] ?? 0.0) + (float) $eq, 2);
            }
        }

        $allGroupIds = array_unique(array_merge(
            array_map('intval', array_keys($dailyEquivalentsByGroup)),
            array_keys($distributedTotals)
        ));

        $differences = [];
        $errors = [];

        foreach ($allGroupIds as $groupId) {
            $expected = round((float) ($dailyEquivalentsByGroup[$groupId] ?? 0.0), 2);
            $actual = round((float) ($distributedTotals[$groupId] ?? 0.0), 2);
            $diff = round($actual - $expected, 2);

            $differences[$groupId] = [
                'expected' => $expected,
                'distributed' => $actual,
                'difference' => $diff,
                'matches' => abs($diff) < 0.01,
            ];

            if (abs($diff) >= 0.01) {
                $errors[] = "Grupo #{$groupId}: esperados {$expected} eq., distribuidos {$actual} eq. (diferencia: {$diff}).";
            }
        }

        return [
            'is_valid' => empty($errors),
            'differences' => $differences,
            'errors' => $errors,
        ];
    }

    /**
     * Guarda en base de datos los equivalentes diarios del plan y su distribución por comida
     * dentro de una transacción, validando previamente el cuadre exacto.
     *
     * @param array<int, float> $dailyEquivalentsByGroup [group_id => daily_eq]
     * @param array<int, array<int, float>> $mealDistributionsByMealId [nutrition_plan_meal_id => [group_id => eq]]
     */
    public function saveDistribution(
        NutritionPlan $plan,
        array $dailyEquivalentsByGroup,
        array $mealDistributionsByMealId,
        int $option = 1
    ): void {
        $validation = $this->validateDistribution($dailyEquivalentsByGroup, $mealDistributionsByMealId);
        if (!$validation['is_valid']) {
            throw new InvalidArgumentException(
                'La distribución por tiempos de comida no coincide con los equivalentes diarios: ' . implode(' ', $validation['errors'])
            );
        }

        $validMealIds = $plan->meals()->pluck('id')->all();

        DB::transaction(function () use ($plan, $dailyEquivalentsByGroup, $mealDistributionsByMealId, $validMealIds, $option) {
            NutritionPlanExchange::where('nutrition_plan_id', $plan->id)->delete();

            foreach ($dailyEquivalentsByGroup as $groupId => $dailyEq) {
                $dailyEq = round((float) $dailyEq, 2);
                if ($dailyEq <= 0) {
                    continue;
                }
                NutritionPlanExchange::create([
                    'nutrition_plan_id' => $plan->id,
                    'food_exchange_group_id' => (int) $groupId,
                    'daily_equivalents' => $dailyEq,
                ]);
            }

            foreach ($mealDistributionsByMealId as $mealId => $groups) {
                $mealId = (int) $mealId;
                if (!in_array($mealId, $validMealIds, true)) {
                    throw new InvalidArgumentException("El tiempo de comida #{$mealId} no pertenece al plan #{$plan->id}.");
                }

                NutritionMealExchange::where('nutrition_plan_meal_id', $mealId)
                    ->where('option', $option)
                    ->delete();

                foreach ($groups as $groupId => $eq) {
                    $eq = round((float) $eq, 2);
                    if ($eq <= 0) {
                        continue;
                    }
                    NutritionMealExchange::create([
                        'nutrition_plan_meal_id' => $mealId,
                        'food_exchange_group_id' => (int) $groupId,
                        'option' => $option,
                        'equivalents' => $eq,
                        'is_interchangeable' => true,
                    ]);
                }
            }
        });
    }

    /**
     * Pesos porcentuales por defecto según número de comidas.
     */
    protected function defaultMealWeights(int $mealCount): array
    {
        return match ($mealCount) {
            1 => [100.0],
            2 => [45.0, 55.0],
            3 => [30.0, 40.0, 30.0],
            4 => [25.0, 15.0, 35.0, 25.0],
            5 => [25.0, 10.0, 35.0, 10.0, 20.0],
            6 => [20.0, 10.0, 30.0, 10.0, 20.0, 10.0],
            default => array_fill(0, $mealCount, round(100 / $mealCount, 2)),
        };
    }
}
