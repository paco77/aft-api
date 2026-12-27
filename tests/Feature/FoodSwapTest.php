<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\FoodExchangeGroup;
use App\Models\MealFood;
use App\Models\NutritionPlan;
use App\Models\NutritionPlanMeal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FoodSwapTest extends TestCase
{
    use RefreshDatabase;

    private function seedSampleData(): array
    {
        $coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $client = User::factory()->create(['role' => 'cliente', 'coach_id' => $coach->id, 'is_active' => true]);
        $otherClient = User::factory()->create(['role' => 'cliente', 'coach_id' => $coach->id, 'is_active' => true]);

        $cerealsGroup = FoodExchangeGroup::create([
            'name' => 'Cereales',
            'short_name' => 'Cereales',
            'slug' => 'cereales',
            'calories_per_eq' => 70,
            'protein_per_eq' => 2,
            'carbs_per_eq' => 15,
            'fat_per_eq' => 0,
            'fiber_per_eq' => 2,
            'color' => '#d97706',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $cat = FoodCategory::create(['name' => 'Carbohidratos', 'slug' => 'carbohidratos']);

        $arroz = Food::create([
            'food_category_id' => $cat->id,
            'food_exchange_group_id' => $cerealsGroup->id,
            'subcategory' => 'Cereales y tubérculos',
            'name' => 'Arroz blanco',
            'state' => 'Cocido',
            'portion_type' => '100 g',
            'base_quantity' => 100,
            'base_unit' => 'g',
            'gram_weight' => 100,
            'edible_weight' => 100,
            'calories' => 130,
            'protein' => 2.7,
            'carbs' => 28.2,
            'fat' => 0.3,
            'fiber' => 0.4,
            'grams_per_equivalent' => 53.2,
            'is_active' => true,
        ]);

        $papa = Food::create([
            'food_category_id' => $cat->id,
            'food_exchange_group_id' => $cerealsGroup->id,
            'subcategory' => 'Cereales y tubérculos',
            'name' => 'Papa',
            'state' => 'Cocida',
            'portion_type' => '100 g',
            'base_quantity' => 100,
            'base_unit' => 'g',
            'gram_weight' => 100,
            'edible_weight' => 100,
            'calories' => 87,
            'protein' => 1.9,
            'carbs' => 20.0,
            'fat' => 0.1,
            'fiber' => 1.8,
            'grams_per_equivalent' => 75.0,
            'is_active' => true,
        ]);

        $camote = Food::create([
            'food_category_id' => $cat->id,
            'food_exchange_group_id' => $cerealsGroup->id,
            'subcategory' => 'Cereales y tubérculos',
            'name' => 'Camote',
            'state' => 'Cocido',
            'portion_type' => '100 g',
            'base_quantity' => 100,
            'base_unit' => 'g',
            'gram_weight' => 100,
            'edible_weight' => 100,
            'calories' => 90,
            'protein' => 2.0,
            'carbs' => 20.7,
            'fat' => 0.2,
            'fiber' => 3.3,
            'grams_per_equivalent' => 72.5,
            'is_active' => true,
        ]);

        $plan = NutritionPlan::create([
            'coach_id' => $coach->id,
            'client_id' => $client->id,
            'name' => 'Plan Prueba Intercambio',
            'objective' => 'mantenimiento',
            'weight' => 75,
            'height' => 175,
            'age' => 28,
            'gender' => 'male',
            'activity_level' => 'moderado',
            'tdee' => 2400,
            'target_calories' => 2400,
            'total_calories' => 130,
            'total_protein' => 2.7,
            'total_carbs' => 28.2,
            'total_fat' => 0.3,
            'is_active' => true,
        ]);

        $meal = NutritionPlanMeal::create([
            'nutrition_plan_id' => $plan->id,
            'name' => 'Comida',
            'time' => '14:00:00',
            'order' => 1,
        ]);

        $mealFood = MealFood::create([
            'nutrition_plan_meal_id' => $meal->id,
            'option' => 1,
            'food_id' => $arroz->id,
            'food_exchange_group_id' => $cerealsGroup->id,
            'name' => 'Arroz blanco (Cocido)',
            'serving_size' => 100,
            'serving_unit' => 'g',
            'calories' => 130,
            'protein' => 2.7,
            'carbs' => 28.2,
            'fat' => 0.3,
            'fiber' => 0.4,
        ]);

        return compact('coach', 'client', 'otherClient', 'plan', 'meal', 'mealFood', 'arroz', 'papa', 'camote');
    }

    public function test_coach_can_get_auto_adjusted_carb_swap_suggestions_and_apply_swap(): void
    {
        $data = $this->seedSampleData();

        $this->actingAs($data['coach']);

        // 1. Verificar botón en detalle y vista paciente
        $this->get(route('admin.nutrition-plans.show', $data['plan']))
            ->assertOk()
            ->assertSee('Intercambiar alimento');

        $this->get(route('admin.nutrition-plans.patient-preview', $data['plan']))
            ->assertOk()
            ->assertSee('Intercambiar alimento');

        // 2. Consultar sugerencias (Arroz blanco 28.2g carbs -> Papa 141.0g, Camote 136.2g)
        $res = $this->getJson(route('admin.nutrition-plans.meal-foods.swap-suggestions', [
            'nutrition_plan' => $data['plan']->id,
            'mealFood' => $data['mealFood']->id,
        ]));

        $res->assertOk()
            ->assertJsonPath('match_by', 'carbs')
            ->assertJsonPath('target_value', 28.2);

        $suggestions = collect($res->json('suggestions'));
        $papaSug = $suggestions->firstWhere('food_id', $data['papa']->id);
        $camoteSug = $suggestions->firstWhere('food_id', $data['camote']->id);

        $this->assertNotNull($papaSug);
        $this->assertEquals(141.0, $papaSug['adjusted_grams']);
        $this->assertEquals(28.2, $papaSug['carbs']);

        $this->assertNotNull($camoteSug);
        $this->assertEquals(136.2, $camoteSug['adjusted_grams']);
        $this->assertEquals(28.2, $camoteSug['carbs']);

        // 3. Aplicar intercambio a Papa cocida
        $swapRes = $this->postJson(route('admin.nutrition-plans.meal-foods.swap', [
            'nutrition_plan' => $data['plan']->id,
            'mealFood' => $data['mealFood']->id,
        ]), [
            'replacement_food_id' => $data['papa']->id,
            'match_by' => 'auto',
        ]);

        $swapRes->assertOk();

        $data['mealFood']->refresh();
        $data['plan']->refresh();

        $this->assertSame($data['papa']->id, $data['mealFood']->food_id);
        $this->assertEquals(141.0, (float) $data['mealFood']->serving_size);
        $this->assertEquals(28.2, (float) $data['mealFood']->carbs);
        $this->assertEquals(122.7, (float) $data['mealFood']->calories);
        $this->assertEquals(122.7, (float) $data['plan']->total_calories);
    }

    public function test_client_api_can_swap_own_plan_food_and_blocks_other_clients(): void
    {
        $data = $this->seedSampleData();

        // Cliente no autorizado -> 403
        Sanctum::actingAs($data['otherClient']);
        $this->getJson("/api/nutrition-plans/{$data['plan']->id}/meal-foods/{$data['mealFood']->id}/swap-suggestions")
            ->assertForbidden();

        // Cliente dueño del plan -> 200 sugerencias + 200 intercambio
        Sanctum::actingAs($data['client']);
        $this->getJson("/api/nutrition-plans/{$data['plan']->id}/meal-foods/{$data['mealFood']->id}/swap-suggestions")
            ->assertOk()
            ->assertJsonPath('match_by', 'carbs');

        $this->postJson("/api/nutrition-plans/{$data['plan']->id}/meal-foods/{$data['mealFood']->id}/swap", [
            'replacement_food_id' => $data['camote']->id,
            'match_by' => 'carbs',
        ])->assertOk();

        $data['mealFood']->refresh();
        $this->assertSame($data['camote']->id, $data['mealFood']->food_id);
        $this->assertEquals(136.2, (float) $data['mealFood']->serving_size);
        $this->assertEquals(28.2, (float) $data['mealFood']->carbs);
    }

    public function test_coach_can_auto_generate_equivalent_option_2_and_regenerate_fresh_choice(): void
    {
        $data = $this->seedSampleData();
        $this->actingAs($data['coach']);

        $opt1 = [
            [
                'food_id' => $data['arroz']->id,
                'name' => 'Arroz blanco (Cocido)',
                'serving_size' => '100',
                'serving_unit' => 'g',
                'calories' => 130,
                'protein' => 2.7,
                'carbs' => 28.2,
                'fat' => 0.3,
            ],
        ];

        // 1. Primera generación automática -> elige equivalente (Camote o Papa) con 28.2g carbs exactos
        $res1 = $this->postJson(route('admin.nutrition-plans.generate-option-2'), [
            'foods' => $opt1,
        ])->assertOk();

        $res1->assertJsonPath('swapped_count', 1);
        $first = $res1->json('foods_option_2.0');
        $this->assertNotEquals('Arroz blanco (Cocido)', $first['name']);
        $this->assertEquals(28.2, (float) $first['carbs']);

        // 2. Regenerar excluyendo la primera elección -> elige el otro alimento equivalente
        $res2 = $this->postJson(route('admin.nutrition-plans.generate-option-2'), [
            'foods' => $opt1,
            'exclude_names' => [$first['name']],
        ])->assertOk();

        $second = $res2->json('foods_option_2.0');
        $this->assertNotEquals($first['name'], $second['name']);
        $this->assertEquals(28.2, (float) $second['carbs']);
    }
}
