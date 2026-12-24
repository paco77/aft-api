<?php

namespace App\Services\Nutrition;

use App\Models\Food;
use App\Models\NutritionPatientSubstitution;
use App\Models\NutritionPlan;
use App\Models\NutritionPlanMeal;
use App\Models\NutritionSubstitutionGroup;
use App\Models\NutritionSubstitutionOption;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SubstitutionService
{
    public function __construct(
        protected ExchangeCalculator $exchangeCalculator
    ) {}

    /**
     * Crea un grupo de sustitución autorizado para un plan (y opcionalmente para una comida específica).
     */
    public function createGroup(NutritionPlan $plan, array $data): NutritionSubstitutionGroup
    {
        if (!empty($data['nutrition_plan_meal_id'])) {
            $belongs = $plan->meals()->where('id', $data['nutrition_plan_meal_id'])->exists();
            if (!$belongs) {
                throw new InvalidArgumentException('El tiempo de comida indicado no pertenece al plan.');
            }
        }

        return NutritionSubstitutionGroup::create([
            'nutrition_plan_id' => $plan->id,
            'nutrition_plan_meal_id' => $data['nutrition_plan_meal_id'] ?? null,
            'food_exchange_group_id' => $data['food_exchange_group_id'] ?? null,
            'name' => trim((string) $data['name']),
            'equivalents' => round((float) ($data['equivalents'] ?? 1), 2),
            'allow_combinations' => (bool) ($data['allow_combinations'] ?? false),
            'restrictions' => $data['restrictions'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * Agrega una opción autorizada (alimento individual o combinación autorizada de alimentos).
     */
    public function addAuthorizedOption(NutritionSubstitutionGroup $group, array $data): NutritionSubstitutionOption
    {
        $isCombination = (bool) ($data['is_combination'] ?? false);
        $equivalents = round((float) ($data['equivalents'] ?? $group->equivalents), 2);

        if ($isCombination) {
            if (!$group->allow_combinations) {
                throw new InvalidArgumentException('Este grupo de sustitución no permite combinaciones de alimentos.');
            }
            $items = $data['combination_items'] ?? [];
            if (!is_array($items) || count($items) < 2) {
                throw new InvalidArgumentException('Una combinación autorizada debe incluir al menos 2 alimentos.');
            }

            return NutritionSubstitutionOption::create([
                'nutrition_substitution_group_id' => $group->id,
                'food_id' => null,
                'combination_label' => trim((string) ($data['combination_label'] ?? 'Combinación autorizada')),
                'combination_items' => $items,
                'quantity' => null,
                'unit' => 'combinacion',
                'equivalents' => $equivalents,
                'is_combination' => true,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);
        }

        $foodId = (int) ($data['food_id'] ?? 0);
        $food = Food::find($foodId);
        if (!$food || !$food->is_active) {
            throw new InvalidArgumentException('El alimento seleccionado no existe o está inactivo.');
        }

        $quantity = isset($data['quantity']) && (float) $data['quantity'] > 0
            ? round((float) $data['quantity'], 2)
            : null;

        if ($quantity === null) {
            try {
                $quantity = $this->exchangeCalculator->equivalentsToFoodGrams($food, $equivalents);
            } catch (InvalidArgumentException) {
                $quantity = (float) ($food->gram_weight ?: $food->base_quantity ?: 100);
            }
        }

        return NutritionSubstitutionOption::create([
            'nutrition_substitution_group_id' => $group->id,
            'food_id' => $food->id,
            'combination_label' => null,
            'combination_items' => null,
            'quantity' => $quantity,
            'unit' => trim((string) ($data['unit'] ?? 'g')),
            'equivalents' => $equivalents,
            'is_combination' => false,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * Lista las opciones autorizadas activas de un grupo de sustitución.
     */
    public function getAuthorizedOptions(NutritionSubstitutionGroup $group): Collection
    {
        return $group->activeOptions()->with('food.exchangeGroup')->get();
    }

    /**
     * Valida en backend y registra la sustitución elegida por el paciente.
     * Rechaza cualquier alimento externo, opción inactiva o grupo no perteneciente al paciente/plan.
     */
    public function applySubstitution(
        User $patient,
        NutritionSubstitutionGroup $group,
        NutritionSubstitutionOption $option,
        ?NutritionPlanMeal $meal = null,
        ?int $originalFoodId = null,
        ?string $notes = null
    ): NutritionPatientSubstitution {
        $plan = $group->nutritionPlan;
        if (!$plan) {
            throw new InvalidArgumentException('El grupo de sustitución no tiene un plan nutricional asociado.');
        }

        // 1. Validar pertenencia del plan al paciente
        if ((int) $plan->client_id !== (int) $patient->id) {
            throw new AuthorizationException('No tienes permiso para aplicar sustituciones en este plan nutricional.');
        }

        // 2. Validar que el grupo y la opción estén activos y vinculados
        if (!$group->is_active) {
            throw new InvalidArgumentException('Este grupo de sustitución no está activo.');
        }
        if ((int) $option->nutrition_substitution_group_id !== (int) $group->id) {
            throw new AuthorizationException('La opción seleccionada no está autorizada para este grupo de sustitución.');
        }
        if (!$option->is_active) {
            throw new AuthorizationException('La opción de sustitución seleccionada no está autorizada o está inactiva.');
        }

        // 3. Validar combinaciones
        if ($option->is_combination) {
            if (!$group->allow_combinations || empty($option->combination_items)) {
                throw new AuthorizationException('Esta combinación de alimentos no está autorizada.');
            }
        } else {
            if (!$option->food_id || !$option->food || !$option->food->is_active) {
                throw new AuthorizationException('El alimento de sustitución no está disponible o no está autorizado.');
            }
        }

        // 4. Validar tiempo de comida
        $targetMealId = $meal?->id ?? $group->nutrition_plan_meal_id;
        if ($targetMealId) {
            if ($group->nutrition_plan_meal_id && (int) $group->nutrition_plan_meal_id !== (int) $targetMealId) {
                throw new InvalidArgumentException('Este grupo de sustitución corresponde a otro tiempo de comida.');
            }
            $mealBelongs = $plan->meals()->where('id', $targetMealId)->exists();
            if (!$mealBelongs) {
                throw new InvalidArgumentException('El tiempo de comida no pertenece al plan nutricional.');
            }
        }

        return DB::transaction(function () use ($plan, $group, $option, $patient, $targetMealId, $originalFoodId, $notes) {
            $latestVersionId = $plan->versions()->value('id');

            return NutritionPatientSubstitution::create([
                'nutrition_plan_id' => $plan->id,
                'nutrition_plan_version_id' => $latestVersionId,
                'nutrition_plan_meal_id' => $targetMealId,
                'nutrition_substitution_group_id' => $group->id,
                'nutrition_substitution_option_id' => $option->id,
                'patient_id' => $patient->id,
                'original_food_id' => $originalFoodId,
                'applied_equivalents' => $option->equivalents ?: $group->equivalents,
                'substituted_at' => now(),
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Devuelve el historial de sustituciones de un plan (opcionalmente filtrado por paciente).
     */
    public function getHistory(NutritionPlan $plan, ?int $patientId = null): Collection
    {
        $query = NutritionPatientSubstitution::with([
            'patient:id,name',
            'meal:id,name',
            'substitutionGroup:id,name,equivalents',
            'substitutionOption.food:id,name,state',
            'originalFood:id,name,state',
            'planVersion:id,version_number',
        ])
            ->where('nutrition_plan_id', $plan->id)
            ->orderByDesc('substituted_at');

        if ($patientId !== null) {
            $query->where('patient_id', $patientId);
        }

        return $query->get();
    }
}
