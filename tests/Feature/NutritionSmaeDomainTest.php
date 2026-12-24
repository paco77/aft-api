<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\FoodExchangeDefinition;
use App\Models\FoodExchangeGroup;
use App\Models\MealFood;
use App\Models\NutritionMealExchange;
use App\Models\NutritionPlan;
use App\Models\NutritionPlanExchange;
use App\Models\NutritionPlanMeal;
use App\Models\User;
use App\Policies\NutritionPlanPolicy;
use App\Services\Nutrition\ExchangeCalculator;
use App\Services\Nutrition\ExchangeDistributor;
use App\Services\Nutrition\NutritionCalculator;
use App\Services\Nutrition\NutritionPlanPublisher;
use App\Services\Nutrition\SubstitutionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class NutritionSmaeDomainTest extends TestCase
{
    use RefreshDatabase;

    protected ExchangeCalculator $exchangeCalculator;
    protected NutritionCalculator $nutritionCalculator;
    protected ExchangeDistributor $exchangeDistributor;
    protected SubstitutionService $substitutionService;
    protected NutritionPlanPublisher $planPublisher;

    protected FoodCategory $catCarbs;
    protected FoodCategory $catProtein;
    protected FoodCategory $catFruit;

    protected FoodExchangeGroup $groupCereales;
    protected FoodExchangeGroup $groupAoaBajo;
    protected FoodExchangeGroup $groupFrutas;
    protected FoodExchangeGroup $groupVerduras;
    protected FoodExchangeGroup $groupGrasas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->exchangeCalculator = app(ExchangeCalculator::class);
        $this->nutritionCalculator = app(NutritionCalculator::class);
        $this->exchangeDistributor = app(ExchangeDistributor::class);
        $this->substitutionService = app(SubstitutionService::class);
        $this->planPublisher = app(NutritionPlanPublisher::class);

        $this->catCarbs = FoodCategory::create(['name' => 'Carbohidratos', 'slug' => 'carbohidratos']);
        $this->catProtein = FoodCategory::create(['name' => 'Proteínas', 'slug' => 'proteinas']);
        $this->catFruit = FoodCategory::create(['name' => 'Frutas', 'slug' => 'frutas']);

        $this->groupVerduras = FoodExchangeGroup::create([
            'name' => 'Verduras', 'slug' => 'verduras', 'short_name' => 'Verduras',
            'calories_per_eq' => 25, 'protein_per_eq' => 2, 'carbs_per_eq' => 4, 'fat_per_eq' => 0, 'fiber_per_eq' => 2,
        ]);
        $this->groupFrutas = FoodExchangeGroup::create([
            'name' => 'Frutas', 'slug' => 'frutas', 'short_name' => 'Frutas',
            'calories_per_eq' => 60, 'protein_per_eq' => 0, 'carbs_per_eq' => 15, 'fat_per_eq' => 0, 'fiber_per_eq' => 2,
        ]);
        $this->groupCereales = FoodExchangeGroup::create([
            'name' => 'Cereales sin grasa', 'slug' => 'cereales-sin-grasa', 'short_name' => 'Cereales s/g',
            'calories_per_eq' => 70, 'protein_per_eq' => 2, 'carbs_per_eq' => 15, 'fat_per_eq' => 0, 'fiber_per_eq' => 1.5,
        ]);
        $this->groupAoaBajo = FoodExchangeGroup::create([
            'name' => 'AOA bajo en grasa', 'slug' => 'aoa-bajo', 'short_name' => 'AOA Bajo',
            'calories_per_eq' => 55, 'protein_per_eq' => 7, 'carbs_per_eq' => 0, 'fat_per_eq' => 3, 'fiber_per_eq' => 0,
        ]);
        $this->groupGrasas = FoodExchangeGroup::create([
            'name' => 'Grasas sin proteína', 'slug' => 'grasas-sin-proteina', 'short_name' => 'Grasas s/p',
            'calories_per_eq' => 45, 'protein_per_eq' => 0, 'carbs_per_eq' => 0, 'fat_per_eq' => 5, 'fiber_per_eq' => 0,
        ]);
    }

    protected function makeUser(string $role, ?int $coachId = null): User
    {
        return User::factory()->create([
            'role' => $role,
            'coach_id' => $coachId,
            'is_active' => true,
        ]);
    }

    protected function makeFood(array $overrides = []): Food
    {
        $food = Food::create(array_merge([
            'food_category_id' => $this->catCarbs->id,
            'food_exchange_group_id' => $this->groupCereales->id,
            'name' => 'Arroz cocido',
            'state' => 'Cocido',
            'portion_type' => '100 g',
            'base_quantity' => 100,
            'base_unit' => 'g',
            'gram_weight' => 100,
            'edible_weight' => 100,
            'calories' => 130,
            'protein' => 2.7,
            'carbs' => 28.0,
            'fat' => 0.3,
            'fiber' => 0.4,
            'grams_per_equivalent' => 50,
            'equivalents_per_portion' => 2.0,
            'is_active' => true,
        ], $overrides));

        if ($food->food_exchange_group_id && $food->grams_per_equivalent) {
            FoodExchangeDefinition::create([
                'food_id' => $food->id,
                'food_exchange_group_id' => $food->food_exchange_group_id,
                'grams_per_equivalent' => $food->grams_per_equivalent,
                'household_measure' => $food->portion_type,
                'version' => 1,
                'is_current' => true,
                'effective_from' => now(),
            ]);
        }

        return $food;
    }

    public function test_grams_to_equivalents_and_equivalents_to_grams_with_fractions(): void
    {
        $arroz = $this->makeFood(['name' => 'Arroz cocido', 'grams_per_equivalent' => 50]);

        // 0.25, 0.5, 0.75, 1, 1.5, 2 equivalentes
        $this->assertEquals(0.25, $this->exchangeCalculator->foodToEquivalents($arroz, 12.5));
        $this->assertEquals(0.5, $this->exchangeCalculator->foodToEquivalents($arroz, 25));
        $this->assertEquals(0.75, $this->exchangeCalculator->foodToEquivalents($arroz, 37.5));
        $this->assertEquals(1.0, $this->exchangeCalculator->foodToEquivalents($arroz, 50));
        $this->assertEquals(1.5, $this->exchangeCalculator->foodToEquivalents($arroz, 75));
        $this->assertEquals(2.0, $this->exchangeCalculator->foodToEquivalents($arroz, 100));

        $this->assertEquals(12.5, $this->exchangeCalculator->equivalentsToFoodGrams($arroz, 0.25));
        $this->assertEquals(75.0, $this->exchangeCalculator->equivalentsToFoodGrams($arroz, 1.5));
        $this->assertEquals(100.0, $this->exchangeCalculator->equivalentsToFoodGrams($arroz, 2.0));

        // Cálculo proporcional de macros por equivalentes (1.5 eq = 75g de 100g)
        $nutrients = $this->exchangeCalculator->calculateFoodNutrientsByEquivalents($arroz, 1.5);
        $this->assertEquals(75.0, $nutrients['grams']);
        $this->assertEquals(97.5, $nutrients['calories']);
        $this->assertEquals(21.0, $nutrients['carbs']);
    }

    public function test_nutrition_calculator_for_equivalents_plan_and_targets_compliance(): void
    {
        $coach = $this->makeUser('coach');
        $client = $this->makeUser('client', $coach->id);

        $plan = NutritionPlan::create([
            'coach_id' => $coach->id,
            'client_id' => $client->id,
            'name' => 'Plan Equivalentes SMAE',
            'modality' => NutritionPlan::MODALITY_EQUIVALENTS,
            'status' => NutritionPlan::STATUS_DRAFT,
            'target_calories' => 500,
            'total_protein' => 25,
            'total_carbs' => 60,
            'total_fat' => 15,
            'target_fiber' => 10,
        ]);

        $desayuno = $plan->meals()->create(['name' => 'Desayuno', 'time' => '08:00:00']);
        $comida = $plan->meals()->create(['name' => 'Comida', 'time' => '14:00:00']);

        // Desayuno: 1 Fruta (60 kcal, 0P, 15C, 0G, 2F) + 2 Cereales s/g (140 kcal, 4P, 30C, 0G, 3F)
        NutritionMealExchange::create([
            'nutrition_plan_meal_id' => $desayuno->id,
            'food_exchange_group_id' => $this->groupFrutas->id,
            'option' => 1, 'equivalents' => 1.0,
        ]);
        NutritionMealExchange::create([
            'nutrition_plan_meal_id' => $desayuno->id,
            'food_exchange_group_id' => $this->groupCereales->id,
            'option' => 1, 'equivalents' => 2.0,
        ]);

        // Comida: 3 AOA Bajo (165 kcal, 21P, 0C, 9G, 0F) + 1.5 Grasas s/p (67.5 kcal, 0P, 0C, 7.5G, 0F)
        NutritionMealExchange::create([
            'nutrition_plan_meal_id' => $comida->id,
            'food_exchange_group_id' => $this->groupAoaBajo->id,
            'option' => 1, 'equivalents' => 3.0,
        ]);
        NutritionMealExchange::create([
            'nutrition_plan_meal_id' => $comida->id,
            'food_exchange_group_id' => $this->groupGrasas->id,
            'option' => 1, 'equivalents' => 1.5,
        ]);

        $result = $this->nutritionCalculator->calculatePlan($plan);

        // Total esperado: 60+140+165+67.5 = 432.5 kcal | P: 25 | C: 45 | G: 16.5 | Fibra: 5 | Eq: 7.5
        $this->assertEquals(432.5, $result['totals']['calories']);
        $this->assertEquals(25.0, $result['totals']['protein']);
        $this->assertEquals(45.0, $result['totals']['carbs']);
        $this->assertEquals(16.5, $result['totals']['fat']);
        $this->assertEquals(5.0, $result['totals']['fiber']);
        $this->assertEquals(7.5, $result['totals']['total_equivalents']);

        // Diferencias y cumplimiento
        $this->assertEquals(-67.5, $result['differences']['calories']);
        $this->assertEquals(100.0, $result['compliance_pct']['protein']);
        $this->assertEquals(86.5, $result['compliance_pct']['calories']);
        $this->assertCount(2, $result['meals']);
    }

    public function test_combined_plan_calculates_fixed_foods_and_exchanges_without_double_counting(): void
    {
        $coach = $this->makeUser('coach');
        $client = $this->makeUser('client', $coach->id);

        $plan = NutritionPlan::create([
            'coach_id' => $coach->id,
            'client_id' => $client->id,
            'name' => 'Plan Combinado',
            'modality' => NutritionPlan::MODALITY_COMBINED,
            'status' => NutritionPlan::STATUS_DRAFT,
            'target_calories' => 400,
        ]);

        $desayuno = $plan->meals()->create(['name' => 'Desayuno']);

        // Alimento fijo: Avena 40g (150 kcal, 5P, 27C, 3G, 4F)
        $avena = $this->makeFood([
            'name' => 'Avena', 'calories' => 150, 'protein' => 5, 'carbs' => 27, 'fat' => 3, 'fiber' => 4,
        ]);
        MealFood::create([
            'nutrition_plan_meal_id' => $desayuno->id,
            'option' => 1,
            'food_id' => $avena->id,
            'food_exchange_group_id' => $this->groupCereales->id,
            'name' => 'Avena',
            'serving_size' => '40',
            'serving_unit' => 'g',
            'is_interchangeable' => false,
            'calories' => 150, 'protein' => 5, 'carbs' => 27, 'fat' => 3, 'fiber' => 4,
        ]);

        // Equivalentes intercambiables en el mismo desayuno: 1 Fruta (60 kcal) + 2 AOA Bajo (110 kcal)
        NutritionMealExchange::create([
            'nutrition_plan_meal_id' => $desayuno->id,
            'food_exchange_group_id' => $this->groupFrutas->id,
            'option' => 1, 'equivalents' => 1.0,
        ]);
        NutritionMealExchange::create([
            'nutrition_plan_meal_id' => $desayuno->id,
            'food_exchange_group_id' => $this->groupAoaBajo->id,
            'option' => 1, 'equivalents' => 2.0,
        ]);

        // Registro de ejemplo intercambiable del mismo grupo Frutas (NO debe duplicar las 60 kcal de fruta)
        $manzana = $this->makeFood([
            'food_category_id' => $this->catFruit->id,
            'food_exchange_group_id' => $this->groupFrutas->id,
            'name' => 'Manzana',
            'calories' => 60, 'protein' => 0, 'carbs' => 15, 'fat' => 0, 'fiber' => 2,
        ]);
        MealFood::create([
            'nutrition_plan_meal_id' => $desayuno->id,
            'option' => 1,
            'food_id' => $manzana->id,
            'food_exchange_group_id' => $this->groupFrutas->id,
            'name' => 'Manzana (ejemplo intercambiable)',
            'serving_size' => '1',
            'serving_unit' => 'pz',
            'equivalents' => 1.0,
            'is_interchangeable' => true,
            'calories' => 60, 'protein' => 0, 'carbs' => 15, 'fat' => 0, 'fiber' => 2,
        ]);

        $result = $this->nutritionCalculator->calculatePlan($plan);

        // Esperado: 150 (avena fija) + 60 (1 fruta eq) + 110 (2 AOA eq) = 320 kcal (NO 380 kcal)
        $this->assertEquals(320.0, $result['totals']['calories']);
        $this->assertEquals(19.0, $result['totals']['protein']); // 5 + 0 + 14
        $this->assertEquals(42.0, $result['totals']['carbs']);   // 27 + 15 + 0
        $this->assertEquals(9.0, $result['totals']['fat']);      // 3 + 0 + 6
    }

    public function test_manual_and_automatic_exchange_distribution_and_validation(): void
    {
        $daily = [
            $this->groupVerduras->id => 4.0,
            $this->groupFrutas->id => 3.0,
            $this->groupCereales->id => 7.0,
            $this->groupAoaBajo->id => 8.0,
            $this->groupGrasas->id => 3.5,
        ];

        $mealsConfig = [
            ['name' => 'Desayuno', 'weight_pct' => 25],
            ['name' => 'Colación', 'weight_pct' => 15, 'excluded_group_ids' => [$this->groupVerduras->id]],
            ['name' => 'Comida', 'weight_pct' => 35],
            ['name' => 'Cena', 'weight_pct' => 25],
        ];

        $proposal = $this->exchangeDistributor->distributeAutomatically($daily, $mealsConfig, ['step' => 0.5]);

        $this->assertTrue($proposal['validation']['is_valid']);
        $this->assertCount(4, $proposal['meals']);
        // Colación no debe tener Verduras porque se excluyó
        $this->assertArrayNotHasKey($this->groupVerduras->id, $proposal['meals'][1]['exchanges']);

        // Verificar que la distribución manual inválida se rechace
        $coach = $this->makeUser('coach');
        $client = $this->makeUser('client', $coach->id);
        $plan = NutritionPlan::create([
            'coach_id' => $coach->id,
            'client_id' => $client->id,
            'name' => 'Plan Distribución',
            'modality' => NutritionPlan::MODALITY_EQUIVALENTS,
            'status' => NutritionPlan::STATUS_DRAFT,
        ]);
        $m1 = $plan->meals()->create(['name' => 'Desayuno']);
        $m2 = $plan->meals()->create(['name' => 'Comida']);

        $this->expectException(InvalidArgumentException::class);
        $this->exchangeDistributor->saveDistribution(
            $plan,
            [$this->groupCereales->id => 5.0],
            [
                $m1->id => [$this->groupCereales->id => 2.0],
                $m2->id => [$this->groupCereales->id => 2.0], // Suma 4.0 != 5.0
            ]
        );
    }

    public function test_authorized_substitutions_and_rejection_of_unauthorized_options(): void
    {
        $coach = $this->makeUser('coach');
        $client = $this->makeUser('client', $coach->id);
        $otherClient = $this->makeUser('client', $coach->id);

        $tortilla = $this->makeFood(['name' => 'Tortilla de maíz', 'grams_per_equivalent' => 30]);
        $avena = $this->makeFood(['name' => 'Avena', 'grams_per_equivalent' => 25]);
        $pan = $this->makeFood(['name' => 'Pan integral', 'grams_per_equivalent' => 28]);
        $refresco = $this->makeFood(['name' => 'Refresco externo', 'grams_per_equivalent' => 100]);

        $plan = NutritionPlan::create([
            'coach_id' => $coach->id,
            'client_id' => $client->id,
            'name' => 'Plan con Sustituciones',
            'modality' => NutritionPlan::MODALITY_EQUIVALENTS,
            'status' => NutritionPlan::STATUS_PUBLISHED,
        ]);
        $comida = $plan->meals()->create(['name' => 'Comida']);

        $group = $this->substitutionService->createGroup($plan, [
            'nutrition_plan_meal_id' => $comida->id,
            'food_exchange_group_id' => $this->groupCereales->id,
            'name' => 'Cereales de comida (2 eq)',
            'equivalents' => 2.0,
            'allow_combinations' => true,
        ]);

        $optTortilla = $this->substitutionService->addAuthorizedOption($group, [
            'food_id' => $tortilla->id,
            'equivalents' => 2.0,
        ]);
        $this->assertEquals(60.0, $optTortilla->quantity); // 2 eq * 30 g

        $optCombo = $this->substitutionService->addAuthorizedOption($group, [
            'is_combination' => true,
            'combination_label' => '1 eq Tortilla + 1 eq Avena',
            'equivalents' => 2.0,
            'combination_items' => [
                ['food_id' => $tortilla->id, 'quantity' => 30, 'unit' => 'g', 'equivalents' => 1.0],
                ['food_id' => $avena->id, 'quantity' => 25, 'unit' => 'g', 'equivalents' => 1.0],
            ],
        ]);

        // 1. Sustitución individual autorizada
        $record1 = $this->substitutionService->applySubstitution($client, $group, $optTortilla, $comida, $pan->id);
        $this->assertDatabaseHas('nutrition_patient_substitutions', [
            'id' => $record1->id,
            'patient_id' => $client->id,
            'nutrition_substitution_option_id' => $optTortilla->id,
        ]);

        // 2. Sustitución por combinación autorizada
        $record2 = $this->substitutionService->applySubstitution($client, $group, $optCombo, $comida, $pan->id);
        $this->assertEquals(2, $this->substitutionService->getHistory($plan, $client->id)->count());

        // 3. Rechazo si otro paciente intenta sustituir en este plan
        try {
            $this->substitutionService->applySubstitution($otherClient, $group, $optTortilla, $comida);
            $this->fail('Debió rechazar a otro paciente.');
        } catch (AuthorizationException $e) {
            $this->assertTrue(true);
        }

        // 4. Rechazo de opción perteneciente a otro grupo (alimento no autorizado)
        $otherGroup = $this->substitutionService->createGroup($plan, [
            'name' => 'Otro grupo',
            'equivalents' => 1.0,
        ]);
        $unauthorizedOpt = $this->substitutionService->addAuthorizedOption($otherGroup, [
            'food_id' => $refresco->id,
            'equivalents' => 1.0,
        ]);

        $this->expectException(AuthorizationException::class);
        $this->substitutionService->applySubstitution($client, $group, $unauthorizedOpt, $comida);
    }

    public function test_plan_versioning_preserves_snapshot_even_after_catalog_exchange_update(): void
    {
        $coach = $this->makeUser('coach');
        $client = $this->makeUser('client', $coach->id);
        $arroz = $this->makeFood(['name' => 'Arroz cocido', 'grams_per_equivalent' => 50]);

        $plan = NutritionPlan::create([
            'coach_id' => $coach->id,
            'client_id' => $client->id,
            'name' => 'Plan Versionado',
            'modality' => NutritionPlan::MODALITY_COMBINED,
            'status' => NutritionPlan::STATUS_DRAFT,
            'target_calories' => 500,
        ]);
        $meal = $plan->meals()->create(['name' => 'Comida']);
        MealFood::create([
            'nutrition_plan_meal_id' => $meal->id,
            'option' => 1,
            'food_id' => $arroz->id,
            'food_exchange_group_id' => $this->groupCereales->id,
            'name' => 'Arroz cocido',
            'serving_size' => '100',
            'serving_unit' => 'g',
            'equivalents' => 2.0,
            'calories' => 130, 'protein' => 2.7, 'carbs' => 28, 'fat' => 0.3, 'fiber' => 0.4,
        ]);

        // Publicar v1
        $v1 = $this->planPublisher->publish($plan, $coach, 'Versión inicial');
        $this->assertEquals(1, $v1->version_number);
        $this->assertEquals(50.0, $v1->snapshot['exchange_definitions'][$arroz->id]['grams_per_equivalent']);

        // Actualizar equivalencia del arroz en catálogo a 47g (v2 de definición)
        $newDef = $this->exchangeCalculator->updateFoodExchangeDefinition($arroz, 47.0, '1/4 taza', $coach->id);
        $this->assertEquals(2, $newDef->version);

        // El snapshot v1 publicado NO debe haberse alterado
        $v1->refresh();
        $this->assertEquals(50.0, $v1->snapshot['exchange_definitions'][$arroz->id]['grams_per_equivalent']);

        // Crear versión 2 del plan publicado conservando v1
        $v2 = $this->planPublisher->createNewVersionFromPublished(
            $plan,
            $coach,
            function (NutritionPlan $p) {
                $p->update(['target_calories' => 600]);
            },
            'Ajuste calórico semanal'
        );

        $this->assertEquals(2, $v2->version_number);
        $this->assertEquals(47.0, $v2->snapshot['exchange_definitions'][$arroz->id]['grams_per_equivalent']);
        $this->assertEquals(2, $plan->versions()->count());
    }

    public function test_backward_compatibility_with_legacy_gram_plans_and_two_options(): void
    {
        $coach = $this->makeUser('coach');
        $client = $this->makeUser('client', $coach->id);

        // Plan legacy sin modality explícito ni food_id
        $legacyPlan = NutritionPlan::create([
            'coach_id' => $coach->id,
            'client_id' => $client->id,
            'name' => 'Plan Legacy Gramos',
            'target_calories' => 1800,
            'total_calories' => 1800,
            'total_protein' => 140,
            'total_carbs' => 180,
            'total_fat' => 55,
        ]);
        $legacyPlan->refresh();

        $this->assertEquals(NutritionPlan::MODALITY_GRAMS, $legacyPlan->modality);
        $this->assertEquals(NutritionPlan::STATUS_PUBLISHED, $legacyPlan->status);

        $meal = $legacyPlan->meals()->create(['name' => 'Desayuno', 'time' => '08:00:00']);
        MealFood::create([
            'nutrition_plan_meal_id' => $meal->id,
            'option' => 1,
            'name' => 'Pechuga de pollo',
            'serving_size' => '150',
            'serving_unit' => 'g',
            'calories' => 240, 'protein' => 45, 'carbs' => 0, 'fat' => 5,
        ]);
        MealFood::create([
            'nutrition_plan_meal_id' => $meal->id,
            'option' => 2,
            'name' => 'Pescado blanco',
            'serving_size' => '180',
            'serving_unit' => 'g',
            'calories' => 230, 'protein' => 44, 'carbs' => 0, 'fat' => 4.8,
        ]);

        $opt1 = $this->nutritionCalculator->calculatePlan($legacyPlan, 1);
        $opt2 = $this->nutritionCalculator->calculatePlan($legacyPlan, 2);

        $this->assertEquals(240.0, $opt1['totals']['calories']);
        $this->assertEquals(230.0, $opt2['totals']['calories']);
        $this->assertTrue($meal->fresh('foods')->compareOptions()['is_valid']);
    }

    public function test_nutrition_plan_policy_permissions_between_roles(): void
    {
        $policy = new NutritionPlanPolicy();

        $admin = $this->makeUser('admin');
        $coachA = $this->makeUser('coach');
        $coachB = $this->makeUser('coach');
        $clientOfA = $this->makeUser('client', $coachA->id);
        $clientOfB = $this->makeUser('client', $coachB->id);

        $draftPlan = NutritionPlan::create([
            'coach_id' => $coachA->id,
            'client_id' => $clientOfA->id,
            'name' => 'Borrador',
            'status' => NutritionPlan::STATUS_DRAFT,
        ]);

        $publishedPlan = NutritionPlan::create([
            'coach_id' => $coachA->id,
            'client_id' => $clientOfA->id,
            'name' => 'Publicado',
            'status' => NutritionPlan::STATUS_PUBLISHED,
        ]);

        // Admin puede todo sobre planes de otros
        $this->assertTrue($policy->view($admin, $draftPlan));
        $this->assertTrue($policy->update($admin, $draftPlan));

        // Coach A puede gestionar planes de su cliente
        $this->assertTrue($policy->view($coachA, $draftPlan));
        $this->assertTrue($policy->update($coachA, $draftPlan));
        $this->assertTrue($policy->publish($coachA, $draftPlan));

        // Coach B NO puede ver ni editar planes de cliente de Coach A
        $this->assertFalse($policy->view($coachB, $publishedPlan));
        $this->assertFalse($policy->update($coachB, $publishedPlan));

        // Paciente solo puede ver y aplicar sustituciones en su plan PUBLICADO, nunca editar/publicar ni ver borrador
        $this->assertFalse($policy->view($clientOfA, $draftPlan));
        $this->assertTrue($policy->view($clientOfA, $publishedPlan));
        $this->assertTrue($policy->applySubstitution($clientOfA, $publishedPlan));
        $this->assertFalse($policy->update($clientOfA, $publishedPlan));
        $this->assertFalse($policy->publish($clientOfA, $publishedPlan));

        // Otro paciente NO puede ver ni sustituir en el plan de clientOfA
        $this->assertFalse($policy->view($clientOfB, $publishedPlan));
        $this->assertFalse($policy->applySubstitution($clientOfB, $publishedPlan));
    }
}
