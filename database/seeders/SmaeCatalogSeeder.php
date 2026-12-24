<?php

namespace Database\Seeders;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\FoodExchangeDefinition;
use App\Models\FoodExchangeGroup;
use App\Models\FoodExchangeSubgroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SmaeCatalogSeeder extends Seeder
{
    /**
     * Grupos SMAE consolidados con aporte nutricional de referencia por 1 equivalente.
     */
    protected function exchangeGroupsCatalog(): array
    {
        return [
            [
                'slug' => 'verduras',
                'name' => 'Verduras',
                'short_name' => 'Verduras',
                'color' => '#22c55e',
                'calories_per_eq' => 25,
                'protein_per_eq' => 2,
                'carbs_per_eq' => 4,
                'fat_per_eq' => 0,
                'fiber_per_eq' => 2,
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'slug' => 'frutas',
                'name' => 'Frutas',
                'short_name' => 'Frutas',
                'color' => '#f97316',
                'calories_per_eq' => 60,
                'protein_per_eq' => 0,
                'carbs_per_eq' => 15,
                'fat_per_eq' => 0,
                'fiber_per_eq' => 2,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'slug' => 'cereales',
                'name' => 'Cereales',
                'short_name' => 'Cereales',
                'color' => '#eab308',
                'calories_per_eq' => 70,
                'protein_per_eq' => 2,
                'carbs_per_eq' => 15,
                'fat_per_eq' => 0,
                'fiber_per_eq' => 1.5,
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'slug' => 'leguminosas',
                'name' => 'Leguminosas',
                'short_name' => 'Leguminosas',
                'color' => '#a16207',
                'calories_per_eq' => 120,
                'protein_per_eq' => 8,
                'carbs_per_eq' => 20,
                'fat_per_eq' => 1,
                'fiber_per_eq' => 6,
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'slug' => 'proteinas-origen-animal',
                'name' => 'Proteínas de origen animal',
                'short_name' => 'Proteínas de origen animal',
                'color' => '#dc2626',
                'calories_per_eq' => 55,
                'protein_per_eq' => 7,
                'carbs_per_eq' => 0,
                'fat_per_eq' => 3,
                'fiber_per_eq' => 0,
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'slug' => 'proteina-en-polvo',
                'name' => 'Proteína en polvo',
                'short_name' => 'Proteína en polvo',
                'color' => '#7c3aed',
                'calories_per_eq' => 40,
                'protein_per_eq' => 7.5,
                'carbs_per_eq' => 0.8,
                'fat_per_eq' => 0.5,
                'fiber_per_eq' => 0,
                'sort_order' => 6,
                'is_active' => true,
            ],
            [
                'slug' => 'lacteos',
                'name' => 'Lácteos',
                'short_name' => 'Lácteos',
                'color' => '#0284c7',
                'calories_per_eq' => 110,
                'protein_per_eq' => 9,
                'carbs_per_eq' => 12,
                'fat_per_eq' => 4,
                'fiber_per_eq' => 0,
                'sort_order' => 7,
                'is_active' => true,
            ],
            [
                'slug' => 'grasas',
                'name' => 'Grasas',
                'short_name' => 'Grasas',
                'color' => '#84cc16',
                'calories_per_eq' => 45,
                'protein_per_eq' => 0,
                'carbs_per_eq' => 0,
                'fat_per_eq' => 5,
                'fiber_per_eq' => 0,
                'sort_order' => 8,
                'is_active' => true,
            ],
            [
                'slug' => 'azucares',
                'name' => 'Azúcares',
                'short_name' => 'Azúcares',
                'color' => '#ec4899',
                'calories_per_eq' => 40,
                'protein_per_eq' => 0,
                'carbs_per_eq' => 10,
                'fat_per_eq' => 0,
                'fiber_per_eq' => 0,
                'sort_order' => 9,
                'is_active' => true,
            ],
        ];
    }

    /**
     * Slugs legados que ahora se consolidan en los grupos agrupados.
     */
    protected function legacyGroupSlugsMap(): array
    {
        return [
            'cereales-sin-grasa' => 'cereales',
            'cereales-con-grasa' => 'cereales',
            'aoa-muy-bajo' => 'proteinas-origen-animal',
            'aoa-bajo' => 'proteinas-origen-animal',
            'aoa-moderado' => 'proteinas-origen-animal',
            'aoa-alto' => 'proteinas-origen-animal',
            'leche-descremada' => 'lacteos',
            'leche-semidescremada' => 'lacteos',
            'leche-entera' => 'lacteos',
            'leche-con-azucar' => 'lacteos',
            'grasas-sin-proteina' => 'grasas',
            'grasas-con-proteina' => 'grasas',
            'azucares-sin-grasa' => 'azucares',
            'azucares-con-grasa' => 'azucares',
        ];
    }

    /**
     * Resuelve el slug del grupo SMAE consolidado a partir de (smae_group, smae_subgroup).
     */
    protected function resolveGroupSlug(string $rawGroup, string $rawSubgroup): ?string
    {
        $g = mb_strtolower(trim($rawGroup));
        $s = mb_strtolower(trim($rawSubgroup));

        if ($g === 'verduras') {
            return 'verduras';
        }
        if ($g === 'frutas') {
            return 'frutas';
        }
        if ($g === 'leguminosas') {
            return 'leguminosas';
        }
        if (str_contains($g, 'cereales')) {
            return 'cereales';
        }
        if (str_contains($g, 'suplemento') || str_contains($g, 'equivalente aoa')) {
            return 'proteina-en-polvo';
        }
        if (str_contains($g, 'origen animal')) {
            return 'proteinas-origen-animal';
        }
        if ($g === 'leche' || str_contains($g, 'lácteos') || str_contains($g, 'lacteos')) {
            return 'lacteos';
        }
        if (str_contains($g, 'aceites') || str_contains($g, 'grasas')) {
            return 'grasas';
        }
        if (str_contains($g, 'azúcares') || str_contains($g, 'azucares')) {
            return 'azucares';
        }

        return null;
    }

    public function run(): void
    {
        $jsonPath = database_path('seeders/data/foods_smae.json');
        if (!file_exists($jsonPath)) {
            $this->command?->error("No se encontró el archivo {$jsonPath}");
            return;
        }

        $rows = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($rows)) {
            $this->command?->error('El archivo foods_smae.json no contiene un JSON válido.');
            return;
        }

        DB::transaction(function () use ($rows) {
            // 1. Crear/actualizar los 10 grupos SMAE consolidados
            $groupsBySlug = [];
            foreach ($this->exchangeGroupsCatalog() as $groupData) {
                $group = FoodExchangeGroup::updateOrCreate(
                    ['slug' => $groupData['slug']],
                    $groupData
                );
                $groupsBySlug[$group->slug] = $group;
            }

            $categoriesCache = FoodCategory::all()->keyBy(fn ($c) => Str::slug($c->name));
            $subgroupsCache = [];

            $updatedCount = 0;
            $createdCount = 0;
            $definitionsCreated = 0;

            foreach ($rows as $row) {
                $catName = trim((string) ($row['category'] ?? ''));
                $foodName = trim((string) ($row['name'] ?? ''));
                if ($catName === '' || $foodName === '') {
                    continue;
                }

                // 2. Categoría original
                $catSlug = Str::slug($catName);
                if (!isset($categoriesCache[$catSlug])) {
                    $categoriesCache[$catSlug] = FoodCategory::firstOrCreate(
                        ['slug' => $catSlug],
                        ['name' => $catName]
                    );
                }
                $category = $categoriesCache[$catSlug];

                // 3. Grupo y subgrupo SMAE consolidado
                $rawGroup = trim((string) ($row['smae_group'] ?? ''));
                $rawSubgroup = trim((string) ($row['smae_subgroup'] ?? ''));
                $groupSlug = $this->resolveGroupSlug($rawGroup, $rawSubgroup);
                $exchangeGroup = $groupSlug ? ($groupsBySlug[$groupSlug] ?? null) : null;

                $exchangeSubgroupId = null;
                if ($exchangeGroup && $rawSubgroup !== '') {
                    $subSlug = Str::slug($rawSubgroup);
                    $cacheKey = $exchangeGroup->id . '|' . $subSlug;
                    if (!isset($subgroupsCache[$cacheKey])) {
                        $subgroupsCache[$cacheKey] = FoodExchangeSubgroup::firstOrCreate(
                            [
                                'food_exchange_group_id' => $exchangeGroup->id,
                                'slug' => $subSlug,
                            ],
                            [
                                'name' => $rawSubgroup,
                                'is_active' => true,
                            ]
                        );
                    }
                    $exchangeSubgroupId = $subgroupsCache[$cacheKey]->id;
                }

                $payload = [
                    'food_category_id' => $category->id,
                    'food_exchange_group_id' => $exchangeGroup?->id,
                    'food_exchange_subgroup_id' => $exchangeSubgroupId,
                    'subcategory' => $row['subcategory'] ?? null,
                    'name' => $foodName,
                    'state' => $row['state'] ?? null,
                    'portion_type' => $row['portion_type'] ?? '100 g',
                    'portion_detail' => $row['portion_detail'] ?? null,
                    'base_quantity' => (float) ($row['base_quantity'] ?? 100),
                    'base_unit' => $row['base_unit'] ?? 'g',
                    'gram_weight' => $row['gram_weight'] ?? null,
                    'gross_weight' => $row['gram_weight'] ?? null,
                    'edible_portion_pct' => $row['edible_portion_pct'] ?? null,
                    'edible_weight' => $row['edible_weight'] ?? null,
                    'calories' => (float) ($row['calories'] ?? 0),
                    'protein' => (float) ($row['protein'] ?? 0),
                    'carbs' => (float) ($row['carbs'] ?? 0),
                    'fat' => (float) ($row['fat'] ?? 0),
                    'fiber' => (float) ($row['fiber'] ?? 0),
                    'sodium' => (float) ($row['sodium'] ?? 0),
                    'fiber_per_100g' => $row['fiber_per_100g'] ?? null,
                    'sodium_per_100g' => $row['sodium_per_100g'] ?? null,
                    'grams_per_equivalent' => $row['grams_per_equivalent'] ?? null,
                    'equivalents_per_portion' => $row['equivalents_per_portion'] ?? null,
                    'is_active' => true,
                ];

                // 4. Buscar alimento existente
                $food = null;
                if (!empty($row['id'])) {
                    $byId = Food::find((int) $row['id']);
                    if ($byId && mb_strtolower(trim($byId->name)) === mb_strtolower($foodName)) {
                        $food = $byId;
                    }
                }

                if (!$food) {
                    $food = Food::where('food_category_id', $category->id)
                        ->where('name', $foodName)
                        ->where('portion_type', $payload['portion_type'])
                        ->where(function ($q) use ($payload) {
                            if ($payload['state'] === null) {
                                $q->whereNull('state');
                            } else {
                                $q->where('state', $payload['state']);
                            }
                        })
                        ->first();
                }

                if ($food) {
                    $food->update($payload);
                    $updatedCount++;
                } else {
                    $food = Food::create($payload);
                    $createdCount++;
                }

                // 5. Mantener definición de equivalente apuntando al grupo consolidado
                if ($exchangeGroup && !empty($payload['grams_per_equivalent']) && $payload['grams_per_equivalent'] > 0) {
                    $currentDef = FoodExchangeDefinition::where('food_id', $food->id)
                        ->where('is_current', true)
                        ->first();

                    if ($currentDef) {
                        $updates = [];
                        if ((int) $currentDef->food_exchange_group_id !== (int) $exchangeGroup->id) {
                            $updates['food_exchange_group_id'] = $exchangeGroup->id;
                        }
                        if (abs((float) $currentDef->grams_per_equivalent - (float) $payload['grams_per_equivalent']) >= 0.01) {
                            $updates['grams_per_equivalent'] = $payload['grams_per_equivalent'];
                        }
                        if (!empty($updates)) {
                            $currentDef->update($updates);
                        }
                    } else {
                        FoodExchangeDefinition::create([
                            'food_id' => $food->id,
                            'food_exchange_group_id' => $exchangeGroup->id,
                            'grams_per_equivalent' => $payload['grams_per_equivalent'],
                            'household_measure' => $payload['portion_detail'] ?: $payload['portion_type'],
                            'version' => 1,
                            'is_current' => true,
                            'effective_from' => now(),
                        ]);
                        $definitionsCreated++;
                    }
                }
            }

            // 6. Migrar definiciones antiguas y limpiar grupos legados ya consolidados (si no están en uso en planes)
            foreach ($this->legacyGroupSlugsMap() as $oldSlug => $newSlug) {
                $oldGroup = FoodExchangeGroup::where('slug', $oldSlug)->first();
                $newGroup = $groupsBySlug[$newSlug] ?? null;
                if (!$oldGroup || !$newGroup) {
                    continue;
                }

                FoodExchangeDefinition::where('food_exchange_group_id', $oldGroup->id)
                    ->update(['food_exchange_group_id' => $newGroup->id]);

                $inUse = DB::table('nutrition_plan_exchanges')->where('food_exchange_group_id', $oldGroup->id)->exists()
                    || DB::table('nutrition_meal_exchanges')->where('food_exchange_group_id', $oldGroup->id)->exists()
                    || DB::table('meal_foods')->where('food_exchange_group_id', $oldGroup->id)->exists()
                    || DB::table('nutrition_substitution_groups')->where('food_exchange_group_id', $oldGroup->id)->exists();

                if ($inUse) {
                    $oldGroup->update(['is_active' => false]);
                } else {
                    $oldGroup->delete();
                }
            }

            $this->command?->info("SmaeCatalogSeeder completado: {$updatedCount} actualizados, {$createdCount} nuevos, {$definitionsCreated} definiciones creadas.");
        });
    }
}
