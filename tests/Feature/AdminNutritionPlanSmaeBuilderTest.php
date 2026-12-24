<?php

namespace Tests\Feature;

use App\Models\FoodCategory;
use App\Models\FoodExchangeGroup;
use App\Models\NutritionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNutritionPlanSmaeBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected User $coach;
    protected User $client;
    protected FoodExchangeGroup $groupFrutas;
    protected FoodExchangeGroup $groupCereales;
    protected FoodExchangeGroup $groupAoaBajo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $this->client = User::factory()->create(['role' => 'client', 'coach_id' => $this->coach->id, 'is_active' => true]);

        FoodCategory::create(['name' => 'Carbohidratos', 'slug' => 'carbohidratos']);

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
    }

    public function test_auto_distribute_and_calculate_endpoints_work_in_laravel(): void
    {
        $autoResp = $this->actingAs($this->coach)
            ->postJson(route('admin.nutrition-plans.smae.auto-distribute'), [
                'daily_equivalents' => [
                    $this->groupFrutas->id => 3,
                    $this->groupCereales->id => 6,
                ],
                'meals' => [
                    ['name' => 'Desayuno'],
                    ['name' => 'Comida'],
                    ['name' => 'Cena'],
                ],
                'step' => 0.5,
            ])
            ->assertOk()
            ->assertJsonPath('validation.is_valid', true);

        $calcResp = $this->actingAs($this->coach)
            ->postJson(route('admin.nutrition-plans.smae.calculate'), [
                'modality' => 'combined',
                'targets' => ['calories' => 500, 'protein' => 20, 'carbs' => 60, 'fat' => 10, 'fiber' => 10],
                'meals' => [
                    [
                        'name' => 'Desayuno',
                        'foods' => [
                            ['name' => 'Avena 40g', 'calories' => 150, 'protein' => 5, 'carbs' => 27, 'fat' => 3, 'fiber' => 4, 'is_interchangeable' => false],
                        ],
                        'exchanges' => [
                            ['food_exchange_group_id' => $this->groupFrutas->id, 'equivalents' => 1],
                            ['food_exchange_group_id' => $this->groupAoaBajo->id, 'equivalents' => 2],
                        ],
                    ],
                ],
            ])
            ->assertOk();

        // 150 (avena) + 60 (fruta) + 110 (2 AOA) = 320 kcal
        $this->assertEquals(320, $calcResp->json('totals.calories'));
        $this->assertEquals(3, $calcResp->json('totals.total_equivalents'));
        $this->assertEquals(64.0, $calcResp->json('compliance_pct.calories'));
    }

    public function test_coach_can_create_equivalents_plan_and_view_it(): void
    {
        $dailyExchanges = [
            $this->groupFrutas->id => 2,
            $this->groupCereales->id => 4,
        ];

        $mealExchanges = [
            ['name' => 'Desayuno', 'time' => '08:00', 'exchanges' => [$this->groupFrutas->id => 1, $this->groupCereales->id => 2]],
            ['name' => 'Comida', 'time' => '14:00', 'exchanges' => [$this->groupFrutas->id => 1, $this->groupCereales->id => 2]],
        ];

        $this->actingAs($this->coach)
            ->post(route('admin.nutrition-plans.store'), [
                'client_id' => $this->client->id,
                'name' => 'Plan SMAE Equivalentes',
                'modality' => 'equivalents',
                'status' => 'published',
                'target_calories' => 400,
                'target_fiber' => 10,
                'plan_exchanges_data' => json_encode($dailyExchanges),
                'meal_exchanges_data' => json_encode($mealExchanges),
            ])
            ->assertRedirect(route('admin.users.nutrition-plans', $this->client->id));

        $plan = NutritionPlan::where('name', 'Plan SMAE Equivalentes')->firstOrFail();
        $this->assertEquals('equivalents', $plan->modality);
        $this->assertEquals('published', $plan->status);
        $this->assertEquals(400.0, $plan->total_calories); // 2*60 + 4*70 = 400
        $this->assertEquals(2, $plan->planExchanges()->count());
        $this->assertEquals(2, $plan->meals()->count());
        $this->assertEquals(1, $plan->versions()->count());

        $this->actingAs($this->coach)
            ->get(route('admin.nutrition-plans.show', $plan))
            ->assertOk()
            ->assertSee('Por Equivalentes')
            ->assertSee('Equivalentes Diarios');

        $this->actingAs($this->coach)
            ->get(route('admin.nutrition-plans.edit', $plan))
            ->assertOk()
            ->assertSee('Modalidad del Plan y Sistema de Equivalentes');
    }

    public function test_mismatched_equivalents_distribution_is_rejected_on_store(): void
    {
        $dailyExchanges = [$this->groupCereales->id => 5];
        $mealExchanges = [
            ['name' => 'Desayuno', 'time' => '08:00', 'exchanges' => [$this->groupCereales->id => 2]],
            ['name' => 'Comida', 'time' => '14:00', 'exchanges' => [$this->groupCereales->id => 2]], // Suma 4 != 5
        ];

        $this->actingAs($this->coach)
            ->post(route('admin.nutrition-plans.store'), [
                'client_id' => $this->client->id,
                'name' => 'Plan Descuadrado',
                'modality' => 'equivalents',
                'status' => 'draft',
                'plan_exchanges_data' => json_encode($dailyExchanges),
                'meal_exchanges_data' => json_encode($mealExchanges),
            ])
            ->assertSessionHasErrors('plan_exchanges_data');

        $this->assertDatabaseMissing('nutrition_plans', ['name' => 'Plan Descuadrado']);
    }
}
