<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\FoodExchangeGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSmaeCatalogWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_manage_smae_foods_groups_and_equivalents(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $cat = FoodCategory::create(['name' => 'Carbohidratos', 'slug' => 'carbohidratos']);
        $group = FoodExchangeGroup::create([
            'name' => 'Cereales sin grasa', 'slug' => 'cereales-sin-grasa', 'short_name' => 'Cereales s/g',
            'calories_per_eq' => 70, 'protein_per_eq' => 2, 'carbs_per_eq' => 15, 'fat_per_eq' => 0, 'fiber_per_eq' => 1.5,
        ]);

        // 1. Alta de alimento con campos SMAE
        $this->actingAs($admin)
            ->post(route('admin.foods.store'), [
                'food_category_id' => $cat->id,
                'food_exchange_group_id' => $group->id,
                'name' => 'Arroz integral cocido',
                'state' => 'Cocido',
                'portion_type' => '100 g',
                'base_quantity' => 100,
                'base_unit' => 'g',
                'gram_weight' => 100,
                'edible_portion_pct' => 100,
                'grams_per_equivalent' => 50,
                'calories' => 111,
                'protein' => 2.6,
                'carbs' => 23.0,
                'fat' => 0.9,
                'fiber' => 1.8,
                'sodium' => 5,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.foods.index'));

        $food = Food::where('name', 'Arroz integral cocido')->firstOrFail();
        $this->assertEquals(50.0, $food->grams_per_equivalent);
        $this->assertEquals(1, $food->currentExchangeDefinition->version);

        // 2. Pantallas del panel cargan correctamente
        $this->actingAs($admin)->get(route('admin.foods.index'))->assertOk()->assertSee('Arroz integral cocido');
        $this->actingAs($admin)->get(route('admin.exchange-groups.index'))->assertOk()->assertSee('Cereales sin grasa');
        $this->actingAs($admin)->get(route('admin.exchanges.index'))->assertOk()->assertSee('Conversor Rápido');

        // 3. Actualizar definición de equivalente crea v2
        $this->actingAs($admin)
            ->post(route('admin.exchanges.update-definition', $food), [
                'food_exchange_group_id' => $group->id,
                'grams_per_equivalent' => 47,
            ])
            ->assertRedirect();

        $food->refresh();
        $this->assertEquals(47.0, $food->grams_per_equivalent);
        $this->assertEquals(2, $food->currentExchangeDefinition->version);

        // 4. Toggle activo/inactivo sin eliminar registro
        $this->actingAs($admin)
            ->patch(route('admin.foods.toggle-active', $food))
            ->assertRedirect();
        $this->assertFalse($food->fresh()->is_active);
    }

    public function test_coach_can_view_smae_groups_and_exchanges_but_cannot_modify_them(): void
    {
        $coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $group = FoodExchangeGroup::create([
            'name' => 'Frutas', 'slug' => 'frutas', 'short_name' => 'Frutas',
            'calories_per_eq' => 60, 'protein_per_eq' => 0, 'carbs_per_eq' => 15, 'fat_per_eq' => 0, 'fiber_per_eq' => 2,
        ]);

        $this->actingAs($coach)->get(route('admin.exchange-groups.index'))->assertOk()->assertSee('Frutas');
        $this->actingAs($coach)->get(route('admin.exchanges.index'))->assertOk();

        $this->actingAs($coach)
            ->put(route('admin.exchange-groups.update', $group), [
                'name' => 'Hack',
                'calories_per_eq' => 999,
                'protein_per_eq' => 0,
                'carbs_per_eq' => 0,
                'fat_per_eq' => 0,
            ])
            ->assertForbidden();
    }
}
