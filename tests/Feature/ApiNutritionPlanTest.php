<?php

namespace Tests\Feature;

use App\Models\NutritionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiNutritionPlanTest extends TestCase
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
     * Test 1: La app móvil puede crear un plan de alimentación con Opción 1 y Opción 2.
     */
    public function test_coach_or_user_can_create_nutrition_plan_with_two_options_via_api(): void
    {
        Sanctum::actingAs($this->coach);

        $payload = [
            'client_id' => $this->client->id,
            'name' => 'Plan Móvil con Opciones',
            'objective' => 'mantenimiento',
            'target_calories' => 2000,
            'meals' => [
                [
                    'name' => 'Desayuno',
                    'time' => '08:00',
                    'foods' => [
                        [
                            'name' => 'Omelette de 3 huevos',
                            'serving_size' => '1',
                            'serving_unit' => 'porcion',
                            'calories' => 240,
                            'protein' => 18,
                            'carbs' => 2,
                            'fat' => 16,
                        ],
                        [
                            'name' => 'Pan integral tostado',
                            'serving_size' => '2',
                            'serving_unit' => 'rebanada',
                            'calories' => 140,
                            'protein' => 6,
                            'carbs' => 26,
                            'fat' => 2,
                        ],
                    ],
                    'foods_option_2' => [
                        [
                            'name' => 'Bowl de Avena con Proteína y Nueces',
                            'serving_size' => '1',
                            'serving_unit' => 'taza',
                            'calories' => 370,
                            'protein' => 23,
                            'carbs' => 27,
                            'fat' => 17,
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->postJson('/api/nutrition-plans', $payload);

        $response->assertStatus(201);
        $response->assertJsonPath('name', 'Plan Móvil con Opciones');
        $response->assertJsonPath('meals.0.name', 'Desayuno');
        $response->assertJsonPath('meals.0.has_option_2', true);
        $response->assertJsonPath('meals.0.meets_rule', true);
        $response->assertJsonCount(2, 'meals.0.foods_option_1');
        $response->assertJsonCount(1, 'meals.0.foods_option_2');

        // Verificar en BD que los alimentos se guardaron con option = 1 y option = 2
        $plan = NutritionPlan::where('name', 'Plan Móvil con Opciones')->firstOrFail();
        $meal = $plan->meals->first();
        $this->assertEquals(2, $meal->foodsOption1->count());
        $this->assertEquals(1, $meal->foodsOption2->count());
        $this->assertEquals(1, $meal->foodsOption1[0]->option);
        $this->assertEquals(2, $meal->foodsOption2[0]->option);
    }

    /**
     * Test 2: La app móvil puede consultar el plan de alimentación activo del cliente (GET /api/nutrition-plans/active).
     */
    public function test_client_can_fetch_active_nutrition_plan_with_options_via_api(): void
    {
        $plan = NutritionPlan::create([
            'coach_id' => $this->coach->id,
            'client_id' => $this->client->id,
            'name' => 'Plan Activo en App Móvil',
            'target_calories' => 1800,
            'total_calories' => 1800,
        ]);

        $meal = $plan->meals()->create([
            'name' => 'Almuerzo',
            'time' => '14:00',
        ]);

        // Opción 1
        $meal->foods()->create([
            'name' => 'Pechuga a la plancha con arroz',
            'serving_size' => '1',
            'serving_unit' => 'porcion',
            'calories' => 500,
            'protein' => 42,
            'carbs' => 55,
            'fat' => 11,
            'option' => 1,
        ]);

        // Opción 2
        $meal->foods()->create([
            'name' => 'Salmón con quinoa',
            'serving_size' => '1',
            'serving_unit' => 'porcion',
            'calories' => 490,
            'protein' => 40,
            'carbs' => 52,
            'fat' => 12,
            'option' => 2,
        ]);

        Sanctum::actingAs($this->client);

        $response = $this->getJson('/api/nutrition-plans/active');

        $response->assertStatus(200);
        $response->assertJsonPath('name', 'Plan Activo en App Móvil');
        $response->assertJsonPath('meals.0.name', 'Almuerzo');
        $response->assertJsonPath('meals.0.has_option_2', true);
        $response->assertJsonPath('meals.0.meets_rule', true);

        // Estructura lista para UI móvil
        $response->assertJsonStructure([
            'id',
            'name',
            'target_calories',
            'meals' => [
                '*' => [
                    'id',
                    'name',
                    'time',
                    'has_option_2',
                    'meets_rule',
                    'comparison' => [
                        'threshold',
                        'diff_calories',
                        'diff_protein',
                        'diff_carbs',
                        'diff_fat',
                        'option_1',
                        'option_2',
                    ],
                    'totals_option_1',
                    'totals_option_2',
                    'foods_option_1',
                    'foods_option_2',
                ],
            ],
        ]);
    }

    /**
     * Test 3: La app móvil puede consultar un plan por su ID (GET /api/nutrition-plans/{id}).
     */
    public function test_client_can_consult_plan_by_id_via_api(): void
    {
        $plan = NutritionPlan::create([
            'coach_id' => $this->coach->id,
            'client_id' => $this->client->id,
            'name' => 'Plan Específico',
            'target_calories' => 2200,
        ]);

        $meal = $plan->meals()->create(['name' => 'Cena']);
        $meal->foods()->create([
            'name' => 'Ensalada César con Pollo',
            'serving_size' => '1',
            'serving_unit' => 'porcion',
            'calories' => 380,
            'protein' => 32,
            'carbs' => 12,
            'fat' => 18,
            'option' => 1,
        ]);

        Sanctum::actingAs($this->client);

        $response = $this->getJson("/api/nutrition-plans/{$plan->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('id', $plan->id);
        $response->assertJsonPath('name', 'Plan Específico');
        $response->assertJsonPath('meals.0.name', 'Cena');
        $response->assertJsonPath('meals.0.has_option_2', false);
        $response->assertJsonPath('meals.0.meets_rule', true);
    }

    /**
     * Test 4: La app móvil puede actualizar un plan agregando o modificando opciones (PUT /api/nutrition-plans/{id}).
     */
    public function test_coach_can_update_plan_with_options_via_api(): void
    {
        Sanctum::actingAs($this->coach);

        $plan = NutritionPlan::create([
            'coach_id' => $this->coach->id,
            'client_id' => $this->client->id,
            'name' => 'Plan Inicial',
            'target_calories' => 1900,
        ]);

        $updatePayload = [
            'client_id' => $this->client->id,
            'name' => 'Plan Actualizado con Alternativa',
            'target_calories' => 1950,
            'meals' => [
                [
                    'name' => 'Merienda',
                    'time' => '17:00',
                    'foods' => [
                        [
                            'name' => 'Yogurt con frutos secos',
                            'serving_size' => '1',
                            'serving_unit' => 'taza',
                            'calories' => 250,
                            'protein' => 15,
                            'carbs' => 20,
                            'fat' => 10,
                        ],
                    ],
                    'foods_option_2' => [
                        [
                            'name' => 'Batido de proteína con almendras',
                            'serving_size' => '1',
                            'serving_unit' => 'vaso',
                            'calories' => 245,
                            'protein' => 16,
                            'carbs' => 19,
                            'fat' => 9.5,
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->putJson("/api/nutrition-plans/{$plan->id}", $updatePayload);

        $response->assertStatus(200);
        $response->assertJsonPath('name', 'Plan Actualizado con Alternativa');
        $response->assertJsonPath('meals.0.name', 'Merienda');
        $response->assertJsonPath('meals.0.has_option_2', true);
        $response->assertJsonPath('meals.0.meets_rule', true);
    }

    /**
     * Test 5: Endpoint preview de comparación de opciones en tiempo real (POST /api/nutrition-plans/compare-options).
     */
    public function test_mobile_app_can_preview_option_comparison_in_real_time(): void
    {
        Sanctum::actingAs($this->coach);

        $payload = [
            'foods_option_1' => [
                [
                    'name' => 'Pollo a la plancha',
                    'calories' => 300,
                    'protein' => 35,
                    'carbs' => 10,
                    'fat' => 8,
                ],
            ],
            'foods_option_2' => [
                [
                    'name' => 'Atún al natural',
                    'calories' => 290,
                    'protein' => 34,
                    'carbs' => 10,
                    'fat' => 7.5,
                ],
            ],
        ];

        $response = $this->postJson('/api/nutrition-plans/compare-options', $payload);

        $response->assertStatus(200);
        $response->assertJsonPath('has_option_2', true);
        $response->assertJsonPath('meets_rule', true);
        $this->assertEquals(10.0, (float) $response->json('threshold'));
        $this->assertLessThanOrEqual(10.0, $response->json('diff_calories'));
        $this->assertLessThanOrEqual(10.0, $response->json('diff_protein'));
    }

    /**
     * Test 6: La Opción 2 es opcional al crear desde la app móvil.
     */
    public function test_mobile_app_can_create_single_option_plan(): void
    {
        Sanctum::actingAs($this->coach);

        $payload = [
            'client_id' => $this->client->id,
            'name' => 'Plan de 1 Sola Opción',
            'meals' => [
                [
                    'name' => 'Desayuno Sencillo',
                    'foods' => [
                        [
                            'name' => 'Huevos cocidos',
                            'serving_size' => '2',
                            'serving_unit' => 'pz',
                            'calories' => 140,
                            'protein' => 12,
                            'carbs' => 1,
                            'fat' => 10,
                        ],
                    ],
                    // Sin foods_option_2
                ],
            ],
        ];

        $response = $this->postJson('/api/nutrition-plans', $payload);

        $response->assertStatus(201);
        $response->assertJsonPath('meals.0.has_option_2', false);
        $response->assertJsonPath('meals.0.meets_rule', true);
        $response->assertJsonCount(1, 'meals.0.foods_option_1');
        $response->assertJsonCount(0, 'meals.0.foods_option_2');
    }
}
