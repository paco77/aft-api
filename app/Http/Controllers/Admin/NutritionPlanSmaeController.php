<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Models\FoodExchangeGroup;
use App\Models\MealFood;
use App\Models\NutritionPlan;
use App\Models\NutritionSubstitutionGroup;
use App\Models\NutritionSubstitutionOption;
use App\Policies\NutritionPlanPolicy;
use App\Services\Nutrition\FoodSwapService;
use App\Services\Nutrition\NutritionCalculator;
use App\Services\Nutrition\NutritionPlanPublisher;
use App\Services\Nutrition\SubstitutionService;
use Illuminate\Http\Request;

class NutritionPlanSmaeController extends Controller
{
    public function __construct(
        protected SubstitutionService $substitutionService,
        protected NutritionPlanPublisher $planPublisher,
        protected NutritionCalculator $nutritionCalculator,
        protected FoodSwapService $foodSwapService,
        protected NutritionPlanPolicy $policy
    ) {}

    protected function authorizeView(NutritionPlan $plan): void
    {
        if (!$this->policy->view(auth()->user(), $plan)) {
            abort(403, 'No tienes permiso para ver este plan nutricional.');
        }
    }

    protected function authorizeUpdate(NutritionPlan $plan): void
    {
        if (!$this->policy->update(auth()->user(), $plan)) {
            abort(403, 'No tienes permiso para modificar este plan nutricional.');
        }
    }

    /**
     * Administrador de Sustituciones Controladas por Plan.
     */
    public function substitutions(NutritionPlan $nutritionPlan)
    {
        $this->authorizeUpdate($nutritionPlan);

        $nutritionPlan->load([
            'client',
            'meals',
            'planExchanges.exchangeGroup',
            'substitutionGroups.meal',
            'substitutionGroups.exchangeGroup',
            'substitutionGroups.options.food.exchangeGroup',
        ]);

        $exchangeGroups = FoodExchangeGroup::active()->orderBy('sort_order')->get();
        $foods = Food::active()
            ->with('exchangeGroup:id,name,short_name')
            ->orderBy('name')
            ->get(['id', 'food_exchange_group_id', 'name', 'state', 'portion_type', 'grams_per_equivalent', 'gram_weight']);

        $history = $this->substitutionService->getHistory($nutritionPlan);

        return view('admin.nutrition-plans.substitutions', compact('nutritionPlan', 'exchangeGroups', 'foods', 'history'));
    }

    public function storeSubstitutionGroup(Request $request, NutritionPlan $nutritionPlan)
    {
        $this->authorizeUpdate($nutritionPlan);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'nutrition_plan_meal_id' => 'nullable|integer|exists:nutrition_plan_meals,id',
            'food_exchange_group_id' => 'nullable|integer|exists:food_exchange_groups,id',
            'equivalents' => 'required|numeric|min:0.25',
            'allow_combinations' => 'nullable|boolean',
            'restrictions' => 'nullable|string|max:500',
        ]);

        try {
            $this->substitutionService->createGroup($nutritionPlan, [
                'name' => $validated['name'],
                'nutrition_plan_meal_id' => $validated['nutrition_plan_meal_id'] ?? null,
                'food_exchange_group_id' => $validated['food_exchange_group_id'] ?? null,
                'equivalents' => (float) $validated['equivalents'],
                'allow_combinations' => $request->boolean('allow_combinations'),
                'restrictions' => $validated['restrictions'] ?? null,
                'is_active' => true,
            ]);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['name' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Grupo de sustitución creado correctamente.');
    }

    public function destroySubstitutionGroup(NutritionPlan $nutritionPlan, NutritionSubstitutionGroup $group)
    {
        $this->authorizeUpdate($nutritionPlan);

        if ((int) $group->nutrition_plan_id !== (int) $nutritionPlan->id) {
            abort(404);
        }

        $group->delete();

        return back()->with('success', 'Grupo de sustitución eliminado.');
    }

    public function storeSubstitutionOption(Request $request, NutritionPlan $nutritionPlan, NutritionSubstitutionGroup $group)
    {
        $this->authorizeUpdate($nutritionPlan);

        if ((int) $group->nutrition_plan_id !== (int) $nutritionPlan->id) {
            abort(404);
        }

        $isCombination = $request->boolean('is_combination');

        if ($isCombination) {
            $validated = $request->validate([
                'combination_label' => 'required|string|max:180',
                'equivalents' => 'required|numeric|min:0.25',
                'combo_food_ids' => 'required|array|min:2',
                'combo_food_ids.*' => 'required|integer|exists:foods,id',
                'combo_quantities' => 'required|array|min:2',
                'combo_quantities.*' => 'required|numeric|min:0.1',
            ]);

            $items = [];
            foreach ($validated['combo_food_ids'] as $idx => $foodId) {
                $food = Food::find($foodId);
                $items[] = [
                    'food_id' => (int) $foodId,
                    'food_name' => $food?->name ?? 'Alimento',
                    'quantity' => round((float) ($validated['combo_quantities'][$idx] ?? 0), 2),
                    'unit' => 'g',
                ];
            }

            try {
                $this->substitutionService->addAuthorizedOption($group, [
                    'is_combination' => true,
                    'combination_label' => $validated['combination_label'],
                    'combination_items' => $items,
                    'equivalents' => (float) $validated['equivalents'],
                ]);
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['combination_label' => $e->getMessage()]);
            }

            return back()->with('success', 'Combinación autorizada agregada correctamente.');
        }

        $validated = $request->validate([
            'food_id' => 'required|integer|exists:foods,id',
            'quantity' => 'nullable|numeric|min:0.1',
            'unit' => 'nullable|string|max:30',
            'equivalents' => 'required|numeric|min:0.25',
        ]);

        try {
            $this->substitutionService->addAuthorizedOption($group, [
                'is_combination' => false,
                'food_id' => (int) $validated['food_id'],
                'quantity' => $validated['quantity'] ?? null,
                'unit' => $validated['unit'] ?? 'g',
                'equivalents' => (float) $validated['equivalents'],
            ]);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['food_id' => $e->getMessage()]);
        }

        return back()->with('success', 'Opción autorizada agregada al grupo de sustitución.');
    }

    public function destroySubstitutionOption(NutritionPlan $nutritionPlan, NutritionSubstitutionOption $option)
    {
        $this->authorizeUpdate($nutritionPlan);

        $group = $option->substitutionGroup;
        if (!$group || (int) $group->nutrition_plan_id !== (int) $nutritionPlan->id) {
            abort(404);
        }

        $option->delete();

        return back()->with('success', 'Opción de sustitución eliminada.');
    }

    /**
     * Publicación explícita con generación de nueva versión y snapshot inmutable.
     */
    public function publish(Request $request, NutritionPlan $nutritionPlan)
    {
        if (!$this->policy->publish(auth()->user(), $nutritionPlan)) {
            abort(403, 'No tienes permiso para publicar este plan nutricional.');
        }

        $validated = $request->validate([
            'change_notes' => 'nullable|string|max:500',
        ]);

        try {
            $version = $this->planPublisher->publish(
                $nutritionPlan,
                auth()->user(),
                $validated['change_notes'] ?? 'Publicación manual desde el panel web'
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['publish' => $e->getMessage()]);
        }

        return back()->with('success', "Plan publicado correctamente como Versión v{$version->version_number} (instantánea inmutable guardada).");
    }

    /**
     * Historial de Versiones y Snapshots Inmutables + Seguimiento de Sustituciones.
     */
    public function versions(NutritionPlan $nutritionPlan)
    {
        $this->authorizeView($nutritionPlan);

        $nutritionPlan->load([
            'client',
            'coach',
            'versions.publisher',
        ]);

        $history = $this->substitutionService->getHistory($nutritionPlan);

        return view('admin.nutrition-plans.versions', compact('nutritionPlan', 'history'));
    }

    /**
     * Vista Previa del Paciente (solo lectura de prescripción + alternativas autorizadas).
     */
    public function patientPreview(NutritionPlan $nutritionPlan)
    {
        $this->authorizeView($nutritionPlan);

        $nutritionPlan->load([
            'client',
            'coach',
            'meals.foods.food',
            'meals.exchanges.exchangeGroup',
            'planExchanges.exchangeGroup',
            'substitutionGroups' => fn ($q) => $q->where('is_active', true)->with(['meal', 'exchangeGroup', 'activeOptions.food']),
        ]);

        $smaeCalculation = $this->nutritionCalculator->calculatePlan($nutritionPlan, 1);

        return view('admin.nutrition-plans.patient-preview', compact('nutritionPlan', 'smaeCalculation'));
    }

    /**
     * Devuelve sugerencias de intercambio con gramos ajustados automáticamente para un alimento de una comida.
     */
    public function swapSuggestions(Request $request, NutritionPlan $nutritionPlan, MealFood $mealFood)
    {
        $this->authorizeView($nutritionPlan);

        if (!$mealFood->meal || (int) $mealFood->meal->nutrition_plan_id !== (int) $nutritionPlan->id) {
            abort(404);
        }

        $matchBy = (string) $request->query('match_by', 'auto');
        $search = $request->query('q');

        $payload = $this->foodSwapService->getSuggestions($nutritionPlan, $mealFood, $matchBy, $search);

        return response()->json($payload);
    }

    /**
     * Aplica el intercambio de un alimento dentro de una comida y recalcula los totales del plan.
     */
    public function applyFoodSwap(Request $request, NutritionPlan $nutritionPlan, MealFood $mealFood)
    {
        $this->authorizeUpdate($nutritionPlan);

        if (!$mealFood->meal || (int) $mealFood->meal->nutrition_plan_id !== (int) $nutritionPlan->id) {
            abort(404);
        }

        $validated = $request->validate([
            'replacement_food_id' => 'required|integer|exists:foods,id',
            'match_by' => 'nullable|in:auto,carbs,protein,fat,calories',
            'custom_grams' => 'nullable|numeric|min:1|max:2000',
        ]);

        $replacement = Food::findOrFail($validated['replacement_food_id']);

        try {
            $result = $this->foodSwapService->applySwap(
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
