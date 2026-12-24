@php
    $currentModality = old('modality', isset($nutritionPlan) ? ($nutritionPlan->modality ?: 'grams') : 'grams');
    $currentStatus = old('status', isset($nutritionPlan) ? ($nutritionPlan->status ?: 'published') : 'published');
    $currentTargetFiber = old('target_fiber', isset($nutritionPlan) ? $nutritionPlan->target_fiber : '');

    $initialDailyExchanges = [];
    if (old('plan_exchanges_data')) {
        $initialDailyExchanges = json_decode(old('plan_exchanges_data'), true) ?: [];
    } elseif (isset($nutritionPlan) && $nutritionPlan->relationLoaded('planExchanges')) {
        foreach ($nutritionPlan->planExchanges as $pe) {
            $initialDailyExchanges[$pe->food_exchange_group_id] = (float) $pe->daily_equivalents;
        }
    }

    $initialMealExchanges = [];
    if (old('meal_exchanges_data')) {
        $initialMealExchanges = json_decode(old('meal_exchanges_data'), true) ?: [];
    } elseif (isset($nutritionPlan) && $nutritionPlan->relationLoaded('meals') && $nutritionPlan->meals->isNotEmpty()) {
        foreach ($nutritionPlan->meals as $m) {
            $exMap = [];
            foreach ($m->exchanges->where('option', 1) as $ex) {
                $exMap[$ex->food_exchange_group_id] = (float) $ex->equivalents;
            }
            $initialMealExchanges[] = [
                'name' => $m->name,
                'time' => $m->time ? substr((string) $m->time, 0, 5) : '',
                'exchanges' => $exMap,
            ];
        }
    } else {
        $initialMealExchanges = [
            ['name' => 'Desayuno', 'time' => '08:00', 'exchanges' => []],
            ['name' => 'Colación', 'time' => '11:30', 'exchanges' => []],
            ['name' => 'Comida', 'time' => '14:30', 'exchanges' => []],
            ['name' => 'Cena', 'time' => '20:30', 'exchanges' => []],
        ];
    }

    $smaeGroupsPayload = $exchangeGroups->map(function ($g) {
        return [
            'id' => $g->id,
            'name' => $g->name,
            'short_name' => $g->short_name ?: $g->name,
            'color' => $g->color ?: '#4f46e5',
            'calories_per_eq' => (float) $g->calories_per_eq,
            'protein_per_eq' => (float) $g->protein_per_eq,
            'carbs_per_eq' => (float) $g->carbs_per_eq,
            'fat_per_eq' => (float) $g->fat_per_eq,
            'fiber_per_eq' => (float) $g->fiber_per_eq,
        ];
    })->values()->all();
@endphp

<!-- STEP 3.5: Modalidad del Plan y Sistema SMAE por Equivalentes -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 sm:p-8 space-y-6 transition-all hover:shadow-md" id="smae-builder-card">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
        <div class="flex items-center gap-3">
            <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 font-bold text-sm border border-emerald-200">EQ</span>
            <div>
                <h3 class="text-lg font-bold text-slate-900">Modalidad del Plan y Sistema de Equivalentes</h3>
                <p class="text-xs text-slate-500">Elige diseñar el plan por gramos, por equivalentes o combinado (alimentos fijos + equivalentes).</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div>
                <label for="smae_status" class="block text-[11px] font-bold uppercase text-slate-500 mb-0.5">Estado de Publicación</label>
                <select name="status" id="smae_status"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:outline-none">
                    <option value="published" {{ $currentStatus === 'published' ? 'selected' : '' }}>Publicado (visible para paciente)</option>
                    <option value="draft" {{ $currentStatus === 'draft' ? 'selected' : '' }}>Borrador (solo nutriólogo/coach)</option>
                </select>
            </div>
            <div>
                <label for="target_fiber" class="block text-[11px] font-bold uppercase text-slate-500 mb-0.5">Fibra Objetivo (g)</label>
                <input type="number" step="0.5" min="0" name="target_fiber" id="target_fiber" value="{{ $currentTargetFiber }}"
                    placeholder="Ej. 25"
                    class="w-24 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:outline-none">
            </div>
        </div>
    </div>

    <!-- Selector de 3 Modalidades -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <label class="smae-modality-card cursor-pointer rounded-xl border-2 p-4 transition-all {{ $currentModality === 'grams' ? 'border-indigo-600 bg-indigo-50/50' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-start gap-3">
                <input type="radio" name="modality" value="grams" {{ $currentModality === 'grams' ? 'checked' : '' }}
                    onchange="smaeSetModality('grams')" class="mt-1 text-indigo-600 focus:ring-indigo-500">
                <div>
                    <div class="text-sm font-bold text-slate-900">Modalidad A: Por Gramos</div>
                    <p class="text-xs text-slate-500 mt-0.5">Alimentos específicos con cantidades exactas y hasta 2 opciones de menú.</p>
                </div>
            </div>
        </label>

        <label class="smae-modality-card cursor-pointer rounded-xl border-2 p-4 transition-all {{ $currentModality === 'equivalents' ? 'border-emerald-600 bg-emerald-50/50' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-start gap-3">
                <input type="radio" name="modality" value="equivalents" {{ $currentModality === 'equivalents' ? 'checked' : '' }}
                    onchange="smaeSetModality('equivalents')" class="mt-1 text-emerald-600 focus:ring-emerald-500">
                <div>
                    <div class="text-sm font-bold text-slate-900">Modalidad B: Por Equivalentes</div>
                    <p class="text-xs text-slate-500 mt-0.5">Equivalentes diarios distribuidos manual o automáticamente por comida.</p>
                </div>
            </div>
        </label>

        <label class="smae-modality-card cursor-pointer rounded-xl border-2 p-4 transition-all {{ $currentModality === 'combined' ? 'border-violet-600 bg-violet-50/50' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-start gap-3">
                <input type="radio" name="modality" value="combined" {{ $currentModality === 'combined' ? 'checked' : '' }}
                    onchange="smaeSetModality('combined')" class="mt-1 text-violet-600 focus:ring-violet-500">
                <div>
                    <div class="text-sm font-bold text-slate-900">Modalidad C: Combinado</div>
                    <p class="text-xs text-slate-500 mt-0.5">Combina alimentos fijos en gramos + equivalentes intercambiables.</p>
                </div>
            </div>
        </label>
    </div>

    @error('plan_exchanges_data')
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
            {{ $message }}
        </div>
    @enderror

    <!-- Hidden payloads for backend persistence -->
    <input type="hidden" name="plan_exchanges_data" id="input_plan_exchanges_data">
    <input type="hidden" name="meal_exchanges_data" id="input_meal_exchanges_data">

    <!-- Panel SMAE (visible en equivalents y combined) -->
    <div id="smae-workspace" class="{{ $currentModality === 'grams' ? 'hidden' : '' }} space-y-6 pt-2">
        <!-- 1. Equivalentes Diarios y Controles de Distribución -->
        <div class="bg-slate-50/80 border border-slate-200 rounded-xl p-4 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h4 class="text-sm font-bold text-slate-900">1. Equivalentes Diarios por Grupo Alimenticio</h4>
                    <p class="text-xs text-slate-500">Admite fracciones decimales (0.25, 0.5, 0.75, 1, 1.5, 2).</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="text-xs font-semibold text-slate-600">Paso:</label>
                    <select id="smae_auto_step" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                        <option value="0.5" selected>0.5 eq</option>
                        <option value="0.25">0.25 eq</option>
                        <option value="1">1.0 eq</option>
                    </select>
                    <button type="button" onclick="smaeAutoDistribute()"
                        class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-1.5 px-3.5 rounded-lg text-xs shadow-xs transition">
                        <span>Distribución Automática</span>
                    </button>
                    <button type="button" onclick="smaeCalculateBackend()"
                        class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-1.5 px-3.5 rounded-lg text-xs shadow-xs transition">
                        <span>Calcular Nutrientes</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                @foreach($exchangeGroups as $grp)
                    <div class="bg-white border border-slate-200 rounded-lg p-2.5 flex flex-col justify-between gap-1">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $grp->color ?: '#4f46e5' }}"></span>
                            <span class="text-xs font-bold text-slate-800 truncate" title="{{ $grp->name }}">{{ $grp->short_name ?: $grp->name }}</span>
                        </div>
                        <div class="text-[10px] text-slate-400">
                            {{ number_format($grp->calories_per_eq, 0) }} kcal · P{{ number_format($grp->protein_per_eq, 0) }} C{{ number_format($grp->carbs_per_eq, 0) }} G{{ number_format($grp->fat_per_eq, 0) }}
                        </div>
                        <input type="number" step="0.25" min="0"
                            data-group-id="{{ $grp->id }}"
                            class="smae-daily-input w-full rounded-md border border-slate-300 px-2 py-1 text-xs font-bold text-slate-900 focus:border-indigo-500 focus:outline-none"
                            value="{{ $initialDailyExchanges[$grp->id] ?? 0 }}"
                            oninput="smaeOnDailyChange({{ $grp->id }}, this.value)">
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 2. Matriz de Distribución por Tiempos de Comida -->
        <div class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm font-bold text-slate-900">2. Distribución por Tiempos de Comida (Editable)</h4>
                    <p class="text-xs text-slate-500">La suma horizontal de cada grupo debe coincidir exactamente con el equivalente diario.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="smaeAddMealColumn()"
                        class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 transition">
                        + Agregar Tiempo
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="min-w-full divide-y divide-slate-200 text-xs" id="smae-matrix-table">
                    <thead class="bg-slate-50" id="smae-matrix-head"></thead>
                    <tbody class="bg-white divide-y divide-slate-100" id="smae-matrix-body"></tbody>
                </table>
            </div>

            <div id="smae-validation-banner" class="hidden rounded-xl p-3 text-xs font-semibold"></div>
        </div>

        <!-- 3. Calculadora Nutricional Sincronizada con Laravel -->
        <div class="bg-slate-900 text-white rounded-xl p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm font-bold text-white">3. Calculadora Nutricional (Validada en Laravel)</h4>
                    <p class="text-xs text-slate-400">Compara el total calculado (gramos + equivalentes sin doble conteo) contra tus objetivos.</p>
                </div>
                <span id="smae-calc-badge" class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                    Listo para calcular
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3" id="smae-calc-summary">
                <div class="bg-white/5 border border-white/10 rounded-lg p-3">
                    <div class="text-[11px] text-slate-400 uppercase font-semibold">Calorías</div>
                    <div class="text-lg font-extrabold text-orange-400" id="smae_res_kcal">0</div>
                    <div class="text-[11px] text-slate-400" id="smae_diff_kcal">Obj: —</div>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-lg p-3">
                    <div class="text-[11px] text-slate-400 uppercase font-semibold">Proteína</div>
                    <div class="text-lg font-extrabold text-sky-400" id="smae_res_prot">0 g</div>
                    <div class="text-[11px] text-slate-400" id="smae_diff_prot">Obj: —</div>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-lg p-3">
                    <div class="text-[11px] text-slate-400 uppercase font-semibold">Carbohidratos</div>
                    <div class="text-lg font-extrabold text-emerald-400" id="smae_res_carbs">0 g</div>
                    <div class="text-[11px] text-slate-400" id="smae_diff_carbs">Obj: —</div>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-lg p-3">
                    <div class="text-[11px] text-slate-400 uppercase font-semibold">Grasas</div>
                    <div class="text-lg font-extrabold text-amber-400" id="smae_res_fat">0 g</div>
                    <div class="text-[11px] text-slate-400" id="smae_diff_fat">Obj: —</div>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-lg p-3">
                    <div class="text-[11px] text-slate-400 uppercase font-semibold">Fibra / Eq</div>
                    <div class="text-lg font-extrabold text-lime-400" id="smae_res_fiber">0 g</div>
                    <div class="text-[11px] text-slate-400" id="smae_res_eq">0 eq totales</div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const SMAE_GROUPS = @json($smaeGroupsPayload);

    let smaeState = {
        modality: @json($currentModality),
        daily: @json($initialDailyExchanges),
        meals: @json($initialMealExchanges),
    };

    function smaeSetModality(mod) {
        smaeState.modality = mod;
        const ws = document.getElementById('smae-workspace');
        if (ws) {
            ws.classList.toggle('hidden', mod === 'grams');
        }
        document.querySelectorAll('.smae-modality-card').forEach(card => {
            const radio = card.querySelector('input[type="radio"]');
            card.classList.remove('border-indigo-600', 'bg-indigo-50/50', 'border-emerald-600', 'bg-emerald-50/50', 'border-violet-600', 'bg-violet-50/50');
            card.classList.add('border-slate-200');
            if (radio && radio.checked) {
                card.classList.remove('border-slate-200');
                if (mod === 'grams') card.classList.add('border-indigo-600', 'bg-indigo-50/50');
                if (mod === 'equivalents') card.classList.add('border-emerald-600', 'bg-emerald-50/50');
                if (mod === 'combined') card.classList.add('border-violet-600', 'bg-violet-50/50');
            }
        });
        if (mod !== 'grams') {
            smaeRenderMatrix();
            smaeSyncHiddenInputs();
            smaeCalculateBackend();
        }
    }

    function smaeOnDailyChange(groupId, rawVal) {
        const val = parseFloat(rawVal) || 0;
        if (val > 0) {
            smaeState.daily[groupId] = Math.round(val * 100) / 100;
        } else {
            delete smaeState.daily[groupId];
        }
        smaeRenderMatrix();
        smaeSyncHiddenInputs();
    }

    function smaeAddMealColumn() {
        const idx = smaeState.meals.length + 1;
        smaeState.meals.push({ name: 'Comida ' + idx, time: '', exchanges: {} });
        smaeRenderMatrix();
        smaeSyncHiddenInputs();
    }

    function smaeRemoveMealColumn(idx) {
        if (smaeState.meals.length <= 1) return;
        smaeState.meals.splice(idx, 1);
        smaeRenderMatrix();
        smaeSyncHiddenInputs();
    }

    function smaeOnCellChange(mealIdx, groupId, rawVal) {
        const val = parseFloat(rawVal) || 0;
        if (!smaeState.meals[mealIdx].exchanges) {
            smaeState.meals[mealIdx].exchanges = {};
        }
        if (val > 0) {
            smaeState.meals[mealIdx].exchanges[groupId] = Math.round(val * 100) / 100;
        } else {
            delete smaeState.meals[mealIdx].exchanges[groupId];
        }
        smaeUpdateRowValidation();
        smaeSyncHiddenInputs();
    }

    function smaeRenderMatrix() {
        const thead = document.getElementById('smae-matrix-head');
        const tbody = document.getElementById('smae-matrix-body');
        if (!thead || !tbody) return;

        let headHtml = '<tr><th class="px-3 py-2.5 text-left font-bold text-slate-600">Grupo Alimenticio</th>';
        smaeState.meals.forEach((meal, idx) => {
            headHtml += `<th class="px-2 py-2 text-center font-bold text-slate-700 min-w-[110px]">
                <div class="flex items-center justify-center gap-1">
                    <input type="text" value="${(meal.name || '').replace(/"/g, '&quot;')}"
                        oninput="smaeState.meals[${idx}].name = this.value; smaeSyncHiddenInputs();"
                        class="w-24 text-center rounded border border-slate-200 bg-white px-1.5 py-0.5 text-xs font-bold text-slate-800">
                    ${smaeState.meals.length > 1 ? `<button type="button" onclick="smaeRemoveMealColumn(${idx})" class="text-rose-500 hover:text-rose-700 font-bold" title="Quitar">&times;</button>` : ''}
                </div>
            </th>`;
        });
        headHtml += '<th class="px-2 py-2 text-center font-bold text-indigo-700">Diario</th><th class="px-2 py-2 text-center font-bold text-slate-700">Cuadre</th></tr>';
        thead.innerHTML = headHtml;

        const activeGroups = SMAE_GROUPS.filter(g => (parseFloat(smaeState.daily[g.id]) || 0) > 0);
        if (activeGroups.length === 0) {
            tbody.innerHTML = `<tr><td colspan="${smaeState.meals.length + 3}" class="px-4 py-6 text-center text-slate-400">Ingresa al menos un grupo con equivalentes diarios arriba para habilitar la matriz de distribución.</td></tr>`;
            smaeUpdateRowValidation();
            return;
        }

        let bodyHtml = '';
        activeGroups.forEach(g => {
            const dailyVal = parseFloat(smaeState.daily[g.id]) || 0;
            bodyHtml += `<tr>
                <td class="px-3 py-2 font-semibold text-slate-800 whitespace-nowrap">
                    <span class="inline-block w-2 h-2 rounded-full mr-1.5" style="background-color:${g.color}"></span>${g.short_name}
                </td>`;
            smaeState.meals.forEach((meal, idx) => {
                const cellVal = (meal.exchanges && meal.exchanges[g.id]) ? meal.exchanges[g.id] : 0;
                bodyHtml += `<td class="px-2 py-1.5 text-center">
                    <input type="number" step="0.25" min="0" value="${cellVal}"
                        oninput="smaeOnCellChange(${idx}, ${g.id}, this.value)"
                        class="w-16 text-center rounded-md border border-slate-300 px-1.5 py-1 text-xs font-semibold text-slate-900 focus:border-indigo-500 focus:outline-none">
                </td>`;
            });
            bodyHtml += `<td class="px-2 py-2 text-center font-bold text-indigo-700">${dailyVal.toFixed(2)}</td>
                <td class="px-2 py-2 text-center" id="smae-cuadre-${g.id}"></td></tr>`;
        });
        tbody.innerHTML = bodyHtml;
        smaeUpdateRowValidation();
    }

    function smaeUpdateRowValidation() {
        const banner = document.getElementById('smae-validation-banner');
        const activeGroups = SMAE_GROUPS.filter(g => (parseFloat(smaeState.daily[g.id]) || 0) > 0);
        let mismatches = [];

        activeGroups.forEach(g => {
            const expected = Math.round((parseFloat(smaeState.daily[g.id]) || 0) * 100) / 100;
            let sum = 0;
            smaeState.meals.forEach(m => {
                sum += parseFloat((m.exchanges && m.exchanges[g.id]) || 0);
            });
            sum = Math.round(sum * 100) / 100;
            const diff = Math.round((sum - expected) * 100) / 100;
            const cell = document.getElementById('smae-cuadre-' + g.id);
            if (cell) {
                if (Math.abs(diff) < 0.01) {
                    cell.innerHTML = '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">OK</span>';
                } else {
                    const sign = diff > 0 ? '+' : '';
                    cell.innerHTML = `<span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 font-bold">${sign}${diff.toFixed(2)}</span>`;
                    mismatches.push(`${g.short_name}: ${sum} / ${expected}`);
                }
            }
        });

        if (banner) {
            if (activeGroups.length === 0) {
                banner.classList.add('hidden');
            } else if (mismatches.length === 0) {
                banner.className = 'rounded-xl p-3 text-xs font-semibold bg-emerald-50 border border-emerald-200 text-emerald-800';
                banner.textContent = 'Distribución validada: todos los grupos cuadran exactamente con los equivalentes diarios.';
            } else {
                banner.className = 'rounded-xl p-3 text-xs font-semibold bg-amber-50 border border-amber-200 text-amber-800';
                banner.textContent = 'Pendiente de cuadrar: ' + mismatches.join(' · ') + '. Ajusta manualmente o usa "Distribución Automática".';
            }
        }
    }

    async function smaeAutoDistribute() {
        const daily = {};
        Object.keys(smaeState.daily).forEach(k => {
            if (parseFloat(smaeState.daily[k]) > 0) daily[k] = parseFloat(smaeState.daily[k]);
        });
        if (Object.keys(daily).length === 0) {
            alert('Primero captura al menos un equivalente diario en los grupos alimenticios.');
            return;
        }

        const step = parseFloat(document.getElementById('smae_auto_step')?.value || '0.5');
        const mealsPayload = smaeState.meals.map(m => ({ name: m.name || 'Comida' }));

        try {
            const resp = await fetch('{{ route("admin.nutrition-plans.smae.auto-distribute") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ daily_equivalents: daily, meals: mealsPayload, step })
            });
            const data = await resp.json();
            if (data.meals) {
                smaeState.meals = data.meals.map((m, idx) => ({
                    name: m.name,
                    time: smaeState.meals[idx]?.time || '',
                    exchanges: m.exchanges || {}
                }));
                smaeRenderMatrix();
                smaeSyncHiddenInputs();
                smaeCalculateBackend();
            }
        } catch (e) {
            console.error('Error distribuyendo equivalentes:', e);
        }
    }

    async function smaeCalculateBackend() {
        const badge = document.getElementById('smae-calc-badge');
        if (badge) badge.textContent = 'Calculando...';

        const targetCal = parseFloat(document.querySelector('input[name="target_calories"]')?.value || '0') || 0;
        const targetProt = parseFloat(document.querySelector('input[name="total_protein"]')?.value || '0') || 0;
        const targetCarbs = parseFloat(document.querySelector('input[name="total_carbs"]')?.value || '0') || 0;
        const targetFat = parseFloat(document.querySelector('input[name="total_fat"]')?.value || '0') || 0;
        const targetFiber = parseFloat(document.getElementById('target_fiber')?.value || '0') || 0;

        let fixedMeals = [];
        try {
            const rawMeals = document.getElementById('input_meals_data')?.value;
            if (rawMeals) fixedMeals = JSON.parse(rawMeals) || [];
        } catch (e) {}

        const combinedMeals = smaeState.meals.map((m, idx) => {
            const exArr = [];
            Object.entries(m.exchanges || {}).forEach(([gId, eq]) => {
                if (parseFloat(eq) > 0) exArr.push({ food_exchange_group_id: parseInt(gId), equivalents: parseFloat(eq) });
            });
            return {
                name: m.name,
                foods: (fixedMeals[idx]?.foods) || [],
                exchanges: exArr
            };
        });

        try {
            const resp = await fetch('{{ route("admin.nutrition-plans.smae.calculate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    modality: smaeState.modality,
                    targets: { calories: targetCal, protein: targetProt, carbs: targetCarbs, fat: targetFat, fiber: targetFiber },
                    meals: combinedMeals
                })
            });
            const data = await resp.json();
            if (data.totals) {
                document.getElementById('smae_res_kcal').textContent = `${data.totals.calories} kcal`;
                document.getElementById('smae_res_prot').textContent = `${data.totals.protein} g`;
                document.getElementById('smae_res_carbs').textContent = `${data.totals.carbs} g`;
                document.getElementById('smae_res_fat').textContent = `${data.totals.fat} g`;
                document.getElementById('smae_res_fiber').textContent = `${data.totals.fiber} g`;
                document.getElementById('smae_res_eq').textContent = `${data.totals.total_equivalents} eq totales`;

                const fmtDiff = (key, unit) => {
                    const tgt = data.targets[key] || 0;
                    if (tgt <= 0) return 'Sin objetivo';
                    const d = data.differences[key] || 0;
                    const p = data.compliance_pct[key] || 0;
                    return `${p}% (${d >= 0 ? '+' : ''}${d}${unit})`;
                };
                document.getElementById('smae_diff_kcal').textContent = fmtDiff('calories', '');
                document.getElementById('smae_diff_prot').textContent = fmtDiff('protein', 'g');
                document.getElementById('smae_diff_carbs').textContent = fmtDiff('carbs', 'g');
                document.getElementById('smae_diff_fat').textContent = fmtDiff('fat', 'g');
                if (badge) badge.textContent = 'Actualizado';
            }
        } catch (e) {
            if (badge) badge.textContent = 'Error al calcular';
        }
    }

    function smaeSyncHiddenInputs() {
        const elDaily = document.getElementById('input_plan_exchanges_data');
        const elMeals = document.getElementById('input_meal_exchanges_data');
        if (elDaily) elDaily.value = JSON.stringify(smaeState.daily);
        if (elMeals) elMeals.value = JSON.stringify(smaeState.meals);
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (smaeState.modality !== 'grams') {
            smaeRenderMatrix();
            smaeSyncHiddenInputs();
            smaeCalculateBackend();
        } else {
            smaeSyncHiddenInputs();
        }

        const form = document.getElementById('nutrition-form');
        if (form) {
            form.addEventListener('submit', function () {
                smaeSyncHiddenInputs();
            });
        }
    });
</script>
@endpush
