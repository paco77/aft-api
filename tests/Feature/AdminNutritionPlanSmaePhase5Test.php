<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\FoodExchangeGroup;
use App\Models\NutritionPlan;
use App\Models\NutritionSubstitutionGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNutritionPlanSmaePhase5Test extends TestCase
{
    use RefreshDatabase;

    public function test_coach_can_manage_substitutions_publish_versions_and_view_patient_preview(): void
    {
        $coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $otherCoach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $client = User::factory()->create(['role' => 'client', 'coach_id' => $coach->id, 'is_active' => true]);

        $cat = FoodCategory::create(['name' => 'Carbohidratos', 'slug' => 'carbohidratos']);
        $groupCereales = FoodExchangeGroup::create([
            'name' => 'Cereales sin grasa', 'slug' => 'cereales-sin-grasa', 'short_name' => 'Cereales s/g',
            'calories_per_eq' => 70, 'protein_per_eq' => 2, 'carbs_per_eq' => 15, 'fat_per_eq' => 0, 'fiber_per_eq' => 1.5,
        ]);

        $tortilla = Food::create([
            'food_category_id' => $cat->id,
            'food_exchange_group_id' => $groupCereales->id,
            'name' => 'Tortilla de maíz',
            'state' => 'Listo para consumo',
            'portion_type' => '1 pieza',
            'base_quantity' => 1, 'base_unit' => 'pz', 'gram_weight' => 30, 'edible_weight' => 30,
            'calories' => 64, 'protein' => 1.7, 'carbs' => 13.6, 'fat' => 0.8, 'fiber' => 1.5,
            'grams_per_equivalent' => 30, 'is_active' => true,
        ]);
        $arroz = Food::create([
            'food_category_id' => $cat->id,
            'food_exchange_group_id' => $groupCereales->id,
            'name' => 'Arroz cocido',
            'state' => 'Cocido',
            'portion_type' => '100 g',
            'base_quantity' => 100, 'base_unit' => 'g', 'gram_weight' => 100, 'edible_weight' => 100,
            'calories' => 130, 'protein' => 2.7, 'carbs' => 28, 'fat' => 0.3, 'fiber' => 0.4,
            'grams_per_equivalent' => 47, 'is_active' => true,
        ]);

        $plan = NutritionPlan::create([
            'coach_id' => $coach->id,
            'client_id' => $client->id,
            'name' => 'Plan Completo SMAE',
            'modality' => NutritionPlan::MODALITY_EQUIVALENTS,
            'status' => NutritionPlan::STATUS_DRAFT,
            'target_calories' => 1800,
        ]);
        $meal = $plan->meals()->create(['name' => 'Comida', 'time' => '14:00:00']);

        // 1. Crear grupo de sustitución
        $this->actingAs($coach)
            ->post(route('admin.nutrition-plans.substitutions.groups.store', $plan), [
                'name' => 'Cereales comida (2 eq)',
                'nutrition_plan_meal_id' => $meal->id,
                'food_exchange_group_id' => $groupCereales->id,
                'equivalents' => 2,
                'allow_combinations' => 1,
                'restrictions' => 'Sin gluten',
            ])
            ->assertRedirect();

        $subGroup = NutritionSubstitutionGroup::where('nutrition_plan_id', $plan->id)->firstOrFail();

        // 2. Autorizar opción individual (calcula gramos automáticamente: 2 * 30 = 60g)
        $this->actingAs($coach)
            ->post(route('admin.nutrition-plans.substitutions.options.store', [$plan, $subGroup]), [
                'is_combination' => 0,
                'food_id' => $tortilla->id,
                'equivalents' => 2,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('nutrition_substitution_options', [
            'nutrition_substitution_group_id' => $subGroup->id,
            'food_id' => $tortilla->id,
            'quantity' => 60.0,
        ]);

        // 3. Autorizar combinación de 2 alimentos
        $this->actingAs($coach)
            ->post(route('admin.nutrition-plans.substitutions.options.store', [$plan, $subGroup]), [
                'is_combination' => 1,
                'combination_label' => '1 eq Tortilla + 1 eq Arroz',
                'equivalents' => 2,
                'combo_food_ids' => [$tortilla->id, $arroz->id],
                'combo_quantities' => [30, 47],
            ])
            ->assertRedirect();

        $this->assertEquals(2, $subGroup->options()->count());

        // 4. Publicación explícita genera v1 inmutable
        $this->actingAs($coach)
            ->post(route('admin.nutrition-plans.publish', $plan), [
                'change_notes' => 'Versión aprobada por nutriólogo',
            ])
            ->assertRedirect();

        $plan->refresh();
        $this->assertEquals(NutritionPlan::STATUS_PUBLISHED, $plan->status);
        $this->assertEquals(1, $plan->current_version);
        $this->assertEquals(1, $plan->versions()->count());

        // 5. Todas las pantallas renderizan 200 OK
        $this->actingAs($coach)->get(route('admin.nutrition-plans.substitutions', $plan))->assertOk()->assertSee('Tortilla de maíz');
        $this->actingAs($coach)->get(route('admin.nutrition-plans.versions', $plan))->assertOk()->assertSee('Versión aprobada por nutriólogo');
        $this->actingAs($coach)->get(route('admin.nutrition-plans.patient-preview', $plan))->assertOk()->assertSee('1 eq Tortilla + 1 eq Arroz');

        // 6. Otro coach no puede acceder
        $this->actingAs($otherCoach)->get(route('admin.nutrition-plans.substitutions', $plan))->assertForbidden();
        $this->actingAs($otherCoach)->get(route('admin.nutrition-plans.versions', $plan))->assertForbidden();
        $this->actingAs($otherCoach)->get(route('admin.nutrition-plans.patient-preview', $plan))->assertForbidden();
    }
}
