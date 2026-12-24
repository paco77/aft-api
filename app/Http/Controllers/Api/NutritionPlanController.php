<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\MealFood;
use App\Models\NutritionPlan;
use App\Services\Nutrition\FoodSwapService;

class NutritionPlanController extends Controller
{
    /**
     * Normalize accents for accent-insensitive search.
     */
    protected function normalizeSearchText(string $value): string
    {
        return Str::lower(Str::ascii($value));
    }

    /**
     * Return unique categories + grouped foods catalog from `foods` table (with JSON fallback).
     */
    protected function getFoodCatalogData(): array
    {
        try {
            if (Schema::hasTable('food_categories') && Schema::hasTable('foods') && Schema::hasColumn('foods', 'food_category_id')) {
                if (FoodCategory::count() === 0 || Food::count() < 600) {
                    (new \Database\Seeders\FoodSeeder())->run();
                }

                $foodCategories = FoodCategory::orderBy('name')->get(['id', 'name', 'slug']);
                $rawFoods = Food::with('category:id,name')
                    ->orderBy('name')
                    ->orderBy('id')
                    ->get();

                $grouped = [];
                foreach ($rawFoods as $f) {
                    $key = $f->food_category_id . '|' . mb_strtolower($f->name) . '|' . mb_strtolower((string) $f->state);
                    if (!isset($grouped[$key])) {
                        $grouped[$key] = [
                            'key' => $key,
                            'food_category_id' => $f->food_category_id,
                            'category_name' => $f->category?->name ?? '',
                            'subcategory' => $f->subcategory ?? '',
                            'name' => $f->name,
                            'state' => $f->state ?? '',
                            'display_name' => $f->state && !in_array(mb_strtolower($f->state), ['listo para consumo', 'fresco / crudo'])
                                ? "{$f->name} ({$f->state})"
                                : $f->name,
                            'portions' => [],
                        ];
                    }

                    $grouped[$key]['portions'][] = [
                        'id' => $f->id,
                        'portion_type' => $f->portion_type,
                        'portion_detail' => $f->portion_detail,
                        'base_quantity' => (float) $f->base_quantity,
                        'base_unit' => $f->base_unit,
                        'gram_weight' => $f->gram_weight ? (float) $f->gram_weight : null,
                        'calories' => (float) $f->calories,
                        'protein' => (float) $f->protein,
                        'carbs' => (float) $f->carbs,
                        'fat' => (float) $f->fat,
                    ];
                }

                return [$foodCategories, array_values($grouped)];
            }
        } catch (\Throwable $e) {
            // Fallback to dataset if DB migration hasn't run yet
        }

        $jsonPath = database_path('seeders/data/foods.json');
        if (file_exists($jsonPath)) {
            $rows = json_decode(file_get_contents($jsonPath), true) ?: [];
            $categoriesMap = [];
            $grouped = [];
            $catIdCounter = 1;
            $portionIdCounter = 1;

            foreach ($rows as $r) {
                $catName = trim($r['category'] ?? '');
                $name = trim($r['name'] ?? '');
                if ($catName === '' || $name === '') continue;

                $slug = Str::slug($catName);
                if (!isset($categoriesMap[$slug])) {
                    $categoriesMap[$slug] = (object) [
                        'id' => $catIdCounter++,
                        'name' => $catName,
                        'slug' => $slug,
                    ];
                }
                $catObj = $categoriesMap[$slug];
                $state = trim($r['state'] ?? '');
                $key = $catObj->id . '|' . mb_strtolower($name) . '|' . mb_strtolower($state);

                if (!isset($grouped[$key])) {
                    $grouped[$key] = [
                        'key' => $key,
                        'food_category_id' => $catObj->id,
                        'category_name' => $catObj->name,
                        'subcategory' => trim($r['subcategory'] ?? ''),
                        'name' => $name,
                        'state' => $state,
                        'display_name' => $state && !in_array(mb_strtolower($state), ['listo para consumo', 'fresco / crudo'])
                            ? "{$name} ({$state})"
                            : $name,
                        'portions' => [],
                    ];
                }

                $pt = mb_strtolower(trim($r['portion_type'] ?? '100 g'));
                $detail = mb_strtolower(trim($r['portion_detail'] ?? ''));
                $baseQty = 1;
                $baseUnit = 'porcion';
                if (str_contains($pt, '100')) {
                    $baseQty = 100;
                    $baseUnit = (preg_match('/\bml\b/', $detail) && !preg_match('/\bg\b/', $detail)) ? 'ml' : 'g';
                } elseif (str_contains($pt, 'taza')) {
                    $baseQty = 1;
                    $baseUnit = 'taza';
                } elseif (str_contains($pt, 'cda')) {
                    $baseQty = 1;
                    $baseUnit = 'cda';
                } elseif (str_contains($pt, 'pieza') || str_contains($pt, 'pz')) {
                    $baseQty = 1;
                    $baseUnit = 'pz';
                }

                $grouped[$key]['portions'][] = [
                    'id' => $portionIdCounter++,
                    'portion_type' => $r['portion_type'] ?? '100 g',
                    'portion_detail' => $r['portion_detail'] ?? '',
                    'base_quantity' => (float) $baseQty,
                    'base_unit' => $baseUnit,
                    'gram_weight' => null,
                    'calories' => (float) ($r['calories'] ?? 0),
                    'protein' => (float) ($r['protein'] ?? 0),
                    'carbs' => (float) ($r['carbs'] ?? 0),
                    'fat' => (float) ($r['fat'] ?? 0),
                ];
            }

            $sortedCategories = array_values($categoriesMap);
            usort($sortedCategories, fn($a, $b) => strcmp($a->name, $b->name));

            return [$sortedCategories, array_values($grouped)];
        }

        return [[], []];
    }

    public function searchFoods(Request $request)
    {
        [$foodCategories, $catalogFoods] = $this->getFoodCatalogData();

        $categoryId = $request->query('category_id');
        $rawQuery = trim((string) $request->query('query', ''));
        $normQuery = $rawQuery !== '' ? $this->normalizeSearchText($rawQuery) : '';

        $filtered = array_filter($catalogFoods, function ($item) use ($categoryId, $normQuery) {
            if ($categoryId !== null && $categoryId !== '' && (string) $item['food_category_id'] !== (string) $categoryId) {
                return false;
            }
            if ($normQuery !== '') {
                $haystack = $this->normalizeSearchText(
                    $item['name'] . ' ' . $item['state'] . ' ' . $item['subcategory'] . ' ' . $item['category_name']
                );
                return str_contains($haystack, $normQuery);
            }
            return true;
        });

        return response()->json([
            'categories' => $foodCategories,
            'foods' => array_values($filtered),
        ]);
    }
    public function index(Request $request)
    {
        $user = $request->user();
        $query = NutritionPlan::with(['client', 'coach', 'meals.foods'])->latest();

        if ($user->role === 'coach') {
            $query->where('coach_id', $user->id);
        } elseif ($user->isIndependent()) {
            // Independiente: ve los planes que él mismo creó o que tiene asignados
            $query->where(function ($q) use ($user) {
                $q->where('coach_id', $user->id)->orWhere('client_id', $user->id);
            });
        } else {
            $query->where('client_id', $user->id);
        }

        $plans = $query->get();
        return response()->json($plans->map(fn($p) => $this->formatPlanResponse($p)));
    }

    /**
     * Devuelve el plan de alimentación activo más reciente para el usuario móvil.
     */
    public function activePlan(Request $request)
    {
        $user = $request->user();
        $query = NutritionPlan::with(['client', 'coach', 'meals.foods'])->latest();

        if ($user->role === 'coach') {
            $query->where('coach_id', $user->id);
        } elseif ($user->isIndependent()) {
            $query->where(function ($q) use ($user) {
                $q->where('coach_id', $user->id)->orWhere('client_id', $user->id);
            });
        } else {
            $query->where('client_id', $user->id);
        }

        $plan = $query->first();

        if (!$plan) {
            return response()->json(['message' => 'No hay planes de alimentación activos.'], 404);
        }

        return response()->json($this->formatPlanResponse($plan));
    }

    public function store(Request $request)
    {
        // Soporte tanto para array directo 'meals' como para JSON string 'meals_data'
        $mealsInput = $request->input('meals');
        if (empty($mealsInput) && $request->filled('meals_data')) {
            $mealsInput = json_decode($request->input('meals_data'), true);
            $request->merge(['meals' => $mealsInput]);
        }

        $validated = $request->validate([
            'client_id' => 'nullable|exists:users,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'tdee' => 'nullable|numeric',
            'target_calories' => 'nullable|numeric',
            'gender' => 'nullable|string',
            'weight' => 'nullable|numeric',
            'height' => 'nullable|numeric',
            'age' => 'nullable|integer',
            'activity_level' => 'nullable|string',
            'formula' => 'nullable|string',
            'objective' => 'nullable|string',
            'caloric_adjustment' => 'nullable|numeric',
            'total_calories' => 'nullable|numeric',
            'total_protein' => 'nullable|numeric',
            'total_carbs' => 'nullable|numeric',
            'total_fat' => 'nullable|numeric',
            'meals' => 'required|array',
            'meals.*.name' => 'required|string',
            'meals.*.time' => 'nullable|string',
            'meals.*.foods' => 'nullable|array',
            'meals.*.foods_option_1' => 'nullable|array',
            'meals.*.foods_option_2' => 'nullable|array',
        ]);

        $user = $request->user();

        // Si es independiente o cliente sin coach_id especificado, asignarlo a sí mismo
        if ($user->isIndependent() || empty($validated['client_id'])) {
            $validated['client_id'] = $user->id;
        }

        // Si el coach asigna a un cliente que no tenía coach, asociarlo
        if ($user->role === 'coach' && !empty($validated['client_id']) && (int) $validated['client_id'] !== (int) $user->id) {
            $client = \App\Models\User::find($validated['client_id']);
            if ($client && is_null($client->coach_id)) {
                $client->coach_id = $user->id;
                $client->save();
            }
        }

        // Calcular macronutrientes totales si no se especificaron
        $sumCals = 0; $sumProt = 0; $sumCarbs = 0; $sumFat = 0;
        foreach ($validated['meals'] as $m) {
            $f1 = $m['foods'] ?? ($m['foods_option_1'] ?? []);
            if (is_array($f1)) {
                foreach ($f1 as $f) {
                    $sumCals += (float) ($f['calories'] ?? 0);
                    $sumProt += (float) ($f['protein'] ?? 0);
                    $sumCarbs += (float) ($f['carbs'] ?? 0);
                    $sumFat += (float) ($f['fat'] ?? 0);
                }
            }
        }

        $targetCalories = (int) round((float) ($validated['target_calories'] ?? $validated['total_calories'] ?? $sumCals));

        $plan = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $user, $targetCalories, $sumProt, $sumCarbs, $sumFat) {
            $createdPlan = NutritionPlan::create([
                'coach_id' => $user->id,
                'client_id' => $validated['client_id'],
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'tdee' => $validated['tdee'] ?? null,
                'target_calories' => $targetCalories,
                'total_calories' => $targetCalories,
                'total_protein' => isset($validated['total_protein']) ? round((float) $validated['total_protein'], 2) : round($sumProt, 2),
                'total_carbs' => isset($validated['total_carbs']) ? round((float) $validated['total_carbs'], 2) : round($sumCarbs, 2),
                'total_fat' => isset($validated['total_fat']) ? round((float) $validated['total_fat'], 2) : round($sumFat, 2),
                'gender' => $validated['gender'] ?? null,
                'weight' => $validated['weight'] ?? null,
                'height' => $validated['height'] ?? null,
                'age' => $validated['age'] ?? null,
                'activity_level' => $validated['activity_level'] ?? null,
                'formula' => $validated['formula'] ?? null,
                'objective' => $validated['objective'] ?? null,
                'caloric_adjustment' => $validated['caloric_adjustment'] ?? null,
            ]);

            foreach ($validated['meals'] as $mealData) {
                $this->saveMealWithFoods($createdPlan, $mealData);
            }

            return $createdPlan;
        });

        return response()->json($this->formatPlanResponse($plan), 201);
    }

    public function update(Request $request, string $id)
    {
        $plan = NutritionPlan::findOrFail($id);
        $user = $request->user();

        if (
            !in_array($user->role, ['admin', 'super_admin', 'gimnasio']) &&
            (int) $plan->coach_id !== (int) $user->id &&
            (int) $plan->client_id !== (int) $user->id
        ) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $mealsInput = $request->input('meals');
        if (empty($mealsInput) && $request->filled('meals_data')) {
            $mealsInput = json_decode($request->input('meals_data'), true);
            $request->merge(['meals' => $mealsInput]);
        }

        $validated = $request->validate([
            'client_id' => 'nullable|exists:users,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'tdee' => 'nullable|numeric',
            'target_calories' => 'nullable|numeric',
            'gender' => 'nullable|string',
            'weight' => 'nullable|numeric',
            'height' => 'nullable|numeric',
            'age' => 'nullable|integer',
            'activity_level' => 'nullable|string',
            'formula' => 'nullable|string',
            'objective' => 'nullable|string',
            'caloric_adjustment' => 'nullable|numeric',
            'total_calories' => 'nullable|numeric',
            'total_protein' => 'nullable|numeric',
            'total_carbs' => 'nullable|numeric',
            'total_fat' => 'nullable|numeric',
            'meals' => 'required|array',
            'meals.*.name' => 'required|string',
            'meals.*.time' => 'nullable|string',
            'meals.*.foods' => 'nullable|array',
            'meals.*.foods_option_1' => 'nullable|array',
            'meals.*.foods_option_2' => 'nullable|array',
        ]);

        if ($user->isIndependent()) {
            $validated['client_id'] = $user->id;
        }

        // Calcular macronutrientes totales si no se especificaron
        $sumCals = 0; $sumProt = 0; $sumCarbs = 0; $sumFat = 0;
        foreach ($validated['meals'] as $m) {
            $f1 = $m['foods'] ?? ($m['foods_option_1'] ?? []);
            if (is_array($f1)) {
                foreach ($f1 as $f) {
                    $sumCals += (float) ($f['calories'] ?? 0);
                    $sumProt += (float) ($f['protein'] ?? 0);
                    $sumCarbs += (float) ($f['carbs'] ?? 0);
                    $sumFat += (float) ($f['fat'] ?? 0);
                }
            }
        }

        $targetCalories = (int) round((float) ($validated['target_calories'] ?? $validated['total_calories'] ?? $sumCals));

        \Illuminate\Support\Facades\DB::transaction(function () use ($plan, $validated, $targetCalories, $sumProt, $sumCarbs, $sumFat) {
            $plan->update([
                'client_id' => $validated['client_id'] ?? $plan->client_id,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'tdee' => $validated['tdee'] ?? null,
                'target_calories' => $targetCalories,
                'total_calories' => $targetCalories,
                'total_protein' => isset($validated['total_protein']) ? round((float) $validated['total_protein'], 2) : round($sumProt, 2),
                'total_carbs' => isset($validated['total_carbs']) ? round((float) $validated['total_carbs'], 2) : round($sumCarbs, 2),
                'total_fat' => isset($validated['total_fat']) ? round((float) $validated['total_fat'], 2) : round($sumFat, 2),
                'gender' => $validated['gender'] ?? null,
                'weight' => $validated['weight'] ?? null,
                'height' => $validated['height'] ?? null,
                'age' => $validated['age'] ?? null,
                'activity_level' => $validated['activity_level'] ?? null,
                'formula' => $validated['formula'] ?? null,
                'objective' => $validated['objective'] ?? null,
                'caloric_adjustment' => $validated['caloric_adjustment'] ?? null,
            ]);

            // Reemplazar comidas anteriores
            $plan->meals()->delete();

            foreach ($validated['meals'] as $mealData) {
                $this->saveMealWithFoods($plan, $mealData);
            }
        });

        return response()->json($this->formatPlanResponse($plan->fresh()), 200);
    }

    public function show(Request $request, string $id)
    {
        $plan = NutritionPlan::with(['client', 'coach', 'meals.foods'])->findOrFail($id);
        $user = $request->user();

        if (
            !in_array($user->role, ['admin', 'super_admin', 'gimnasio']) &&
            (int) $plan->coach_id !== (int) $user->id &&
            (int) $plan->client_id !== (int) $user->id
        ) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($this->formatPlanResponse($plan));
    }

    public function destroy(Request $request, string $id)
    {
        $plan = NutritionPlan::findOrFail($id);
        $user = $request->user();

        if (
            !in_array($user->role, ['admin', 'super_admin', 'gimnasio']) &&
            (int) $plan->coach_id !== (int) $user->id &&
            (int) $plan->client_id !== (int) $user->id
        ) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $plan->delete();
        return response()->json(['message' => 'Plan deleted successfully.']);
    }

    /**
     * Endpoint para validar y comparar 2 opciones de alimentos en tiempo real desde la app móvil.
     */
    public function compareOptionsPreview(Request $request)
    {
        $validated = $request->validate([
            'foods' => 'nullable|array',
            'foods_option_1' => 'nullable|array',
            'foods_option_2' => 'nullable|array',
        ]);

        $foods1 = $validated['foods'] ?? ($validated['foods_option_1'] ?? []);
        $foods2 = $validated['foods_option_2'] ?? [];

        $calcTotals = function (array $foods) {
            $cals = 0; $prot = 0; $carbs = 0; $fat = 0;
            foreach ($foods as $f) {
                $cals += (float) ($f['calories'] ?? 0);
                $prot += (float) ($f['protein'] ?? 0);
                $carbs += (float) ($f['carbs'] ?? 0);
                $fat += (float) ($f['fat'] ?? 0);
            }
            return [
                'calories' => round($cals, 2),
                'protein' => round($prot, 2),
                'carbs' => round($carbs, 2),
                'fat' => round($fat, 2),
                'count' => count($foods),
            ];
        };

        $t1 = $calcTotals($foods1);
        $t2 = $calcTotals($foods2);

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

        return response()->json([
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
        ]);
    }

    /**
     * Guarda una comida con sus alimentos en Opción 1 y Opción 2.
     */
    protected function saveMealWithFoods(NutritionPlan $plan, array $mealData): \App\Models\NutritionPlanMeal
    {
        $meal = $plan->meals()->create([
            'name' => !empty($mealData['name']) ? trim($mealData['name']) : 'Comida',
            'time' => !empty($mealData['time']) ? $mealData['time'] : null,
        ]);

        $foodsOpt1 = $mealData['foods'] ?? ($mealData['foods_option_1'] ?? []);
        $foodsOpt2 = $mealData['foods_option_2'] ?? [];

        // Guardar alimentos Opción 1
        if (is_array($foodsOpt1)) {
            foreach ($foodsOpt1 as $foodData) {
                if (empty($foodData['name'])) continue;
                $opt = isset($foodData['option']) ? (int) $foodData['option'] : 1;
                $this->insertMealFood($meal, $foodData, $opt);
            }
        }

        // Guardar alimentos Opción 2
        if (is_array($foodsOpt2)) {
            foreach ($foodsOpt2 as $foodData) {
                if (empty($foodData['name'])) continue;
                $this->insertMealFood($meal, $foodData, 2);
            }
        }

        return $meal;
    }

    /**
     * Inserta un alimento asignándole la opción correspondiente.
     */
    protected function insertMealFood(\App\Models\NutritionPlanMeal $meal, array $foodData, int $option = 1): void
    {
        $servingSize = isset($foodData['serving_size']) ? (string) $foodData['serving_size'] : '1';
        $foodPayload = [
            'fatsecret_food_id' => !empty($foodData['fatsecret_food_id']) ? (string) $foodData['fatsecret_food_id'] : 'manual_' . uniqid(),
            'name' => trim((string) $foodData['name']),
            'serving_size' => $servingSize,
            'serving_unit' => !empty($foodData['serving_unit']) ? trim((string) $foodData['serving_unit']) : 'g',
            'calories' => round((float) ($foodData['calories'] ?? 0), 2),
            'protein' => round((float) ($foodData['protein'] ?? 0), 2),
            'carbs' => round((float) ($foodData['carbs'] ?? 0), 2),
            'fat' => round((float) ($foodData['fat'] ?? 0), 2),
            'option' => $option,
        ];

        try {
            $meal->foods()->create($foodPayload);
        } catch (\Throwable $e) {
            // Manejo de fracciones si serving_size en BD requiere formato numérico
            if (str_contains($servingSize, '/')) {
                $parts = preg_split('/\s+/', $servingSize);
                $numericVal = 1.0;
                if (count($parts) === 2 && str_contains($parts[1], '/')) {
                    [$num, $den] = explode('/', $parts[1]) + [1, 1];
                    $numericVal = (float) $parts[0] + ((float) $den > 0 ? ((float) $num / (float) $den) : 0);
                } else {
                    [$num, $den] = explode('/', $parts[0]) + [1, 1];
                    $numericVal = (float) $den > 0 ? ((float) $num / (float) $den) : 1.0;
                }
                $foodPayload['serving_size'] = (string) round($numericVal, 2);
            } else {
                $foodPayload['serving_size'] = (string) ((float) $servingSize ?: 1);
            }
            $meal->foods()->create($foodPayload);
        }
    }

    /**
     * Estructura la respuesta JSON del plan de alimentación para que la app móvil
     * pueda renderizar fácilmente las opciones separadas, totales y comparativas.
     */
    protected function formatPlanResponse(NutritionPlan $plan): array
    {
        $plan->loadMissing(['client', 'coach', 'meals.foods']);

        $meals = $plan->meals->map(function ($meal) {
            $comparison = $meal->compareOptions();
            $foods1 = $meal->foods->filter(fn($f) => ($f->option ?? 1) == 1)->values();
            $foods2 = $meal->foods->filter(fn($f) => ($f->option ?? 1) == 2)->values();

            return [
                'id' => $meal->id,
                'nutrition_plan_id' => $meal->nutrition_plan_id,
                'name' => $meal->name,
                'time' => $meal->time,
                'has_option_2' => $comparison['has_option_2'],
                'meets_rule' => $comparison['meets_rule'],
                'comparison' => $comparison,
                'totals_option_1' => $comparison['option_1'],
                'totals_option_2' => $comparison['option_2'],
                'foods' => $meal->foods,
                'foods_option_1' => $foods1,
                'foods_option_2' => $foods2,
                'created_at' => $meal->created_at,
                'updated_at' => $meal->updated_at,
            ];
        });

        $planData = $plan->toArray();
        $planData['meals'] = $meals;

        return $planData;
    }

    /**
     * GET /api/nutrition-plans/{nutritionPlan}/meal-foods/{mealFood}/swap-suggestions
     * Sugiere alimentos equivalentes ajustando automáticamente los gramos para igualar el macronutriente principal.
     * Disponible para el cliente dueño del plan, su coach o administradores.
     */
    public function swapSuggestions(Request $request, NutritionPlan $nutritionPlan, MealFood $mealFood, FoodSwapService $swapService)
    {
        $user = $request->user();
        $isAllowed = in_array($user->role, ['admin', 'super_admin'], true)
            || (int) $nutritionPlan->client_id === (int) $user->id
            || (int) $nutritionPlan->coach_id === (int) $user->id;

        if (!$isAllowed) {
            return response()->json(['message' => 'No tienes permiso para consultar intercambios de este plan.'], 403);
        }

        if (!$mealFood->meal || (int) $mealFood->meal->nutrition_plan_id !== (int) $nutritionPlan->id) {
            return response()->json(['message' => 'El alimento no pertenece a este plan de alimentación.'], 404);
        }

        $matchBy = (string) $request->query('match_by', 'auto');
        $search = $request->query('q');

        return response()->json(
            $swapService->getSuggestions($nutritionPlan, $mealFood, $matchBy, $search)
        );
    }

    /**
     * POST /api/nutrition-plans/{nutritionPlan}/meal-foods/{mealFood}/swap
     * Aplica el intercambio de un alimento en la comida del plan (cliente dueño, coach o admin).
     */
    public function applyFoodSwap(Request $request, NutritionPlan $nutritionPlan, MealFood $mealFood, FoodSwapService $swapService)
    {
        $user = $request->user();
        $isAllowed = in_array($user->role, ['admin', 'super_admin'], true)
            || (int) $nutritionPlan->client_id === (int) $user->id
            || (int) $nutritionPlan->coach_id === (int) $user->id;

        if (!$isAllowed) {
            return response()->json(['message' => 'No tienes permiso para intercambiar alimentos en este plan.'], 403);
        }

        if (!$mealFood->meal || (int) $mealFood->meal->nutrition_plan_id !== (int) $nutritionPlan->id) {
            return response()->json(['message' => 'El alimento no pertenece a este plan de alimentación.'], 404);
        }

        $validated = $request->validate([
            'replacement_food_id' => 'required|integer|exists:foods,id',
            'match_by' => 'nullable|in:auto,carbs,protein,fat,calories',
            'custom_grams' => 'nullable|numeric|min:1|max:2000',
        ]);

        $replacement = Food::findOrFail($validated['replacement_food_id']);

        try {
            $result = $swapService->applySwap(
                $nutritionPlan,
                $mealFood,
                $replacement,
                $validated['match_by'] ?? 'auto',
                isset($validated['custom_grams']) ? (float) $validated['custom_grams'] : null
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "Intercambio aplicado: {$result['previous_name']} → {$result['meal_food']->name} ({$result['meal_food']->serving_size} g).",
            'meal_food' => $result['meal_food'],
            'plan_totals' => $result['plan_totals'],
        ]);
    }
}
