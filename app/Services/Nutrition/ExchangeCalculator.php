<?php

namespace App\Services\Nutrition;

use App\Models\Food;
use App\Models\FoodExchangeDefinition;
use App\Models\FoodExchangeGroup;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExchangeCalculator
{
    /**
     * Convierte gramos a equivalentes con soporte para valores decimales (0.25, 0.5, 0.75, 1.5, etc.).
     */
    public function gramsToEquivalents(float $grams, float $gramsPerEquivalent, int $precision = 2): float
    {
        if ($grams < 0) {
            throw new InvalidArgumentException('Los gramos no pueden ser negativos.');
        }
        if ($gramsPerEquivalent <= 0) {
            throw new InvalidArgumentException('Los gramos por equivalente deben ser mayores a cero.');
        }

        return round($grams / $gramsPerEquivalent, $precision);
    }

    /**
     * Convierte equivalentes (incluyendo fracciones decimales) a gramos.
     */
    public function equivalentsToGrams(float $equivalents, float $gramsPerEquivalent, int $precision = 2): float
    {
        if ($equivalents < 0) {
            throw new InvalidArgumentException('Los equivalentes no pueden ser negativos.');
        }
        if ($gramsPerEquivalent <= 0) {
            throw new InvalidArgumentException('Los gramos por equivalente deben ser mayores a cero.');
        }

        return round($equivalents * $gramsPerEquivalent, $precision);
    }

    /**
     * Obtiene los gramos por 1 equivalente vigentes para un alimento.
     */
    public function resolveGramsPerEquivalent(Food $food): float
    {
        $currentDef = $food->relationLoaded('currentExchangeDefinition')
            ? $food->currentExchangeDefinition
            : $food->currentExchangeDefinition()->first();

        $grams = $currentDef?->grams_per_equivalent ?? $food->grams_per_equivalent;

        if (!$grams || (float) $grams <= 0) {
            throw new InvalidArgumentException("El alimento '{$food->name}' no tiene configurados gramos por equivalente.");
        }

        return (float) $grams;
    }

    /**
     * Convierte una cantidad en gramos de un alimento específico a equivalentes.
     */
    public function foodToEquivalents(Food $food, float $grams, int $precision = 2): float
    {
        return $this->gramsToEquivalents($grams, $this->resolveGramsPerEquivalent($food), $precision);
    }

    /**
     * Convierte equivalentes a gramos para un alimento específico.
     */
    public function equivalentsToFoodGrams(Food $food, float $equivalents, int $precision = 2): float
    {
        return $this->equivalentsToGrams($equivalents, $this->resolveGramsPerEquivalent($food), $precision);
    }

    /**
     * Calcula el aporte nutricional de N equivalentes de un grupo SMAE.
     */
    public function calculateGroupNutrients(FoodExchangeGroup $group, float $equivalents): array
    {
        if ($equivalents < 0) {
            throw new InvalidArgumentException('Los equivalentes no pueden ser negativos.');
        }

        return [
            'equivalents' => round($equivalents, 2),
            'calories' => round((float) $group->calories_per_eq * $equivalents, 2),
            'protein' => round((float) $group->protein_per_eq * $equivalents, 2),
            'carbs' => round((float) $group->carbs_per_eq * $equivalents, 2),
            'fat' => round((float) $group->fat_per_eq * $equivalents, 2),
            'fiber' => round((float) $group->fiber_per_eq * $equivalents, 2),
        ];
    }

    /**
     * Calcula nutrientes proporcionales de un alimento a partir de una cantidad en gramos.
     */
    public function calculateFoodNutrientsByGrams(Food $food, float $grams): array
    {
        if ($grams < 0) {
            throw new InvalidArgumentException('Los gramos no pueden ser negativos.');
        }

        $referenceGrams = (float) ($food->edible_weight ?: ($food->gram_weight ?: ($food->base_quantity ?: 100)));
        if ($referenceGrams <= 0) {
            $referenceGrams = 100.0;
        }

        $factor = $grams / $referenceGrams;

        $equivalents = null;
        try {
            $equivalents = $this->foodToEquivalents($food, $grams);
        } catch (InvalidArgumentException) {
            $equivalents = null;
        }

        return [
            'grams' => round($grams, 2),
            'equivalents' => $equivalents,
            'calories' => round((float) $food->calories * $factor, 2),
            'protein' => round((float) $food->protein * $factor, 2),
            'carbs' => round((float) $food->carbs * $factor, 2),
            'fat' => round((float) $food->fat * $factor, 2),
            'fiber' => round((float) $food->fiber * $factor, 2),
            'sodium' => round((float) $food->sodium * $factor, 2),
        ];
    }

    /**
     * Calcula gramos y nutrientes proporcionales de un alimento a partir de equivalentes.
     */
    public function calculateFoodNutrientsByEquivalents(Food $food, float $equivalents): array
    {
        $grams = $this->equivalentsToFoodGrams($food, $equivalents);
        $result = $this->calculateFoodNutrientsByGrams($food, $grams);
        $result['equivalents'] = round($equivalents, 2);

        return $result;
    }

    /**
     * Actualiza la definición de equivalente de un alimento creando una nueva versión,
     * sin alterar retroactivamente los snapshots de planes ya publicados.
     */
    public function updateFoodExchangeDefinition(
        Food $food,
        float $newGramsPerEquivalent,
        ?string $householdMeasure = null,
        ?int $userId = null,
        ?int $exchangeGroupId = null
    ): FoodExchangeDefinition {
        if ($newGramsPerEquivalent <= 0) {
            throw new InvalidArgumentException('Los gramos por equivalente deben ser mayores a cero.');
        }

        $groupId = $exchangeGroupId ?? $food->food_exchange_group_id;
        if (!$groupId) {
            throw new InvalidArgumentException('El alimento debe pertenecer a un grupo SMAE.');
        }

        return DB::transaction(function () use ($food, $newGramsPerEquivalent, $householdMeasure, $userId, $groupId) {
            $latestVersion = (int) FoodExchangeDefinition::where('food_id', $food->id)->max('version');

            FoodExchangeDefinition::where('food_id', $food->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            $definition = FoodExchangeDefinition::create([
                'food_id' => $food->id,
                'food_exchange_group_id' => $groupId,
                'grams_per_equivalent' => round($newGramsPerEquivalent, 2),
                'household_measure' => $householdMeasure ?? ($food->portion_detail ?: $food->portion_type),
                'version' => $latestVersion + 1,
                'is_current' => true,
                'effective_from' => now(),
                'created_by' => $userId,
            ]);

            $refWeight = (float) ($food->edible_weight ?: ($food->gram_weight ?: 0));
            $food->update([
                'food_exchange_group_id' => $groupId,
                'grams_per_equivalent' => round($newGramsPerEquivalent, 2),
                'equivalents_per_portion' => $refWeight > 0 ? round($refWeight / $newGramsPerEquivalent, 2) : null,
            ]);

            return $definition;
        });
    }
}
