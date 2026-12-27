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

    /**
     * Genera automáticamente una Opción 2 equivalente a partir de los alimentos de la Opción 1,
     * eligiendo alimentos equivalentes del mismo grupo/subgrupo y ajustando los gramos
     * para igualar el macronutriente principal y mantener las calorías/macros lo más cercanos posible.
     */
    public function generateEquivalentOption(array $option1Foods, array $excludeNames = []): array
    {
        $usedNames = [];
        foreach ($option1Foods as $f) {
            $n = $this->normalize((string) ($f['name'] ?? ''));
            if ($n !== '') {
                $usedNames[$n] = true;
            }
        }

        $preferredExclude = [];
        foreach ($excludeNames as $ex) {
            $n = $this->normalize((string) $ex);
            if ($n !== '') {
                $preferredExclude[$n] = true;
            }
        }

        $generated = [];
        $swappedCount = 0;

        foreach ($option1Foods as $item) {
            $mealFood = new MealFood([
                'food_id' => !empty($item['food_id']) ? (int) $item['food_id'] : null,
                'name' => trim((string) ($item['name'] ?? '')),
                'serving_size' => is_numeric($item['serving_size'] ?? null) ? (float) $item['serving_size'] : 100,
                'serving_unit' => trim((string) ($item['serving_unit'] ?? 'g')) ?: 'g',
                'calories' => (float) ($item['calories'] ?? 0),
                'protein' => (float) ($item['protein'] ?? 0),
                'carbs' => (float) ($item['carbs'] ?? 0),
                'fat' => (float) ($item['fat'] ?? 0),
            ]);

            $sourceFood = $this->resolveSourceFood($mealFood);
            $sourceGroup = $this->resolveExchangeGroup($mealFood, $sourceFood);
            $matchBy = $this->resolveMatchMacro('auto', $mealFood, $sourceGroup);
            $targetValue = $this->getTargetMacroValue($mealFood, $matchBy);

            if ($targetValue <= 0) {
                $matchBy = 'calories';
                $targetValue = max(1.0, (float) $mealFood->calories);
            }

            $query = Food::active()->with(['exchangeGroup:id,name,short_name,color,slug']);
            if ($sourceGroup) {
                $query->where('food_exchange_group_id', $sourceGroup->id);
            } else {
                $slugs = $this->compatibleGroupSlugsForMacro($matchBy);
                if (!empty($slugs)) {
                    $groupIds = FoodExchangeGroup::whereIn('slug', $slugs)->pluck('id');
                    if ($groupIds->isNotEmpty()) {
                        $query->whereIn('food_exchange_group_id', $groupIds);
                    }
                }
            }

            $candidates = $query->orderBy('name')->get();

            // Deduplicar candidatos prefiriendo porción de 100 g
            $unique = [];
            $sourceNameNorm = $this->normalize($sourceFood?->name ?? $mealFood->name);
            foreach ($candidates as $cand) {
                $candNorm = $this->normalize($cand->name);
                if ($candNorm === $sourceNameNorm || isset($usedNames[$candNorm])) {
                    continue;
                }
                if ($sourceFood && (int) $cand->id === (int) $sourceFood->id) {
                    continue;
                }
                $key = $candNorm . '|' . $this->normalize($cand->state ?? '');
                $isPer100 = str_contains(mb_strtolower((string) $cand->portion_type), '100');
                if (!isset($unique[$key]) || $isPer100) {
                    $unique[$key] = $cand;
                }
            }

            $sourceSubgroupId = $sourceFood?->food_exchange_subgroup_id;
            $sourceSubcatNorm = $this->normalize($sourceFood?->subcategory ?? '');

            $scored = [];
            foreach ($unique as $cand) {
                $calc = $this->calculateAdjustedSwap($cand, $matchBy, $targetValue);
                if ($calc === null) {
                    continue;
                }

                // Distancia combinada de macros respecto al alimento original (menor = más equivalente)
                $kcalDiff = abs($calc['calories'] - (float) $mealFood->calories);
                $protDiff = abs($calc['protein'] - (float) $mealFood->protein) * 4.0;
                $carbDiff = abs($calc['carbs'] - (float) $mealFood->carbs) * 4.0;
                $fatDiff = abs($calc['fat'] - (float) $mealFood->fat) * 9.0;
                $macroDistance = $kcalDiff + $protDiff + $carbDiff + $fatDiff;

                $sameSubgroup = ($sourceSubgroupId && (int) $cand->food_exchange_subgroup_id === (int) $sourceSubgroupId)
                    || ($sourceSubcatNorm !== '' && $this->normalize($cand->subcategory ?? '') === $sourceSubcatNorm);

                $dispName = $this->formatDisplayName($cand);
                $wasPreviouslyUsed = isset($preferredExclude[$this->normalize($dispName)]) || isset($preferredExclude[$this->normalize($cand->name)]);

                $scored[] = [
                    'cand' => $cand,
                    'display_name' => $dispName,
                    'calc' => $calc,
                    'same_subgroup' => $sameSubgroup,
                    'was_prev' => $wasPreviouslyUsed,
                    'score' => $macroDistance,
                ];
            }

            // Ordenar: 1) No repetido en intento previo (al regenerar), 2) Mismo subgrupo, 3) Menor diferencia total de macros
            usort($scored, function (array $a, array $b) {
                if ($a['was_prev'] !== $b['was_prev']) {
                    return $a['was_prev'] ? 1 : -1;
                }
                if ($a['same_subgroup'] !== $b['same_subgroup']) {
                    return $a['same_subgroup'] ? -1 : 1;
                }
                return $a['score'] <=> $b['score'];
            });

            $best = $scored[0] ?? null;

            if ($best) {
                $cand = $best['cand'];
                $calc = $best['calc'];
                $usedNames[$this->normalize($cand->name)] = true;
                $swappedCount++;

                $generated[] = [
                    'food_id' => $cand->id,
                    'fatsecret_food_id' => null,
                    'name' => $best['display_name'],
                    'serving_size' => (string) $calc['grams'],
                    'serving_unit' => 'g',
                    'calories' => $calc['calories'],
                    'protein' => $calc['protein'],
                    'carbs' => $calc['carbs'],
                    'fat' => $calc['fat'],
                    '_baseQty' => $calc['grams'],
                    '_baseCals' => $calc['calories'],
                    '_baseProt' => $calc['protein'],
                    '_baseCarbs' => $calc['carbs'],
                    '_baseFat' => $calc['fat'],
                    'matched_by' => self::MATCH_LABELS[$matchBy] ?? 'Calorías',
                    'replaced_from' => $mealFood->name,
                ];
            } else {
                // Si no hay equivalente en catálogo (ej. alimento manual sin coincidencia), conservar original
                $generated[] = [
                    'food_id' => $item['food_id'] ?? null,
                    'fatsecret_food_id' => $item['fatsecret_food_id'] ?? null,
                    'name' => $mealFood->name,
                    'serving_size' => (string) ($item['serving_size'] ?? '1'),
                    'serving_unit' => $mealFood->serving_unit,
                    'calories' => round((float) $mealFood->calories, 1),
                    'protein' => round((float) $mealFood->protein, 1),
                    'carbs' => round((float) $mealFood->carbs, 1),
                    'fat' => round((float) $mealFood->fat, 1),
                    '_baseQty' => (float) ($item['_baseQty'] ?? $mealFood->serving_size ?: 100),
                    '_baseCals' => (float) ($item['_baseCals'] ?? $mealFood->calories),
                    '_baseProt' => (float) ($item['_baseProt'] ?? $mealFood->protein),
                    '_baseCarbs' => (float) ($item['_baseCarbs'] ?? $mealFood->carbs),
                    '_baseFat' => (float) ($item['_baseFat'] ?? $mealFood->fat),
                    'matched_by' => null,
                    'replaced_from' => $mealFood->name,
                ];
            }
        }

        return [
            'foods_option_2' => $generated,
            'swapped_count' => $swappedCount,
            'total_count' => count($generated),
        ];
    }
}
