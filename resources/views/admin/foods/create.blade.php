@extends('layouts.admin')

@section('header', 'Dar de Alta Alimento')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Top Back Link -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-gray-900">Registrar Nuevo Alimento en Catálogo</h2>
            <p class="text-sm text-gray-500">Permite registrar distintas presentaciones (crudo, cocido, escurrido) con sus propios valores nutricionales y equivalencia.</p>
        </div>
        <a href="{{ route('admin.foods.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-gray-900 bg-white border border-gray-300 rounded-lg px-3 py-2 shadow-2xs">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Volver al Catálogo</span>
        </a>
    </div>

    <div class="bg-white shadow-xs border border-gray-200 overflow-hidden rounded-xl">
        <form action="{{ route('admin.foods.store') }}" method="POST" class="p-6 space-y-6" id="create-food-form">
            @csrf

            <!-- 1. Clasificación y Nombre -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600 mb-4 pb-2 border-b border-gray-100">
                    1. Clasificación e Identificación del Alimento
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-6 gap-4">
                    <div class="sm:col-span-3">
                        <label for="food_category_id" class="block text-sm font-semibold text-gray-700 mb-1">
                            Categoría General <span class="text-red-500">*</span>
                        </label>
                        <select name="food_category_id" id="food_category_id"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none @error('food_category_id') border-red-500 @enderror">
                            <option value="">Seleccionar categoría existente...</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('food_category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('food_category_id')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="new_category_name" class="block text-sm font-semibold text-gray-700 mb-1">
                            O Crear Nueva Categoría <span class="text-xs font-normal text-gray-400">(opcional)</span>
                        </label>
                        <input type="text" name="new_category_name" id="new_category_name" value="{{ old('new_category_name') }}"
                            placeholder="Ej. Bebidas Deportivas"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-3">
                        <label for="food_exchange_group_id" class="block text-sm font-semibold text-gray-700 mb-1">
                            Grupo Alimenticio
                        </label>
                        <select name="food_exchange_group_id" id="food_exchange_group_id" onchange="filterSubgroups()"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                            <option value="">Seleccionar grupo alimenticio...</option>
                            @foreach($exchangeGroups as $grp)
                                <option value="{{ $grp->id }}" {{ old('food_exchange_group_id') == $grp->id ? 'selected' : '' }}>
                                    {{ $grp->name }} ({{ number_format($grp->calories_per_eq, 0) }} kcal/eq)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="food_exchange_subgroup_id" class="block text-sm font-semibold text-gray-700 mb-1">
                            Subgrupo Alimenticio
                        </label>
                        <select name="food_exchange_subgroup_id" id="food_exchange_subgroup_id"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                            <option value="">Sin subgrupo específico</option>
                            @foreach($exchangeGroups as $grp)
                                @foreach($grp->subgroups as $sub)
                                    <option value="{{ $sub->id }}" data-group="{{ $grp->id }}" {{ old('food_exchange_subgroup_id') == $sub->id ? 'selected' : '' }}>
                                        {{ $sub->name }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-4">
                        <label for="name" class="block text-sm font-semibold text-gray-700 mb-1">
                            Nombre del Alimento <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required
                            placeholder="Ej. Arroz integral cocido"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none @error('name') border-red-500 @enderror">
                        @error('name')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="subcategory" class="block text-sm font-semibold text-gray-700 mb-1">
                            Subcategoría
                        </label>
                        <input type="text" name="subcategory" id="subcategory" value="{{ old('subcategory') }}" list="subcategories-list"
                            placeholder="Ej. Aves, Cereales..."
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                        <datalist id="subcategories-list">
                            @foreach($subcategories as $sub)
                                <option value="{{ $sub }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div class="sm:col-span-6">
                        <label for="description" class="block text-sm font-semibold text-gray-700 mb-1">
                            Descripción <span class="text-xs font-normal text-gray-400">(opcional)</span>
                        </label>
                        <input type="text" name="description" id="description" value="{{ old('description') }}"
                            placeholder="Notas de preparación o características del alimento..."
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-6">
                        <label for="state" class="block text-sm font-semibold text-gray-700 mb-1">
                            Estado / Preparación
                        </label>
                        <div class="flex flex-wrap gap-2 mb-2">
                            @foreach(['Listo para consumo', 'Fresco / Crudo', 'Crudo', 'Cocido', 'Escurrido'] as $presetState)
                                <button type="button" onclick="document.getElementById('state').value = '{{ $presetState }}'"
                                    class="px-2.5 py-1 text-xs font-medium rounded-md border border-gray-200 bg-gray-50 text-gray-700 hover:bg-indigo-50 hover:border-indigo-200 hover:text-indigo-700 transition">
                                    {{ $presetState }}
                                </button>
                            @endforeach
                        </div>
                        <input type="text" name="state" id="state" value="{{ old('state', 'Listo para consumo') }}"
                            placeholder="Ej. Crudo, Cocido, Escurrido..."
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- 2. Porción, Peso Comestible y Equivalencia SMAE -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600 mb-4 pb-2 border-b border-gray-100">
                    2. Porción, Porción Comestible y Equivalente
                </h3>

                <div class="mb-4">
                    <span class="block text-xs font-semibold text-gray-500 uppercase mb-2">Seleccionar porción rápida:</span>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="applyPortionPreset('100 g', 100, 'g', 100, '100 g')"
                            class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">100 g</button>
                        <button type="button" onclick="applyPortionPreset('100 ml', 100, 'ml', 100, '100 ml')"
                            class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">100 ml</button>
                        <button type="button" onclick="applyPortionPreset('1 taza', 1, 'taza', 240, '1 taza (240 g)')"
                            class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">1 taza</button>
                        <button type="button" onclick="applyPortionPreset('1 cda', 1, 'cda', 15, '1 cda (15 g)')"
                            class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">1 cda</button>
                        <button type="button" onclick="applyPortionPreset('1 pieza', 1, 'pz', 100, '1 pieza (100 g)')"
                            class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">1 pieza</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label for="portion_type" class="block text-sm font-semibold text-gray-700 mb-1">
                            Etiqueta de Porción <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="portion_type" id="portion_type" value="{{ old('portion_type', '100 g') }}" required
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="base_quantity" class="block text-sm font-semibold text-gray-700 mb-1">
                            Cantidad Base <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.01" min="0.01" name="base_quantity" id="base_quantity" value="{{ old('base_quantity', 100) }}" required
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="base_unit" class="block text-sm font-semibold text-gray-700 mb-1">
                            Unidad de Medida <span class="text-red-500">*</span>
                        </label>
                        <select name="base_unit" id="base_unit"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                            @foreach(['g' => 'Gramos (g)', 'ml' => 'Mililitros (ml)', 'pz' => 'Pieza (pz)', 'taza' => 'Taza (taza)', 'cda' => 'Cucharada (cda)', 'porcion' => 'Porción (porcion)'] as $unitKey => $unitLabel)
                                <option value="{{ $unitKey }}" {{ old('base_unit', 'g') === $unitKey ? 'selected' : '' }}>
                                    {{ $unitLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="gram_weight" class="block text-sm font-semibold text-gray-700 mb-1">
                            Peso Bruto (g)
                        </label>
                        <input type="number" step="0.01" min="0" name="gram_weight" id="gram_weight" value="{{ old('gram_weight', 100) }}"
                            oninput="recalcSmaeWeights()"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="edible_portion_pct" class="block text-sm font-semibold text-gray-700 mb-1">
                            Porción Comestible (%)
                        </label>
                        <input type="number" step="0.01" min="0" max="100" name="edible_portion_pct" id="edible_portion_pct" value="{{ old('edible_portion_pct', 100) }}"
                            oninput="recalcSmaeWeights()"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="edible_weight" class="block text-sm font-semibold text-gray-700 mb-1">
                            Peso Comestible (g)
                        </label>
                        <input type="number" step="0.01" min="0" name="edible_weight" id="edible_weight" value="{{ old('edible_weight', 100) }}"
                            oninput="recalcEquivalentsPerPortion()"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="grams_per_equivalent" class="block text-sm font-semibold text-indigo-700 mb-1">
                            Gramos para 1 Eq (g)
                        </label>
                        <input type="number" step="0.01" min="0.01" name="grams_per_equivalent" id="grams_per_equivalent" value="{{ old('grams_per_equivalent') }}"
                            oninput="recalcEquivalentsPerPortion()"
                            placeholder="Ej. 47"
                            class="w-full rounded-lg border border-indigo-300 bg-indigo-50/40 px-3 py-2 text-sm font-semibold text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="equivalents_per_portion" class="block text-sm font-semibold text-gray-700 mb-1">
                            Equivalentes / Porción
                        </label>
                        <input type="number" step="0.01" min="0" name="equivalents_per_portion" id="equivalents_per_portion" value="{{ old('equivalents_per_portion') }}"
                            placeholder="Auto"
                            class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-4">
                        <label for="portion_detail" class="block text-sm font-semibold text-gray-700 mb-1">
                            Detalle de Porción
                        </label>
                        <input type="text" name="portion_detail" id="portion_detail" value="{{ old('portion_detail', '100 g') }}"
                            placeholder="Ej. 1/4 taza cocido (47 g)"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- 3. Macronutrientes y Fibra -->
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 pb-2 border-b border-gray-100 gap-2">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600">
                        3. Macronutrientes, Fibra y Sodio (por porción base)
                    </h3>
                    <button type="button" onclick="autoCalculateKcal()"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition">
                        <span>Autocalcular Kcal (4P + 4C + 9G)</span>
                    </button>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
                    <div class="bg-orange-50/60 border border-orange-200 rounded-xl p-3">
                        <label for="calories" class="block text-xs font-bold uppercase text-orange-700 mb-1">Kcal *</label>
                        <input type="number" step="0.01" min="0" name="calories" id="calories" value="{{ old('calories', 0) }}" required
                            class="w-full rounded-lg border border-orange-300 bg-white px-2.5 py-2 text-sm font-bold text-gray-900 focus:outline-none">
                    </div>

                    <div class="bg-blue-50/60 border border-blue-200 rounded-xl p-3">
                        <label for="protein" class="block text-xs font-bold uppercase text-blue-700 mb-1">Prot (g) *</label>
                        <input type="number" step="0.01" min="0" name="protein" id="protein" value="{{ old('protein', 0) }}" required oninput="updateFormulaHint()"
                            class="w-full rounded-lg border border-blue-300 bg-white px-2.5 py-2 text-sm font-bold text-gray-900 focus:outline-none">
                    </div>

                    <div class="bg-emerald-50/60 border border-emerald-200 rounded-xl p-3">
                        <label for="carbs" class="block text-xs font-bold uppercase text-emerald-700 mb-1">Carbs (g) *</label>
                        <input type="number" step="0.01" min="0" name="carbs" id="carbs" value="{{ old('carbs', 0) }}" required oninput="updateFormulaHint()"
                            class="w-full rounded-lg border border-emerald-300 bg-white px-2.5 py-2 text-sm font-bold text-gray-900 focus:outline-none">
                    </div>

                    <div class="bg-amber-50/60 border border-amber-200 rounded-xl p-3">
                        <label for="fat" class="block text-xs font-bold uppercase text-amber-700 mb-1">Grasas (g) *</label>
                        <input type="number" step="0.01" min="0" name="fat" id="fat" value="{{ old('fat', 0) }}" required oninput="updateFormulaHint()"
                            class="w-full rounded-lg border border-amber-300 bg-white px-2.5 py-2 text-sm font-bold text-gray-900 focus:outline-none">
                    </div>

                    <div class="bg-lime-50/60 border border-lime-200 rounded-xl p-3">
                        <label for="fiber" class="block text-xs font-bold uppercase text-lime-700 mb-1">Fibra (g)</label>
                        <input type="number" step="0.01" min="0" name="fiber" id="fiber" value="{{ old('fiber', 0) }}"
                            class="w-full rounded-lg border border-lime-300 bg-white px-2.5 py-2 text-sm font-bold text-gray-900 focus:outline-none">
                    </div>

                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                        <label for="sodium" class="block text-xs font-bold uppercase text-slate-600 mb-1">Sodio (mg)</label>
                        <input type="number" step="0.01" min="0" name="sodium" id="sodium" value="{{ old('sodium', 0) }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm font-bold text-gray-900 focus:outline-none">
                    </div>
                </div>
                <p id="formula-hint" class="text-xs text-gray-500 mt-2">
                    Estimación calórica por macros: <span class="font-semibold text-gray-700">0.0 kcal</span>
                </p>
            </div>

            <!-- Estado activo -->
            <div class="flex items-center gap-2 pt-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', 1) ? 'checked' : '' }}
                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                <label for="is_active" class="text-sm font-semibold text-gray-700">Alimento activo en el catálogo</label>
            </div>

            <!-- Botones de Acción -->
            <div class="pt-4 border-t border-gray-200 flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('admin.foods.index') }}"
                    class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2.5 px-4 rounded-lg text-sm transition">
                    Cancelar
                </a>
                <button type="submit" name="save_action" value="create_another"
                    class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-semibold py-2.5 px-4 rounded-lg text-sm transition">
                    Guardar y Agregar Otro
                </button>
                <button type="submit" name="save_action" value="save"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-5 rounded-lg text-sm shadow-xs transition">
                    Guardar Alimento
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function applyPortionPreset(portionType, baseQty, baseUnit, gramWeight, detail) {
        document.getElementById('portion_type').value = portionType;
        document.getElementById('base_quantity').value = baseQty;
        document.getElementById('base_unit').value = baseUnit;
        document.getElementById('gram_weight').value = gramWeight;
        document.getElementById('portion_detail').value = detail;
        recalcSmaeWeights();
    }

    function recalcSmaeWeights() {
        const gw = parseFloat(document.getElementById('gram_weight').value);
        const pct = parseFloat(document.getElementById('edible_portion_pct').value);
        if (!isNaN(gw) && !isNaN(pct)) {
            document.getElementById('edible_weight').value = (gw * pct / 100).toFixed(2);
            recalcEquivalentsPerPortion();
        }
    }

    function recalcEquivalentsPerPortion() {
        const ew = parseFloat(document.getElementById('edible_weight').value);
        const gpe = parseFloat(document.getElementById('grams_per_equivalent').value);
        if (!isNaN(ew) && !isNaN(gpe) && gpe > 0) {
            document.getElementById('equivalents_per_portion').value = (ew / gpe).toFixed(2);
        }
    }

    function filterSubgroups() {
        const groupId = document.getElementById('food_exchange_group_id').value;
        const subSelect = document.getElementById('food_exchange_subgroup_id');
        Array.from(subSelect.options).forEach(opt => {
            if (!opt.value) return;
            const match = !groupId || opt.dataset.group === groupId;
            opt.hidden = !match;
            if (!match && opt.selected) {
                subSelect.value = '';
            }
        });
    }

    function computeFormulaKcal() {
        const p = parseFloat(document.getElementById('protein').value) || 0;
        const c = parseFloat(document.getElementById('carbs').value) || 0;
        const f = parseFloat(document.getElementById('fat').value) || 0;
        return Math.round(((p * 4) + (c * 4) + (f * 9)) * 10) / 10;
    }

    function updateFormulaHint() {
        const kcal = computeFormulaKcal();
        const hint = document.getElementById('formula-hint');
        if (hint) {
            hint.innerHTML = 'Estimación calórica por macros: <span class="font-semibold text-gray-800">' + kcal.toFixed(1) + ' kcal</span>';
        }
    }

    function autoCalculateKcal() {
        document.getElementById('calories').value = computeFormulaKcal();
        updateFormulaHint();
    }

    document.addEventListener('DOMContentLoaded', filterSubgroups);
</script>
@endpush
