<?php

namespace Tests\Feature;

use App\Models\MealFood;
use App\Models\NutritionPlan;
use App\Models\NutritionPlanMeal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NutritionPlanWithOptionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $coach;
    protected User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coach = User::factory()->create([
            'role' => 'coach',
            'is_active' => true,
        ]);

        $this->client = User::factory()->create([
            'role' => 'client',
            'coach_id' => $this->coach->id,
            'is_active' => true,
        ]);
    }

    /**
     * Test 1: Crear plan de alimentación con Opción 1 y Opción 2 en los tiempos de comida.
     */
    public function test_coach_can_create_nutrition_plan_with_two_menu_options(): void
    {
        $mealsData = [
            [
                'name' => 'Desayuno',
                'time' => '08:00',
                'foods' => [
                    [
                        'name' => 'Huevos revueltos',
                        'serving_size' => '2',
                        'serving_unit' => 'pz',
                        'calories' => 156,
                        'protein' => 12.6,
                        'carbs' => 1.2,
                        'fat' => 10.8,
                    ],
                    [
                        'name' => 'Avena con leche',
                        'serving_size' => '1',
                        'serving_unit' => 'taza',
                        'calories' => 200,
                        'protein' => 7.0,
                        'carbs' => 34.0,
                        'fat' => 3.5,
                    ],
                ],
                'foods_option_2' => [
                    [
                        'name' => 'Tostadas francesas ligeras',
                        'serving_size' => '2',
                        'serving_unit' => 'rebanada',
                        'calories' => 165,
                        'protein' => 12.0,
                        'carbs' => 2.0,
                        'fat' => 10.2,
                    ],
                    [
                        'name' => 'Batido de proteína con plátano',
                        'serving_size' => '1',
                        'serving_unit' => 'vaso',
                        'calories' => 195,
                        'protein' => 8.0,
                        'carbs' => 33.0,
                        'fat' => 3.8,
                    ],
                ],
            ],
        ];

        $payload = [
            'client_id' => $this->client->id,
            'name' => 'Plan Definición con 2 Opciones',
            'objective' => 'definicion',
            'target_calories' => 1800,
            'total_protein' => 140,
            'total_carbs' => 160,
            'total_fat' => 50,
            'meals_data' => json_encode($mealsData),
        ];

        $response = $this->actingAs($this->coach)->post(route('admin.nutrition-plans.store'), $payload);

        $response->assertRedirect(route('admin.users.nutrition-plans', $this->client->id));
        $response->assertSessionHas('success');

        // Verificar que el plan se guardó en la base de datos
        $this->assertDatabaseHas('nutrition_plans', [
            'client_id' => $this->client->id,
            'coach_id' => $this->coach->id,
            'name' => 'Plan Definición con 2 Opciones',
        ]);

        $plan = NutritionPlan::where('client_id', $this->client->id)->firstOrFail();
        $this->assertCount(1, $plan->meals);

        $meal = $plan->meals->first();
        $this->assertEquals('Desayuno', $meal->name);

        // Verificar alimentos de Opción 1 (option = 1)
        $opt1Foods = $meal->foodsOption1;
        $this->assertCount(2, $opt1Foods);
        $this->assertEquals('Huevos revueltos', $opt1Foods[0]->name);
        $this->assertEquals(1, $opt1Foods[0]->option);
        $this->assertEquals('Avena con leche', $opt1Foods[1]->name);
        $this->assertEquals(1, $opt1Foods[1]->option);

        // Verificar alimentos de Opción 2 (option = 2)
        $opt2Foods = $meal->foodsOption2;
        $this->assertCount(2, $opt2Foods);
        $this->assertEquals('Tostadas francesas ligeras', $opt2Foods[0]->name);
        $this->assertEquals(2, $opt2Foods[0]->option);
        $this->assertEquals('Batido de proteína con plátano', $opt2Foods[1]->name);
        $this->assertEquals(2, $opt2Foods[1]->option);
    }

    /**
     * Test 2: Comprobación de regla de equivalencia con límite del 10% (dentro del rango permitido).
     */
    public function test_meal_compare_options_meets_rule_when_variation_is_within_10_percent(): void
    {
        $plan = NutritionPlan::create([
            'coach_id' => $this->coach->id,
            'client_id' => $this->client->id,
            'name' => 'Plan Test',
            'target_calories' => 2000,
        ]);

        $meal = $plan->meals()->create(['name' => 'Almuerzo']);

        // Opción 1: 500 kcal, 40g prot, 50g carb, 15g fat
        $meal->foods()->create([
            'fatsecret_food_id' => '1',
            'name' => 'Pechuga de pollo con arroz',
            'serving_size' => '1',
            'serving_unit' => 'porcion',
            'calories' => 500,
            'protein' => 40.0,
            'carbs' => 50.0,
            'fat' => 15.0,
            'option' => 1,
        ]);

        // Opción 2: 480 kcal (Δ 4%), 38g prot (Δ 5%), 47g carb (Δ 6%), 14.5g fat (Δ 3.3%) -> Todas <= 10%
        $meal->foods()->create([
            'fatsecret_food_id' => '2',
            'name' => 'Pescado blanco con quinoa',
            'serving_size' => '1',
            'serving_unit' => 'porcion',
            'calories' => 480,
            'protein' => 38.0,
            'carbs' => 47.0,
            'fat' => 14.5,
            'option' => 2,
        ]);

        $comparison = $meal->compareOptions();

        $this->assertTrue($comparison['has_option_2']);
        $this->assertTrue($comparison['meets_rule'], 'La comparación debe cumplir la regla del 10%');
        $this->assertEmpty($comparison['exceeded']);
        $this->assertLessThanOrEqual(10.0, $comparison['diff_calories']);
        $this->assertLessThanOrEqual(10.0, $comparison['diff_protein']);
        $this->assertLessThanOrEqual(10.0, $comparison['diff_carbs']);
        $this->assertLessThanOrEqual(10.0, $comparison['diff_fat']);
    }

    /**
     * Test 3: Comprobación de regla cuando supera el 10% de variación en macronutrientes.
     */
    public function test_meal_compare_options_detects_variation_exceeding_10_percent(): void
    {
        $plan = NutritionPlan::create([
            'coach_id' => $this->coach->id,
            'client_id' => $this->client->id,
            'name' => 'Plan Test Excedido',
            'target_calories' => 2000,
        ]);

        $meal = $plan->meals()->create(['name' => 'Cena']);

        // Opción 1: 400 kcal, 35g prot, 30g carb, 12g fat
        $meal->foods()->create([
            'fatsecret_food_id' => '10',
            'name' => 'Salmón con verduras',
            'serving_size' => '1',
            'serving_unit' => 'porcion',
            'calories' => 400,
            'protein' => 35.0,
            'carbs' => 30.0,
            'fat' => 12.0,
            'option' => 1,
        ]);

        // Opción 2: 600 kcal (Δ 33%), 20g prot (Δ 42%), 80g carb (Δ 62%), 22g fat (Δ 45%) -> Todas > 10%
        $meal->foods()->create([
            'fatsecret_food_id' => '11',
            'name' => 'Pasta boloñesa abundante',
            'serving_size' => '1',
            'serving_unit' => 'porcion',
            'calories' => 600,
            'protein' => 20.0,
            'carbs' => 80.0,
            'fat' => 22.0,
            'option' => 2,
        ]);

        $comparison = $meal->compareOptions();

        $this->assertTrue($comparison['has_option_2']);
        $this->assertFalse($comparison['meets_rule'], 'No debe cumplir la regla al superar el 10%');
        $this->assertCount(4, $comparison['exceeded']);
        $this->assertGreaterThan(10.0, $comparison['diff_calories']);
        $this->assertGreaterThan(10.0, $comparison['diff_protein']);
        $this->assertGreaterThan(10.0, $comparison['diff_carbs']);
        $this->assertGreaterThan(10.0, $comparison['diff_fat']);
    }

    /**
     * Test 4: La Opción 2 es completamente opcional.
     * Si no se cargan alimentos en la Opción 2, no debe alertar ni marcar error.
     */
    public function test_option_2_is_optional_and_passes_validation_when_not_provided(): void
    {
        $mealsData = [
            [
                'name' => 'Merienda',
                'time' => '17:00',
                'foods' => [
                    [
                        'name' => 'Yogurt Griego con Almendras',
                        'serving_size' => '1',
                        'serving_unit' => 'taza',
                        'calories' => 220,
                        'protein' => 18.0,
                        'carbs' => 10.0,
                        'fat' => 9.0,
                    ],
                ],
                'foods_option_2' => [], // Opción 2 vacía (opcional)
            ],
        ];

        $payload = [
            'client_id' => $this->client->id,
            'name' => 'Plan con Opción Única',
            'target_calories' => 1500,
            'meals_data' => json_encode($mealsData),
        ];

        $response = $this->actingAs($this->coach)->post(route('admin.nutrition-plans.store'), $payload);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $plan = NutritionPlan::where('name', 'Plan con Opción Única')->firstOrFail();
        $meal = $plan->meals->first();

        $this->assertCount(1, $meal->foodsOption1);
        $this->assertCount(0, $meal->foodsOption2);

        $comparison = $meal->compareOptions();
        $this->assertFalse($comparison['has_option_2'], 'No tiene Opción 2');
        $this->assertTrue($comparison['meets_rule'], 'Al ser opcional, cumple la regla');
        $this->assertEmpty($comparison['exceeded']);
    }

    /**
     * Test 5: Actualizar plan existente modificando ambas opciones.
     */
    public function test_coach_can_update_nutrition_plan_with_options(): void
    {
        $plan = NutritionPlan::create([
            'coach_id' => $this->coach->id,
            'client_id' => $this->client->id,
            'name' => 'Plan Original',
            'target_calories' => 2000,
        ]);

        $meal = $plan->meals()->create(['name' => 'Desayuno Original']);
        $meal->foods()->create([
            'name' => 'Alimento viejo',
            'serving_size' => '1',
            'serving_unit' => 'pz',
            'calories' => 100,
            'protein' => 5,
            'carbs' => 10,
            'fat' => 2,
            'option' => 1,
        ]);

        $updatedMealsData = [
            [
                'name' => 'Desayuno Modificado',
                'time' => '08:30',
                'foods' => [
                    [
                        'name' => 'Omelette de claras',
                        'serving_size' => '1',
                        'serving_unit' => 'porcion',
                        'calories' => 280,
                        'protein' => 22.0,
                        'carbs' => 30.0,
                        'fat' => 5.0,
                    ],
                ],
                'foods_option_2' => [
                    [
                        'name' => 'Batido de claras y avena',
                        'serving_size' => '1',
                        'serving_unit' => 'vaso',
                        'calories' => 275,
                        'protein' => 21.0,
                        'carbs' => 28.0,
                        'fat' => 4.8,
                    ],
                ],
            ],
        ];

        $payload = [
            'client_id' => $this->client->id,
            'name' => 'Plan Actualizado',
            'target_calories' => 1900,
            'save_as_new' => '0',
            'meals_data' => json_encode($updatedMealsData),
        ];

        $response = $this->actingAs($this->coach)->put(route('admin.nutrition-plans.update', $plan), $payload);
        $response->assertRedirect(route('admin.users.nutrition-plans', $this->client->id));
        $response->assertSessionHas('success');

        $plan->refresh();
        $this->assertEquals('Plan Actualizado', $plan->name);
        $this->assertCount(1, $plan->meals);

        $updatedMeal = $plan->meals->first();
        $this->assertEquals('Desayuno Modificado', $updatedMeal->name);
        $this->assertEquals('Omelette de claras', $updatedMeal->foodsOption1->first()->name);
        $this->assertEquals('Batido de claras y avena', $updatedMeal->foodsOption2->first()->name);

        $comparison = $updatedMeal->compareOptions();
        $this->assertTrue($comparison['meets_rule']);
    }

    /**
     * Test 6: Guardar como nuevo plan (save_as_new) conservando las 2 opciones asignadas a otro cliente.
     */
    public function test_coach_can_save_plan_as_new_copy_with_options_for_another_client(): void
    {
        $client2 = User::factory()->create([
            'role' => 'client',
            'coach_id' => $this->coach->id,
            'is_active' => true,
        ]);

        $originalPlan = NutritionPlan::create([
            'coach_id' => $this->coach->id,
            'client_id' => $this->client->id,
            'name' => 'Plan Base',
            'target_calories' => 2100,
        ]);

        $mealsData = [
            [
                'name' => 'Almuerzo Equilibrado',
                'time' => '14:00',
                'foods' => [
                    [
                        'name' => 'Carne asada con ensalada',
                        'serving_size' => '1',
                        'serving_unit' => 'porcion',
                        'calories' => 450,
                        'protein' => 38,
                        'carbs' => 15,
                        'fat' => 20,
                    ],
                ],
                'foods_option_2' => [
                    [
                        'name' => 'Pechuga a la plancha con ensalada y aguacate',
                        'serving_size' => '1',
                        'serving_unit' => 'porcion',
                        'calories' => 440,
                        'protein' => 39,
                        'carbs' => 14,
                        'fat' => 19,
                    ],
                ],
            ],
        ];

        $payload = [
            'client_id' => $client2->id,
            'name' => 'Copia para Cliente 2',
            'target_calories' => 2100,
            'save_as_new' => '1',
            'meals_data' => json_encode($mealsData),
        ];

        $response = $this->actingAs($this->coach)->put(route('admin.nutrition-plans.update', $originalPlan), $payload);
        $response->assertRedirect(route('admin.users.nutrition-plans', $client2->id));

        // El plan original se mantiene intacto
        $this->assertDatabaseHas('nutrition_plans', [
            'id' => $originalPlan->id,
            'name' => 'Plan Base',
            'client_id' => $this->client->id,
        ]);

        // Se creó el nuevo plan para client2
        $newPlan = NutritionPlan::where('client_id', $client2->id)->where('name', 'Copia para Cliente 2')->firstOrFail();
        $this->assertNotEquals($originalPlan->id, $newPlan->id);

        $newMeal = $newPlan->meals->first();
        $this->assertCount(1, $newMeal->foodsOption1);
        $this->assertCount(1, $newMeal->foodsOption2);
        $this->assertEquals('Carne asada con ensalada', $newMeal->foodsOption1->first()->name);
        $this->assertEquals('Pechuga a la plancha con ensalada y aguacate', $newMeal->foodsOption2->first()->name);
    }
}
