<?php

namespace App\Services\Nutrition;

use App\Models\Food;
use App\Models\FoodExchangeGroup;
use App\Models\MealFood;
use App\Models\NutritionPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class FoodSwapService
{
    public const MATCH_LABELS = [
        'carbs' => 'Carbohidratos',
        'protein' => 'Proteína',
        'fat' => 'Grasas',
        'calories' => 'Calorías',
    ];

    public function __construct(
        protected ExchangeCalculator $exchangeCalculator
    ) {}

    /**
     * Genera sugerencias de intercambio para un alimento dentro de una comida,
     * ajustando automáticamente los gramos de cada alternativa para igualar
     * el macronutriente principal (o el criterio elegido).
     */
    public function getSuggestions(
        NutritionPlan $plan,
        MealFood $mealFood,
        string $matchBy = 'auto',
        ?string $search = null,
        int $limit = 18
    ): array {
        $sourceFood = $this->resolveSourceFood($mealFood);
        $sourceGroup = $this->resolveExchangeGroup($mealFood, $sourceFood);
        $resolvedMatchBy = $this->resolveMatchMacro($matchBy, $mealFood, $sourceGroup);
        $targetValue = $this->getTargetMacroValue($mealFood, $resolvedMatchBy);

        if ($targetValue <= 0) {
            $resolvedMatchBy = 'calories';
            $targetValue = max(1.0, (float) $mealFood->calories);
        }

        // Opciones autorizadas por el coach para este plan / comida / grupo
        $authorizedMap = $this->getAuthorizedFoodMap($plan, $mealFood, $sourceGroup?->id);

        // Candidatos del catálogo (priorizando registros de 100 g para precisión por gramo)
        $query = Food::active()
            ->with(['exchangeGroup:id,name,short_name,color,slug', 'exchangeSubgroup:id,name']);

        if ($sourceGroup) {
            $query->where('food_exchange_group_id', $sourceGroup->id);
        } else {
            // Sin grupo asignado: filtrar por grupo compatible con el macro dominante
            $compatibleSlugs = $this->compatibleGroupSlugsForMacro($resolvedMatchBy);
            if (!empty($compatibleSlugs)) {
                $groupIds = FoodExchangeGroup::whereIn('slug', $compatibleSlugs)->pluck('id');
                if ($groupIds->isNotEmpty()) {
                    $query->whereIn('food_exchange_group_id', $groupIds);
                }
            }
        }

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('subcategory', 'like', "%{$term}%")
                  ->orWhere('state', 'like', "%{$term}%");
            });
        }

        $candidates = $query->orderBy('name')->get();

        // Deduplicar por (name + state) prefiriendo porción de 100 g para cálculo exacto en gramos
        $uniqueCandidates = [];
        $sourceNameNorm = $this->normalize($sourceFood?->name ?? $mealFood->name);
        $sourceStateNorm = $this->normalize($sourceFood?->state ?? '');

        foreach ($candidates as $cand) {
            $candNameNorm = $this->normalize($cand->name);
            $candStateNorm = $this->normalize($cand->state ?? '');

            // Evitar sugerir exactamente el mismo alimento y estado
            if ($candNameNorm === $sourceNameNorm && ($sourceStateNorm === '' || $candStateNorm === $sourceStateNorm)) {
                continue;
            }
            if ($sourceFood && (int) $cand->id === (int) $sourceFood->id) {
                continue;
            }

            $dedupKey = $candNameNorm . '|' . $candStateNorm;
            $isPer100 = str_contains(mb_strtolower((string) $cand->portion_type), '100');

            if (!isset($uniqueCandidates[$dedupKey]) || $isPer100) {
                $uniqueCandidates[$dedupKey] = $cand;
            }
        }

        $sourceSubgroupId = $sourceFood?->food_exchange_subgroup_id;
        $sourceSubcategoryNorm = $this->normalize($sourceFood?->subcategory ?? '');
        $sourceCalories = (float) $mealFood->calories;

        $suggestions = [];
        foreach ($uniqueCandidates as $cand) {
            $calc = $this->calculateAdjustedSwap($cand, $resolvedMatchBy, $targetValue);
            if ($calc === null) {
                continue;
            }

            $isAuthorized = isset($authorizedMap[$cand->id]);
            $sameSubgroup = ($sourceSubgroupId && (int) $cand->food_exchange_subgroup_id === (int) $sourceSubgroupId)
                || ($sourceSubcategoryNorm !== '' && $this->normalize($cand->subcategory ?? '') === $sourceSubcategoryNorm);
            $deltaCalories = round($calc['calories'] - $sourceCalories, 1);

            $suggestions[] = [
                'food_id' => $cand->id,
                'name' => $cand->name,
                'state' => $cand->state,
                'display_name' => $this->formatDisplayName($cand),
                'subcategory' => $cand->subcategory,
                'group_name' => $cand->exchangeGroup?->short_name ?: $cand->exchangeGroup?->name,
                'group_color' => $cand->exchangeGroup?->color ?: '#4f46e5',
                'is_authorized' => $isAuthorized,
                'same_subgroup' => $sameSubgroup,
                'adjusted_grams' => $calc['grams'],
                'unit' => 'g',
                'equivalents' => $calc['equivalents'],
                'calories' => $calc['calories'],
                'protein' => $calc['protein'],
                'carbs' => $calc['carbs'],
                'fat' => $calc['fat'],
                'fiber' => $calc['fiber'],
                'per_100g' => $calc['per_100g'],
                'delta_calories' => $deltaCalories,
                'abs_delta_calories' => abs($deltaCalories),
                'match_macro_value' => $calc[$resolvedMatchBy] ?? $calc['calories'],
            ];
        }

        // Ordenar: 1) Autorizados por coach, 2) Mismo subgrupo/subcategoría, 3) Menor diferencia calórica
        usort($suggestions, function (array $a, array $b) {
            if ($a['is_authorized'] !== $b['is_authorized']) {
                return $a['is_authorized'] ? -1 : 1;
            }
            if ($a['same_subgroup'] !== $b['same_subgroup']) {
                return $a['same_subgroup'] ? -1 : 1;
            }
            return $a['abs_delta_calories'] <=> $b['abs_delta_calories'];
        });

        $suggestions = array_slice($suggestions, 0, max(1, min($limit, 50)));

        return [
            'meal_food' => [
                'id' => $mealFood->id,
                'meal_id' => $mealFood->nutrition_plan_meal_id,
                'option' => $mealFood->option ?? 1,
                'food_id' => $sourceFood?->id,
                'name' => $mealFood->name,
                'serving_size' => (float) $mealFood->serving_size,
                'serving_unit' => $mealFood->serving_unit,
                'calories' => round((float) $mealFood->calories, 1),
                'protein' => round((float) $mealFood->protein, 1),
                'carbs' => round((float) $mealFood->carbs, 1),
                'fat' => round((float) $mealFood->fat, 1),
                'fiber' => round((float) ($mealFood->fiber ?? 0), 1),
                'group_id' => $sourceGroup?->id,
                'group_name' => $sourceGroup?->short_name ?: ($sourceGroup?->name ?? 'General'),
                'group_color' => $sourceGroup?->color ?: '#4f46e5',
            ],
            'match_by' => $resolvedMatchBy,
            'match_label' => self::MATCH_LABELS[$resolvedMatchBy] ?? 'Calorías',
            'target_value' => round($targetValue, 1),
            'target_unit' => $resolvedMatchBy === 'calories' ? 'kcal' : 'g',
            'suggestions' => $suggestions,
        ];
    }

    /**
     * Aplica el intercambio sobre un MealFood existente en el plan nutricional,
     * recalculando sus macros con los gramos ajustados y actualizando los totales del plan.
     */
    public function applySwap(
        NutritionPlan $plan,
        MealFood $mealFood,
        Food $replacementFood,
        string $matchBy = 'auto',
        ?float $customGrams = null
    ): array {
        if (!$replacementFood->is_active) {
            throw new InvalidArgumentException('El alimento de reemplazo está inactivo.');
        }

        // Verificar que el MealFood pertenezca al plan
        $meal = $mealFood->meal;
        if (!$meal || (int) $meal->nutrition_plan_id !== (int) $plan->id) {
            throw new InvalidArgumentException('El alimento no pertenece a este plan nutricional.');
        }

        $sourceFood = $this->resolveSourceFood($mealFood);
        $sourceGroup = $this->resolveExchangeGroup($mealFood, $sourceFood);
        $resolvedMatchBy = $this->resolveMatchMacro($matchBy, $mealFood, $sourceGroup);
        $targetValue = $this->getTargetMacroValue($mealFood, $resolvedMatchBy);

        if ($targetValue <= 0) {
            $resolvedMatchBy = 'calories';
            $targetValue = max(1.0, (float) $mealFood->calories);
        }

        if ($customGrams !== null && $customGrams > 0) {
            $calc = $this->calculateMacrosForGrams($replacementFood, $customGrams);
        } else {
            $calc = $this->calculateAdjustedSwap($replacementFood, $resolvedMatchBy, $targetValue);
            if ($calc === null) {
                throw new InvalidArgumentException('No se pudo calcular la equivalencia para este alimento porque su valor del macronutriente objetivo es 0.');
            }
        }

        $previousName = $mealFood->name;

        DB::transaction(function () use ($plan, $mealFood, $replacementFood, $calc) {
            $mealFood->update([
                'food_id' => $replacementFood->id,
                'food_exchange_group_id' => $replacementFood->food_exchange_group_id,
                'name' => $this->formatDisplayName($replacementFood),
                'serving_size' => $calc['grams'],
                'serving_unit' => 'g',
                'equivalents' => $calc['equivalents'],
                'calories' => $calc['calories'],
                'protein' => $calc['protein'],
                'carbs' => $calc['carbs'],
                'fat' => $calc['fat'],
                'fiber' => $calc['fiber'],
            ]);

            $this->recalculatePlanTotals($plan);
        });

        $mealFood->refresh();
        $plan->refresh();

        return [
            'previous_name' => $previousName,
            'meal_food' => $mealFood,
            'match_by' => $resolvedMatchBy,
            'match_label' => self::MATCH_LABELS[$resolvedMatchBy] ?? 'Calorías',
            'plan_totals' => [
                'calories' => (float) $plan->total_calories,
                'protein' => (float) $plan->total_protein,
                'carbs' => (float) $plan->total_carbs,
                'fat' => (float) $plan->total_fat,
            ],
        ];
    }

    /**
     * Calcula los gramos exactos de un alimento candidato para igualar targetValue del macro indicado.
     */
    public function calculateAdjustedSwap(Food $candidate, string $matchBy, float $targetValue): ?array
    {
        $refGrams = (float) ($candidate->edible_weight ?: ($candidate->gram_weight ?: ($candidate->base_quantity ?: 100)));
        if ($refGrams <= 0) {
            $refGrams = 100.0;
        }

        $macroInRef = match ($matchBy) {
            'carbs' => (float) $candidate->carbs,
            'protein' => (float) $candidate->protein,
            'fat' => (float) $candidate->fat,
            default => (float) $candidate->calories,
        };

        if ($macroInRef <= 0.05) {
            return null;
        }

        $macroPerGram = $macroInRef / $refGrams;
        $adjustedGrams = round($targetValue / $macroPerGram, 1);

        // Descartar porciones irreales (ej. > 1500g o < 2g por un macro traza)
        if ($adjustedGrams < 2 || $adjustedGrams > 1500) {
            return null;
        }

        return $this->calculateMacrosForGrams($candidate, $adjustedGrams);
    }

    /**
     * Calcula los macros proporcionales de un alimento para una cantidad específica en gramos.
     */
    public function calculateMacrosForGrams(Food $food, float $grams): array
    {
        $refGrams = (float) ($food->edible_weight ?: ($food->gram_weight ?: ($food->base_quantity ?: 100)));
        if ($refGrams <= 0) {
            $refGrams = 100.0;
        }

        $factor = $grams / $refGrams;
        $factor100 = 100.0 / $refGrams;

        $equivalents = null;
        try {
            $equivalents = $this->exchangeCalculator->foodToEquivalents($food, $grams);
        } catch (InvalidArgumentException) {
            $equivalents = null;
        }

        return [
            'grams' => round($grams, 1),
            'equivalents' => $equivalents,
            'calories' => round((float) $food->calories * $factor, 1),
            'protein' => round((float) $food->protein * $factor, 1),
            'carbs' => round((float) $food->carbs * $factor, 1),
            'fat' => round((float) $food->fat * $factor, 1),
            'fiber' => round((float) $food->fiber * $factor, 1),
            'per_100g' => [
                'calories' => round((float) $food->calories * $factor100, 1),
                'protein' => round((float) $food->protein * $factor100, 1),
                'carbs' => round((float) $food->carbs * $factor100, 1),
                'fat' => round((float) $food->fat * $factor100, 1),
            ],
        ];
    }

    /**
     * Recalcula los totales diarios del plan (opción 1) tras intercambiar un alimento.
     */
    public function recalculatePlanTotals(NutritionPlan $plan): void
    {
        $plan->load('meals.foods');
        $kcal = 0.0;
        $prot = 0.0;
        $carbs = 0.0;
        $fat = 0.0;

        foreach ($plan->meals as $meal) {
            $opt1Foods = $meal->foods->filter(fn ($f) => ((int) ($f->option ?? 1)) === 1);
            foreach ($opt1Foods as $f) {
                $kcal += (float) $f->calories;
                $prot += (float) $f->protein;
                $carbs += (float) $f->carbs;
                $fat += (float) $f->fat;
            }
        }

        $plan->update([
            'total_calories' => round($kcal, 2),
            'total_protein' => round($prot, 2),
            'total_carbs' => round($carbs, 2),
            'total_fat' => round($fat, 2),
        ]);
    }

    protected function resolveSourceFood(MealFood $mealFood): ?Food
    {
        if ($mealFood->food_id) {
            $food = $mealFood->relationLoaded('food') ? $mealFood->food : $mealFood->food()->with(['exchangeGroup', 'exchangeSubgroup'])->first();
            if ($food) {
                return $food;
            }
        }

        // Fallback para planes creados antes de guardar food_id: buscar por nombre
        $rawName = trim((string) $mealFood->name);
        if ($rawName === '') {
            return null;
        }

        // Separar posible estado entre paréntesis: "Arroz blanco (Cocido)"
        $baseName = trim(preg_replace('/\s*\([^)]*\)\s*$/', '', $rawName));

        $exact = Food::active()
            ->with(['exchangeGroup', 'exchangeSubgroup'])
            ->where(function ($q) use ($rawName, $baseName) {
                $q->where('name', $rawName)->orWhere('name', $baseName);
            })
            ->orderByRaw("CASE WHEN portion_type LIKE '%100%' THEN 0 ELSE 1 END")
            ->first();

        if ($exact) {
            return $exact;
        }

        return Food::active()
            ->with(['exchangeGroup', 'exchangeSubgroup'])
            ->where('name', 'like', "%{$baseName}%")
            ->orderByRaw("CASE WHEN portion_type LIKE '%100%' THEN 0 ELSE 1 END")
            ->first();
    }

    protected function resolveExchangeGroup(MealFood $mealFood, ?Food $sourceFood): ?FoodExchangeGroup
    {
        if ($mealFood->food_exchange_group_id) {
            $group = FoodExchangeGroup::find($mealFood->food_exchange_group_id);
            if ($group) {
                return $group;
            }
        }

        if ($sourceFood?->food_exchange_group_id) {
            return $sourceFood->relationLoaded('exchangeGroup')
                ? $sourceFood->exchangeGroup
                : FoodExchangeGroup::find($sourceFood->food_exchange_group_id);
        }

        return null;
    }

    protected function resolveMatchMacro(string $matchBy, MealFood $mealFood, ?FoodExchangeGroup $group): string
    {
        if (in_array($matchBy, ['carbs', 'protein', 'fat', 'calories'], true)) {
            return $matchBy;
        }

        if ($group) {
            $slug = mb_strtolower((string) $group->slug);
            $name = mb_strtolower((string) $group->name);

            if (str_contains($slug, 'cereal') || str_contains($slug, 'fruta') || str_contains($slug, 'legum') || str_contains($slug, 'azucar')
                || str_contains($name, 'cereal') || str_contains($name, 'fruta') || str_contains($name, 'legum') || str_contains($name, 'azúcar')) {
                return 'carbs';
            }
            if (str_contains($slug, 'proteina') || str_contains($slug, 'aoa') || str_contains($name, 'proteín') || str_contains($name, 'origen animal')) {
                return 'protein';
            }
            if (str_contains($slug, 'grasa') || str_contains($slug, 'aceite') || str_contains($name, 'grasa')) {
                return 'fat';
            }
            if (str_contains($slug, 'verdura') || str_contains($name, 'verdura')) {
                return 'calories';
            }
            if (str_contains($slug, 'lacteo') || str_contains($slug, 'leche') || str_contains($name, 'lácte')) {
                return (float) $mealFood->protein >= (float) $mealFood->carbs ? 'protein' : 'carbs';
            }
        }

        // Detectar por macronutriente dominante en calorías
        $pKcal = (float) $mealFood->protein * 4;
        $cKcal = (float) $mealFood->carbs * 4;
        $fKcal = (float) $mealFood->fat * 9;

        if ($cKcal >= $pKcal && $cKcal >= $fKcal && (float) $mealFood->carbs > 0) {
            return 'carbs';
        }
        if ($pKcal >= $cKcal && $pKcal >= $fKcal && (float) $mealFood->protein > 0) {
            return 'protein';
        }
        if ($fKcal > 0 && (float) $mealFood->fat > 0) {
            return 'fat';
        }

        return 'calories';
    }

    protected function getTargetMacroValue(MealFood $mealFood, string $macro): float
    {
        return match ($macro) {
            'carbs' => (float) $mealFood->carbs,
            'protein' => (float) $mealFood->protein,
            'fat' => (float) $mealFood->fat,
            default => (float) $mealFood->calories,
        };
    }

    protected function compatibleGroupSlugsForMacro(string $macro): array
    {
        return match ($macro) {
            'carbs' => ['cereales', 'frutas', 'leguminosas'],
            'protein' => ['proteinas-origen-animal', 'proteina-en-polvo', 'lacteos'],
            'fat' => ['grasas'],
            default => [],
        };
    }

    protected function getAuthorizedFoodMap(NutritionPlan $plan, MealFood $mealFood, ?int $groupId): array
    {
        $groups = $plan->substitutionGroups()
            ->where('is_active', true)
            ->where(function ($q) use ($mealFood) {
                $q->whereNull('nutrition_plan_meal_id')
                  ->orWhere('nutrition_plan_meal_id', $mealFood->nutrition_plan_meal_id);
            })
            ->when($groupId, function ($q) use ($groupId) {
                $q->where(function ($sub) use ($groupId) {
                    $sub->whereNull('food_exchange_group_id')
                        ->orWhere('food_exchange_group_id', $groupId);
                });
            })
            ->with('activeOptions')
            ->get();

        $map = [];
        foreach ($groups as $g) {
            foreach ($g->activeOptions as $opt) {
                if (!$opt->is_combination && $opt->food_id) {
                    $map[$opt->food_id] = true;
                }
            }
        }

        return $map;
    }

    protected function formatDisplayName(Food $food): string
    {
        $state = trim((string) $food->state);
        if ($state !== '' && !in_array(mb_strtolower($state), ['listo para consumo', 'fresco / crudo'], true)) {
            return "{$food->name} ({$state})";
        }
        return $food->name;
    }

    protected function normalize(string $value): string
    {
        return Str::lower(Str::ascii(trim($value)));
    }
}
