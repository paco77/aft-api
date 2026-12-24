<?php

namespace App\Services\Nutrition;

use App\Models\Food;
use App\Models\NutritionPlan;
use App\Models\NutritionPlanVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class NutritionPlanPublisher
{
    public function __construct(
        protected NutritionCalculator $nutritionCalculator,
        protected ExchangeDistributor $exchangeDistributor
    ) {}

    /**
     * Publica un plan nutricional (requiere acción explícita del nutriólogo/coach) y genera
     * una instantánea inmutable (snapshot) de nutrientes, equivalencias y sustituciones autorizadas.
     */
    public function publish(
        NutritionPlan $plan,
        User $actor,
        ?string $changeNotes = null
    ): NutritionPlanVersion {
        $plan->load([
            'meals.foods.food.currentExchangeDefinition',
            'meals.foods.exchangeGroup',
            'meals.exchanges.exchangeGroup',
            'planExchanges.exchangeGroup',
            'substitutionGroups.options.food.currentExchangeDefinition',
        ]);

        // Si el plan usa equivalentes diarios y tiene comidas con equivalentes, validar cuadre antes de publicar
        if (
            in_array($plan->modality, [NutritionPlan::MODALITY_EQUIVALENTS, NutritionPlan::MODALITY_COMBINED], true)
            && $plan->planExchanges->isNotEmpty()
            && $plan->meals->isNotEmpty()
        ) {
            $daily = [];
            foreach ($plan->planExchanges as $pe) {
                $daily[$pe->food_exchange_group_id] = (float) $pe->daily_equivalents;
            }
            $mealDist = [];
            foreach ($plan->meals as $meal) {
                $mealGroups = [];
                foreach ($meal->exchanges->where('option', 1) as $ex) {
                    $mealGroups[$ex->food_exchange_group_id] = (float) $ex->equivalents;
                }
                $mealDist[$meal->id] = $mealGroups;
            }

            $validation = $this->exchangeDistributor->validateDistribution($daily, $mealDist);
            if (!$validation['is_valid']) {
                throw new InvalidArgumentException(
                    'No se puede publicar el plan porque la distribución de equivalentes no cuadra con los equivalentes diarios: '
                    . implode(' ', $validation['errors'])
                );
            }
        }

        return DB::transaction(function () use ($plan, $actor, $changeNotes) {
            $calculated = $this->nutritionCalculator->calculatePlan($plan, 1);

            $nextVersion = ((int) $plan->versions()->max('version_number')) + 1;

            $snapshot = $this->buildSnapshot($plan, $calculated);

            $version = NutritionPlanVersion::create([
                'nutrition_plan_id' => $plan->id,
                'version_number' => $nextVersion,
                'status' => NutritionPlan::STATUS_PUBLISHED,
                'modality' => $plan->modality ?: NutritionPlan::MODALITY_GRAMS,
                'published_by' => $actor->id,
                'change_notes' => $changeNotes,
                'snapshot' => $snapshot,
                'published_at' => now(),
            ]);

            $plan->update([
                'status' => NutritionPlan::STATUS_PUBLISHED,
                'current_version' => $nextVersion,
                'published_at' => $version->published_at,
                'total_calories' => $calculated['totals']['calories'] ?: $plan->total_calories,
                'total_protein' => $calculated['totals']['protein'] ?: $plan->total_protein,
                'total_carbs' => $calculated['totals']['carbs'] ?: $plan->total_carbs,
                'total_fat' => $calculated['totals']['fat'] ?: $plan->total_fat,
                'total_fiber' => $calculated['totals']['fiber'],
            ]);

            return $version;
        });
    }

    /**
     * Modifica un plan ya publicado conservando la versión anterior intacta y creando una nueva versión.
     */
    public function createNewVersionFromPublished(
        NutritionPlan $plan,
        User $actor,
        callable $mutator,
        ?string $changeNotes = null
    ): NutritionPlanVersion {
        return DB::transaction(function () use ($plan, $actor, $mutator, $changeNotes) {
            // Si el plan estaba publicado pero no tenía aún snapshot v1 (ej. plan legacy), resguardar v1 primero
            if ($plan->status === NutritionPlan::STATUS_PUBLISHED && !$plan->versions()->exists()) {
                $this->publish($plan, $actor, 'Instantánea inicial preservada antes de edición');
            }

            $mutator($plan);
            $plan->refresh();

            return $this->publish($plan, $actor, $changeNotes);
        });
    }

    /**
     * Construye la instantánea JSON inmutable incluyendo las definiciones de equivalentes vigentes.
     */
    protected function buildSnapshot(NutritionPlan $plan, array $calculated): array
    {
        $referencedFoodIds = collect();
        foreach ($plan->meals as $meal) {
            foreach ($meal->foods as $mf) {
                if ($mf->food_id) {
                    $referencedFoodIds->push($mf->food_id);
                }
            }
        }
        foreach ($plan->substitutionGroups as $sg) {
            foreach ($sg->options as $opt) {
                if ($opt->food_id) {
                    $referencedFoodIds->push($opt->food_id);
                }
            }
        }

        $exchangeDefinitionsSnapshot = [];
        if ($referencedFoodIds->isNotEmpty()) {
            $foods = Food::with(['currentExchangeDefinition', 'exchangeGroup'])
                ->whereIn('id', $referencedFoodIds->unique()->all())
                ->get();

            foreach ($foods as $food) {
                $def = $food->currentExchangeDefinition;
                $exchangeDefinitionsSnapshot[$food->id] = [
                    'food_id' => $food->id,
                    'name' => $food->name,
                    'state' => $food->state,
                    'exchange_group' => $food->exchangeGroup?->name,
                    'definition_version' => $def?->version ?? 1,
                    'grams_per_equivalent' => (float) ($def?->grams_per_equivalent ?? $food->grams_per_equivalent ?? 0),
                    'household_measure' => $def?->household_measure ?? $food->portion_detail,
                ];
            }
        }

        return [
            'plan' => [
                'id' => $plan->id,
                'name' => $plan->name,
                'description' => $plan->description,
                'objective' => $plan->objective,
                'modality' => $plan->modality ?: NutritionPlan::MODALITY_GRAMS,
                'target_calories' => $plan->target_calories,
                'target_fiber' => $plan->target_fiber,
            ],
            'calculated' => $calculated,
            'daily_exchanges' => $plan->planExchanges->map(fn ($pe) => [
                'food_exchange_group_id' => $pe->food_exchange_group_id,
                'group_name' => $pe->exchangeGroup?->name,
                'daily_equivalents' => (float) $pe->daily_equivalents,
                'calories_per_eq' => (float) ($pe->exchangeGroup?->calories_per_eq ?? 0),
                'protein_per_eq' => (float) ($pe->exchangeGroup?->protein_per_eq ?? 0),
                'carbs_per_eq' => (float) ($pe->exchangeGroup?->carbs_per_eq ?? 0),
                'fat_per_eq' => (float) ($pe->exchangeGroup?->fat_per_eq ?? 0),
                'fiber_per_eq' => (float) ($pe->exchangeGroup?->fiber_per_eq ?? 0),
            ])->values()->all(),
            'meals' => $plan->meals->map(fn ($meal) => [
                'id' => $meal->id,
                'name' => $meal->name,
                'time' => $meal->time,
                'foods' => $meal->foods->map(fn ($f) => [
                    'id' => $f->id,
                    'food_id' => $f->food_id,
                    'option' => (int) ($f->option ?? 1),
                    'name' => $f->name,
                    'serving_size' => $f->serving_size,
                    'serving_unit' => $f->serving_unit,
                    'equivalents' => $f->equivalents,
                    'is_interchangeable' => (bool) $f->is_interchangeable,
                    'calories' => (float) $f->calories,
                    'protein' => (float) $f->protein,
                    'carbs' => (float) $f->carbs,
                    'fat' => (float) $f->fat,
                    'fiber' => (float) ($f->fiber ?? 0),
                ])->values()->all(),
                'exchanges' => $meal->exchanges->map(fn ($ex) => [
                    'food_exchange_group_id' => $ex->food_exchange_group_id,
                    'group_name' => $ex->exchangeGroup?->name,
                    'option' => (int) ($ex->option ?? 1),
                    'equivalents' => (float) $ex->equivalents,
                    'is_interchangeable' => (bool) $ex->is_interchangeable,
                ])->values()->all(),
            ])->values()->all(),
            'substitution_groups' => $plan->substitutionGroups->where('is_active', true)->map(fn ($sg) => [
                'id' => $sg->id,
                'name' => $sg->name,
                'nutrition_plan_meal_id' => $sg->nutrition_plan_meal_id,
                'food_exchange_group_id' => $sg->food_exchange_group_id,
                'equivalents' => (float) $sg->equivalents,
                'allow_combinations' => (bool) $sg->allow_combinations,
                'options' => $sg->options->where('is_active', true)->map(fn ($opt) => [
                    'id' => $opt->id,
                    'food_id' => $opt->food_id,
                    'food_name' => $opt->food?->name,
                    'is_combination' => (bool) $opt->is_combination,
                    'combination_label' => $opt->combination_label,
                    'combination_items' => $opt->combination_items,
                    'quantity' => $opt->quantity,
                    'unit' => $opt->unit,
                    'equivalents' => (float) $opt->equivalents,
                ])->values()->all(),
            ])->values()->all(),
            'exchange_definitions' => $exchangeDefinitionsSnapshot,
        ];
    }
}
