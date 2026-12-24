<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Models\FoodExchangeGroup;
use App\Models\FoodExchangeSubgroup;
use App\Services\Nutrition\ExchangeCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FoodExchangeGroupController extends Controller
{
    public function __construct(
        protected ExchangeCalculator $exchangeCalculator
    ) {}

    protected function authorizeViewer(): void
    {
        if (!auth()->check() || !in_array(auth()->user()->role, ['admin', 'super_admin', 'coach', 'independiente'])) {
            abort(403, 'No tienes permiso para consultar los grupos y equivalentes.');
        }
    }

    protected function authorizeAdmin(): void
    {
        if (!auth()->check() || !in_array(auth()->user()->role, ['admin', 'super_admin'])) {
            abort(403, 'Solo el administrador puede modificar el catálogo de equivalentes.');
        }
    }

    public function index()
    {
        $this->authorizeViewer();

        $groups = FoodExchangeGroup::with(['subgroups' => fn ($q) => $q->withCount('foods')->orderBy('name')])
            ->withCount('foods')
            ->orderBy('sort_order')
            ->get();

        $canManage = in_array(auth()->user()->role, ['admin', 'super_admin']);

        return view('admin.exchange-groups.index', compact('groups', 'canManage'));
    }

    public function update(Request $request, FoodExchangeGroup $exchangeGroup)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:food_exchange_groups,name,' . $exchangeGroup->id,
            'short_name' => 'nullable|string|max:40',
            'color' => 'nullable|string|max:20',
            'calories_per_eq' => 'required|numeric|min:0',
            'protein_per_eq' => 'required|numeric|min:0',
            'carbs_per_eq' => 'required|numeric|min:0',
            'fat_per_eq' => 'required|numeric|min:0',
            'fiber_per_eq' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $exchangeGroup->update([
            'name' => trim($validated['name']),
            'short_name' => !empty($validated['short_name']) ? trim($validated['short_name']) : $exchangeGroup->short_name,
            'color' => !empty($validated['color']) ? trim($validated['color']) : $exchangeGroup->color,
            'calories_per_eq' => round((float) $validated['calories_per_eq'], 2),
            'protein_per_eq' => round((float) $validated['protein_per_eq'], 2),
            'carbs_per_eq' => round((float) $validated['carbs_per_eq'], 2),
            'fat_per_eq' => round((float) $validated['fat_per_eq'], 2),
            'fiber_per_eq' => round((float) ($validated['fiber_per_eq'] ?? 0), 2),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $exchangeGroup->is_active,
        ]);

        return back()->with('success', "Grupo \"{$exchangeGroup->name}\" actualizado correctamente.");
    }

    public function storeSubgroup(Request $request, FoodExchangeGroup $exchangeGroup)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:120',
        ]);

        $name = trim($validated['name']);
        $slug = Str::slug($name);

        FoodExchangeSubgroup::firstOrCreate(
            [
                'food_exchange_group_id' => $exchangeGroup->id,
                'slug' => $slug,
            ],
            [
                'name' => $name,
                'is_active' => true,
            ]
        );

        return back()->with('success', "Subgrupo \"{$name}\" agregado a {$exchangeGroup->name}.");
    }

    public function destroySubgroup(FoodExchangeSubgroup $subgroup)
    {
        $this->authorizeAdmin();

        $name = $subgroup->name;
        $subgroup->delete();

        return back()->with('success', "Subgrupo \"{$name}\" eliminado.");
    }

    /**
     * Pantalla de Administración de Equivalentes y Conversor Gramos <-> Equivalentes.
     */
    public function exchangesIndex(Request $request)
    {
        $this->authorizeViewer();

        $groups = FoodExchangeGroup::withCount('foods')->orderBy('sort_order')->get();

        $query = Food::with(['exchangeGroup', 'exchangeSubgroup', 'currentExchangeDefinition'])
            ->where('is_active', true)
            ->orderBy('food_exchange_group_id')
            ->orderBy('name');

        if ($request->filled('exchange_group_id')) {
            $query->where('food_exchange_group_id', $request->query('exchange_group_id'));
        }

        $foods = $query->get();
        $canManage = in_array(auth()->user()->role, ['admin', 'super_admin']);

        return view('admin.exchanges.index', compact('groups', 'foods', 'canManage'));
    }

    /**
     * Actualiza la equivalencia de un alimento creando una nueva versión en food_exchange_definitions
     * sin afectar retroactivamente los planes ya publicados.
     */
    public function updateDefinition(Request $request, Food $food)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'food_exchange_group_id' => 'required|exists:food_exchange_groups,id',
            'grams_per_equivalent' => 'required|numeric|min:0.5',
            'household_measure' => 'nullable|string|max:100',
        ]);

        $def = $this->exchangeCalculator->updateFoodExchangeDefinition(
            $food,
            (float) $validated['grams_per_equivalent'],
            $validated['household_measure'] ?? null,
            auth()->id(),
            (int) $validated['food_exchange_group_id']
        );

        return back()->with(
            'success',
            "Equivalencia de \"{$food->name}\" actualizada a {$def->grams_per_equivalent} g/eq (Versión v{$def->version}). Los planes ya publicados conservan su snapshot anterior."
        );
    }
}
