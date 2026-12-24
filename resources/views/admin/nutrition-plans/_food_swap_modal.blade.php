@php
    $swapMode = $swapMode ?? 'persist'; // 'persist' (Detalle del Plan - Coach) | 'preview' (Vista Paciente - Simulación)
@endphp

<!-- Modal de Intercambio de Alimento -->
<div id="foodSwapModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[88vh] flex flex-col overflow-hidden">
        <!-- Header -->
        <div class="px-6 py-4 bg-gradient-to-r from-indigo-600 to-violet-600 text-white flex items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-extrabold flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    Intercambiar Alimento
                </h3>
                <p id="swapModalSubtitle" class="text-xs text-indigo-100 mt-0.5">
                    Calculando gramos equivalentes automáticamente...
                </p>
            </div>
            <button type="button" onclick="closeFoodSwapModal()" class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/15 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Alimento Actual + Controles -->
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 space-y-3">
            <div id="swapSourceSummary" class="bg-white rounded-xl border border-slate-200 p-3.5 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Alimento actual</span>
                    <p id="swapSourceName" class="text-sm font-bold text-slate-900">—</p>
                    <p id="swapSourceMacros" class="text-xs text-slate-500 mt-0.5">—</p>
                </div>
                <div id="swapTargetBadge" class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                    Igualando: —
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div class="sm:col-span-2 relative">
                    <input type="text" id="swapSearchInput"
                        placeholder="Buscar alternativa (ej. papa, camote, avena, tortilla...)"
                        class="w-full pl-9 pr-3 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <div>
                    <select id="swapMatchBySelect"
                        class="w-full py-2 px-3 text-sm bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 font-medium text-slate-700">
                        <option value="auto">Auto (Macro principal)</option>
                        <option value="carbs">Igualar Carbohidratos</option>
                        <option value="protein">Igualar Proteína</option>
                        <option value="fat">Igualar Grasas</option>
                        <option value="calories">Igualar Calorías</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Lista de Sugerencias -->
        <div id="swapSuggestionsList" class="flex-1 overflow-y-auto px-6 py-4 space-y-2.5">
            <div class="py-10 text-center text-sm text-slate-400">Cargando alternativas equivalentes...</div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
            <span>
                @if($swapMode === 'preview')
                    Modo vista previa: puedes probar intercambios sin alterar el plan guardado.
                @else
                    Al aplicar, se actualizará el alimento en la comida y se recalcularán los totales del plan.
                @endif
            </span>
            <button type="button" onclick="closeFoodSwapModal()" class="px-4 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold transition">
                Cerrar
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const SWAP_MODE = @json($swapMode);
    const PLAN_ID = @json($nutritionPlan->id);
    const CSRF_TOKEN = @json(csrf_token());
    const SUGGESTIONS_URL_TPL = @json(route('admin.nutrition-plans.meal-foods.swap-suggestions', ['nutrition_plan' => $nutritionPlan->id, 'mealFood' => '__ID__']));
    const APPLY_URL_TPL = @json(route('admin.nutrition-plans.meal-foods.swap', ['nutrition_plan' => $nutritionPlan->id, 'mealFood' => '__ID__']));

    let currentMealFoodId = null;
    let searchDebounce = null;
    let lastSuggestionsData = null;

    const modal = document.getElementById('foodSwapModal');
    const searchInput = document.getElementById('swapSearchInput');
    const matchSelect = document.getElementById('swapMatchBySelect');
    const listEl = document.getElementById('swapSuggestionsList');
    const sourceNameEl = document.getElementById('swapSourceName');
    const sourceMacrosEl = document.getElementById('swapSourceMacros');
    const targetBadgeEl = document.getElementById('swapTargetBadge');
    const subtitleEl = document.getElementById('swapModalSubtitle');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    async function fetchSuggestions() {
        if (!currentMealFoodId) return;
        listEl.innerHTML = '<div class="py-10 text-center text-sm text-slate-500">Calculando porciones equivalentes...</div>';

        const url = new URL(SUGGESTIONS_URL_TPL.replace('__ID__', currentMealFoodId), window.location.origin);
        url.searchParams.set('match_by', matchSelect.value || 'auto');
        if (searchInput.value.trim() !== '') {
            url.searchParams.set('q', searchInput.value.trim());
        }

        try {
            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) throw new Error('No se pudieron cargar las alternativas.');
            const data = await res.json();
            lastSuggestionsData = data;
            renderSuggestions(data);
        } catch (err) {
            listEl.innerHTML = `<div class="py-8 text-center text-sm text-rose-600 font-medium">${escapeHtml(err.message)}</div>`;
        }
    }

    function renderSuggestions(data) {
        const mf = data.meal_food;
        sourceNameEl.textContent = `${mf.name} — ${mf.serving_size} ${mf.serving_unit}`;
        sourceMacrosEl.textContent = `${mf.calories} kcal · Prot: ${mf.protein}g · Carbs: ${mf.carbs}g · Grasas: ${mf.fat}g · Grupo: ${mf.group_name}`;
        targetBadgeEl.textContent = `Igualando ${data.match_label}: ${data.target_value} ${data.target_unit}`;
        subtitleEl.textContent = `Ajuste automático de gramos para igualar ${data.match_label.toLowerCase()} (${data.target_value} ${data.target_unit})`;

        if (!data.suggestions || data.suggestions.length === 0) {
            listEl.innerHTML = '<div class="py-10 text-center text-sm text-slate-500">No se encontraron alternativas equivalentes con este filtro. Prueba buscando otro alimento o cambiando el criterio.</div>';
            return;
        }

        listEl.innerHTML = data.suggestions.map((item, idx) => {
            const deltaSign = item.delta_calories > 0 ? '+' : '';
            const deltaClass = Math.abs(item.delta_calories) <= 25
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : 'bg-amber-50 text-amber-700 border-amber-200';
            const authBadge = item.is_authorized
                ? '<span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-violet-100 text-violet-800 border border-violet-200">Autorizado</span>'
                : '';
            const eqText = item.equivalents ? ` · ${item.equivalents} eq` : '';

            return `
                <div class="p-3.5 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-bold text-sm text-slate-900">${escapeHtml(item.display_name)}</span>
                            ${authBadge}
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full border ${deltaClass}">
                                ${deltaSign}${item.delta_calories} kcal
                            </span>
                        </div>
                        <div class="text-xs text-slate-600 flex flex-wrap items-center gap-x-2.5 gap-y-0.5">
                            <span class="font-extrabold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-100">
                                ${item.adjusted_grams} g${eqText}
                            </span>
                            <span><strong>${item.calories}</strong> kcal</span>
                            <span>P: <strong>${item.protein}g</strong></span>
                            <span>C: <strong>${item.carbs}g</strong></span>
                            <span>G: <strong>${item.fat}g</strong></span>
                        </div>
                        <div class="text-[11px] text-slate-400">
                            Por 100 g: ${item.per_100g.calories} kcal · P ${item.per_100g.protein}g · C ${item.per_100g.carbs}g · G ${item.per_100g.fat}g
                        </div>
                    </div>
                    <button type="button"
                        onclick="selectFoodSwapOption(${idx})"
                        class="shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition cursor-pointer">
                        ${SWAP_MODE === 'preview' ? 'Probar cambio' : 'Intercambiar'}
                    </button>
                </div>
            `;
        }).join('');
    }

    window.openFoodSwapModal = function (mealFoodId) {
        currentMealFoodId = mealFoodId;
        searchInput.value = '';
        matchSelect.value = 'auto';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        fetchSuggestions();
        setTimeout(() => searchInput.focus(), 100);
    };

    window.closeFoodSwapModal = function () {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        currentMealFoodId = null;
    };

    window.selectFoodSwapOption = async function (index) {
        if (!lastSuggestionsData || !lastSuggestionsData.suggestions[index]) return;
        const item = lastSuggestionsData.suggestions[index];

        if (SWAP_MODE === 'preview') {
            applyPreviewSwap(currentMealFoodId, item);
            closeFoodSwapModal();
            return;
        }

        const url = APPLY_URL_TPL.replace('__ID__', currentMealFoodId);
        listEl.innerHTML = '<div class="py-10 text-center text-sm text-indigo-600 font-semibold">Aplicando intercambio y recalculando totales del plan...</div>';

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    replacement_food_id: item.food_id,
                    match_by: matchSelect.value || 'auto',
                    custom_grams: item.adjusted_grams,
                }),
            });

            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Error al aplicar el intercambio.');

            closeFoodSwapModal();
            if (typeof Swal !== 'undefined') {
                await Swal.fire({
                    icon: 'success',
                    title: 'Alimento intercambiado',
                    text: json.message,
                    timer: 1800,
                    showConfirmButton: false,
                });
            }
            window.location.reload();
        } catch (err) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Error', text: err.message });
            } else {
                alert(err.message);
            }
            fetchSuggestions();
        }
    };

    function applyPreviewSwap(mealFoodId, item) {
        const row = document.querySelector(`[data-preview-meal-food="${mealFoodId}"]`);
        if (!row) return;
        if (!row.dataset.originalHtml) {
            row.dataset.originalHtml = row.innerHTML;
        }
        const nameEl = row.querySelector('[data-preview-name]');
        const portionEl = row.querySelector('[data-preview-portion]');
        const kcalEl = row.querySelector('[data-preview-kcal]');
        const badgeEl = row.querySelector('[data-preview-swapped-badge]');
        if (nameEl) nameEl.textContent = item.display_name;
        if (portionEl) portionEl.textContent = `(${item.adjusted_grams} g · P:${item.protein}g C:${item.carbs}g G:${item.fat}g)`;
        if (kcalEl) kcalEl.textContent = `${Math.round(item.calories)} kcal`;
        if (badgeEl) {
            badgeEl.classList.remove('hidden');
            badgeEl.classList.add('inline-flex');
        }
    }

    window.revertPreviewSwap = function (mealFoodId) {
        const row = document.querySelector(`[data-preview-meal-food="${mealFoodId}"]`);
        if (row && row.dataset.originalHtml) {
            row.innerHTML = row.dataset.originalHtml;
        }
    };

    searchInput.addEventListener('input', function () {
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(fetchSuggestions, 260);
    });

    matchSelect.addEventListener('change', fetchSuggestions);

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeFoodSwapModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeFoodSwapModal();
        }
    });
})();
</script>
