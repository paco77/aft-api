<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\FoodExchangeGroup;
use App\Services\Nutrition\ExchangeCalculator;
use App\Services\Nutrition\FoodExcelImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FoodController extends Controller
{
    public function __construct(
        protected ExchangeCalculator $exchangeCalculator
    ) {}

    protected function authorizeAdmin(): void
    {
        if (!auth()->check() || !in_array(auth()->user()->role, ['admin', 'super_admin'])) {
            abort(403, 'Acceso restringido únicamente al administrador.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin();

        $categories = FoodCategory::withCount('foods')->orderBy('name')->get();
        $exchangeGroups = FoodExchangeGroup::withCount('foods')->orderBy('sort_order')->get();

        $query = Food::with(['category', 'exchangeGroup', 'exchangeSubgroup', 'currentExchangeDefinition'])
            ->orderBy('name')
            ->orderBy('id');

        if ($request->filled('category_id')) {
            $query->where('food_category_id', $request->query('category_id'));
        }
        if ($request->filled('exchange_group_id')) {
            $query->where('food_exchange_group_id', $request->query('exchange_group_id'));
        }
        if ($request->filled('state')) {
            $query->where('state', $request->query('state'));
        }
        $status = $request->query('status', 'all');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $foods = $query->get();

        $states = Food::whereNotNull('state')
            ->where('state', '!=', '')
            ->distinct()
            ->orderBy('state')
            ->pluck('state');

        return view('admin.foods.index', compact('foods', 'categories', 'exchangeGroups', 'states'));
    }

    public function create()
    {
        $this->authorizeAdmin();

        $categories = FoodCategory::orderBy('name')->get();
        $exchangeGroups = FoodExchangeGroup::with(['subgroups' => fn ($q) => $q->orderBy('name')])
            ->orderBy('sort_order')
            ->get();
        $subcategories = Food::whereNotNull('subcategory')
            ->where('subcategory', '!=', '')
            ->distinct()
            ->orderBy('subcategory')
            ->pluck('subcategory');

        return view('admin.foods.create', compact('categories', 'exchangeGroups', 'subcategories'));
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $this->validateFoodRequest($request);
        $categoryId = $this->resolveCategoryId($validated);

        if (!$categoryId) {
            return back()
                ->withErrors(['food_category_id' => 'Debes seleccionar una categoría existente o escribir una nueva categoría.'])
                ->withInput();
        }

        $payload = $this->buildFoodPayload($validated, $categoryId, $request->boolean('is_active', true));
        $food = Food::create($payload);

        if ($food->food_exchange_group_id && $food->grams_per_equivalent && $food->grams_per_equivalent > 0) {
            $this->exchangeCalculator->updateFoodExchangeDefinition(
                $food,
                (float) $food->grams_per_equivalent,
                $food->portion_detail ?: $food->portion_type,
                auth()->id(),
                (int) $food->food_exchange_group_id
            );
        }

        if ($request->input('save_action') === 'create_another') {
            return redirect()
                ->route('admin.foods.create')
                ->with('success', 'Alimento "' . $food->name . '" registrado correctamente. Puedes agregar otro.');
        }

        return redirect()
            ->route('admin.foods.index')
            ->with('success', 'Alimento "' . $food->name . '" dado de alta correctamente.');
    }

    public function edit(Food $food)
    {
        $this->authorizeAdmin();

        $food->load(['exchangeGroup', 'exchangeSubgroup', 'currentExchangeDefinition', 'exchangeDefinitions' => fn ($q) => $q->orderByDesc('version')->limit(5)]);

        $categories = FoodCategory::orderBy('name')->get();
        $exchangeGroups = FoodExchangeGroup::with(['subgroups' => fn ($q) => $q->orderBy('name')])
            ->orderBy('sort_order')
            ->get();
        $subcategories = Food::whereNotNull('subcategory')
            ->where('subcategory', '!=', '')
            ->distinct()
            ->orderBy('subcategory')
            ->pluck('subcategory');

        return view('admin.foods.edit', compact('food', 'categories', 'exchangeGroups', 'subcategories'));
    }

    public function update(Request $request, Food $food)
    {
        $this->authorizeAdmin();

        $validated = $this->validateFoodRequest($request);
        $categoryId = $this->resolveCategoryId($validated);

        if (!$categoryId) {
            return back()
                ->withErrors(['food_category_id' => 'Debes seleccionar una categoría.'])
                ->withInput();
        }

        $oldGramsPerEq = (float) ($food->grams_per_equivalent ?? 0);
        $oldGroupId = (int) ($food->food_exchange_group_id ?? 0);

        $payload = $this->buildFoodPayload($validated, $categoryId, $request->boolean('is_active', true));
        $food->update($payload);

        $newGramsPerEq = (float) ($food->grams_per_equivalent ?? 0);
        $newGroupId = (int) ($food->food_exchange_group_id ?? 0);

        // Si cambió el grupo SMAE o los gramos por equivalente, versionar definición sin alterar planes publicados
        if (
            $newGroupId > 0
            && $newGramsPerEq > 0
            && (abs($newGramsPerEq - $oldGramsPerEq) >= 0.01 || $newGroupId !== $oldGroupId || !$food->currentExchangeDefinition()->exists())
        ) {
            $this->exchangeCalculator->updateFoodExchangeDefinition(
                $food,
                $newGramsPerEq,
                $food->portion_detail ?: $food->portion_type,
                auth()->id(),
                $newGroupId
            );
        }

        return redirect()
            ->route('admin.foods.index')
            ->with('success', 'Alimento "' . $food->name . '" actualizado correctamente.');
    }

    public function toggleActive(Food $food)
    {
        $this->authorizeAdmin();

        $food->update(['is_active' => !$food->is_active]);

        $statusLabel = $food->is_active ? 'activado' : 'desactivado';

        return back()->with('success', "Alimento \"{$food->name}\" {$statusLabel} correctamente.");
    }

    public function importExcel(Request $request, FoodExcelImportService $importer)
    {
        $this->authorizeAdmin();

        $request->validate([
            'excel_file' => 'required|file|extensions:xlsx|max:15360',
        ], [
            'excel_file.required' => 'Debes seleccionar un archivo Excel (.xlsx).',
            'excel_file.extensions' => 'El archivo debe ser un Excel válido con extensión .xlsx.',
            'excel_file.max' => 'El archivo no puede pesar más de 15 MB.',
        ]);

        try {
            $file = $request->file('excel_file');
            $stats = $importer->import($file->getRealPath() ?: $file->getPathname(), auth()->id());
        } catch (\Throwable $e) {
            return back()->withErrors(['excel_file' => 'No se pudo importar el Excel: ' . $e->getMessage()]);
        }

        return redirect()
            ->route('admin.foods.index')
            ->with('success', "Excel importado correctamente: {$stats['updated']} actualizados, {$stats['created']} nuevos, {$stats['definitions_synced']} equivalencias sincronizadas (Total en catálogo: {$stats['total_foods_in_db']}).");
    }

    public function destroy(Food $food)
    {
        $this->authorizeAdmin();

        $name = $food->name;
        $food->delete();

        return redirect()
            ->route('admin.foods.index')
            ->with('success', 'Alimento "' . $name . '" eliminado correctamente.');
    }

    protected function validateFoodRequest(Request $request): array
    {
        return $request->validate([
            'food_category_id' => 'nullable|exists:food_categories,id',
            'new_category_name' => 'nullable|string|max:120',
            'food_exchange_group_id' => 'nullable|exists:food_exchange_groups,id',
            'food_exchange_subgroup_id' => 'nullable|exists:food_exchange_subgroups,id',
            'subcategory' => 'nullable|string|max:120',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'state' => 'nullable|string|max:120',
            'portion_type' => 'required|string|max:100',
            'portion_detail' => 'nullable|string|max:255',
            'base_quantity' => 'required|numeric|min:0.01',
            'base_unit' => 'required|string|max:30',
            'gram_weight' => 'nullable|numeric|min:0',
            'gross_weight' => 'nullable|numeric|min:0',
            'edible_portion_pct' => 'nullable|numeric|min:0|max:100',
            'edible_weight' => 'nullable|numeric|min:0',
            'calories' => 'required|numeric|min:0',
            'protein' => 'required|numeric|min:0',
            'carbs' => 'required|numeric|min:0',
            'fat' => 'required|numeric|min:0',
            'fiber' => 'nullable|numeric|min:0',
            'sodium' => 'nullable|numeric|min:0',
            'grams_per_equivalent' => 'nullable|numeric|min:0.01',
            'equivalents_per_portion' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'El nombre del alimento es obligatorio.',
            'portion_type.required' => 'El tipo de porción es obligatorio.',
            'base_quantity.required' => 'La cantidad base es obligatoria.',
            'base_unit.required' => 'La unidad de medida base es obligatoria.',
            'calories.required' => 'Las calorías (kcal) son obligatorias.',
            'protein.required' => 'Los gramos de proteína son obligatorios.',
            'carbs.required' => 'Los gramos de carbohidratos son obligatorios.',
            'fat.required' => 'Los gramos de grasa son obligatorios.',
        ]);
    }

    protected function resolveCategoryId(array $validated): ?int
    {
        $categoryId = $validated['food_category_id'] ?? null;

        if (!empty($validated['new_category_name'])) {
            $newCatName = trim($validated['new_category_name']);
            $slug = Str::slug($newCatName);

            $existingCategory = FoodCategory::where('slug', $slug)
                ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($newCatName)])
                ->first();

            if ($existingCategory) {
                $categoryId = $existingCategory->id;
            } else {
                $createdCat = FoodCategory::create([
                    'name' => $newCatName,
                    'slug' => $slug,
                ]);
                $categoryId = $createdCat->id;
            }
        }

        return $categoryId ? (int) $categoryId : null;
    }

    protected function buildFoodPayload(array $validated, int $categoryId, bool $isActive): array
    {
        $gramWeight = isset($validated['gram_weight']) && $validated['gram_weight'] !== ''
            ? round((float) $validated['gram_weight'], 2)
            : null;
        $grossWeight = isset($validated['gross_weight']) && $validated['gross_weight'] !== ''
            ? round((float) $validated['gross_weight'], 2)
            : $gramWeight;
        $ediblePct = isset($validated['edible_portion_pct']) && $validated['edible_portion_pct'] !== ''
            ? round((float) $validated['edible_portion_pct'], 2)
            : null;

        $edibleWeight = isset($validated['edible_weight']) && $validated['edible_weight'] !== ''
            ? round((float) $validated['edible_weight'], 2)
            : ($grossWeight !== null && $ediblePct !== null ? round($grossWeight * ($ediblePct / 100), 2) : $gramWeight);

        $gramsPerEq = isset($validated['grams_per_equivalent']) && $validated['grams_per_equivalent'] !== ''
            ? round((float) $validated['grams_per_equivalent'], 2)
            : null;

        $eqPerPortion = isset($validated['equivalents_per_portion']) && $validated['equivalents_per_portion'] !== ''
            ? round((float) $validated['equivalents_per_portion'], 2)
            : ($edibleWeight !== null && $gramsPerEq && $gramsPerEq > 0 ? round($edibleWeight / $gramsPerEq, 2) : null);

        return [
            'food_category_id' => $categoryId,
            'food_exchange_group_id' => !empty($validated['food_exchange_group_id']) ? (int) $validated['food_exchange_group_id'] : null,
            'food_exchange_subgroup_id' => !empty($validated['food_exchange_subgroup_id']) ? (int) $validated['food_exchange_subgroup_id'] : null,
            'subcategory' => !empty($validated['subcategory']) ? trim($validated['subcategory']) : null,
            'name' => trim($validated['name']),
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
            'state' => !empty($validated['state']) ? trim($validated['state']) : 'Listo para consumo',
            'portion_type' => trim($validated['portion_type']),
            'portion_detail' => !empty($validated['portion_detail']) ? trim($validated['portion_detail']) : trim($validated['portion_type']),
            'base_quantity' => round((float) $validated['base_quantity'], 2),
            'base_unit' => trim($validated['base_unit']),
            'gram_weight' => $gramWeight,
            'gross_weight' => $grossWeight,
            'edible_portion_pct' => $ediblePct,
            'edible_weight' => $edibleWeight,
            'calories' => round((float) $validated['calories'], 2),
            'protein' => round((float) $validated['protein'], 2),
            'carbs' => round((float) $validated['carbs'], 2),
            'fat' => round((float) $validated['fat'], 2),
            'fiber' => round((float) ($validated['fiber'] ?? 0), 2),
            'sodium' => round((float) ($validated['sodium'] ?? 0), 2),
            'grams_per_equivalent' => $gramsPerEq,
            'equivalents_per_portion' => $eqPerPortion,
            'is_active' => $isActive,
        ];
    }
}
