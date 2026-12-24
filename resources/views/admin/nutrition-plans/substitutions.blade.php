@extends('layouts.admin')

@section('header', 'Administrador de Sustituciones Controladas')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <!-- Top Header -->
    <div class="bg-white shadow-xs border border-gray-200 rounded-xl p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <h2 class="text-lg font-bold text-gray-900">Sustituciones Autorizadas — {{ $nutritionPlan->name ?: 'Plan Nutricional' }}</h2>
                <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-indigo-100 text-indigo-800">
                    {{ $nutritionPlan->client->name ?? 'Sin cliente' }}
                </span>
            </div>
            <p class="text-sm text-gray-500 mt-0.5">
                El paciente únicamente podrá intercambiar alimentos entre las opciones y combinaciones que autorices aquí.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.nutrition-plans.patient-preview', $nutritionPlan) }}"
                class="bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-semibold py-2 px-3.5 rounded-lg text-sm transition">
                Vista Previa Paciente
            </a>
            <a href="{{ route('admin.nutrition-plans.versions', $nutritionPlan) }}"
                class="bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 font-semibold py-2 px-3.5 rounded-lg text-sm transition">
                Versiones (v{{ $nutritionPlan->current_version ?? 1 }})
            </a>
            <a href="{{ route('admin.nutrition-plans.show', $nutritionPlan) }}"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2 px-3.5 rounded-lg text-sm transition">
                Volver al Plan
            </a>
        </div>
    </div>

    <!-- Nuevo Grupo de Sustitución -->
    <div class="bg-white shadow-xs border border-gray-200 rounded-xl p-6">
        <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600 mb-4 pb-2 border-b border-gray-100">
            Crear Grupo de Sustitución Autorizado
        </h3>

        <form action="{{ route('admin.nutrition-plans.substitutions.groups.store', $nutritionPlan) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-6 gap-4">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Nombre del Grupo *</label>
                <input type="text" name="name" required placeholder="Ej. Cereales comida (2 eq)"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Tiempo de Comida</label>
                <select name="nutrition_plan_meal_id"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">Todo el plan</option>
                    @foreach($nutritionPlan->meals as $meal)
                        <option value="{{ $meal->id }}">{{ $meal->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Grupo Alimenticio</label>
                <select name="food_exchange_group_id"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">Opcional...</option>
                    @foreach($exchangeGroups as $grp)
                        <option value="{{ $grp->id }}">{{ $grp->short_name ?: $grp->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Equivalentes *</label>
                <input type="number" step="0.25" min="0.25" name="equivalents" value="1" required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-bold focus:border-indigo-500 focus:outline-none">
            </div>

            <div class="flex items-end">
                <button type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition">
                    + Crear Grupo
                </button>
            </div>

            <div class="sm:col-span-4">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Restricciones individuales (opcional)</label>
                <input type="text" name="restrictions" placeholder="Ej. Sin gluten, evitar avena en la noche..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            </div>

            <div class="sm:col-span-2 flex items-center pt-5">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 cursor-pointer">
                    <input type="checkbox" name="allow_combinations" value="1" class="rounded border-gray-300 text-indigo-600">
                    <span>Permitir combinaciones de alimentos</span>
                </label>
            </div>
        </form>
    </div>

    <!-- Lista de Grupos y Opciones Autorizadas -->
    <div class="space-y-4">
        @forelse($nutritionPlan->substitutionGroups as $group)
            <div class="bg-white shadow-xs border border-gray-200 rounded-xl overflow-hidden">
                <div class="px-5 py-4 bg-gray-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h4 class="text-base font-bold text-gray-900">{{ $group->name }}</h4>
                            <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-indigo-100 text-indigo-800">
                                {{ number_format($group->equivalents, 2) }} eq
                            </span>
                            @if($group->meal)
                                <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                                    {{ $group->meal->name }}
                                </span>
                            @endif
                            @if($group->exchangeGroup)
                                <span class="px-2 py-0.5 text-xs font-semibold rounded-full text-white"
                                    style="background-color: {{ $group->exchangeGroup->color ?: '#4f46e5' }}">
                                    {{ $group->exchangeGroup->short_name ?: $group->exchangeGroup->name }}
                                </span>
                            @endif
                            @if($group->allow_combinations)
                                <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-violet-50 text-violet-700 border border-violet-200">
                                    Combinaciones habilitadas
                                </span>
                            @endif
                        </div>
                        @if($group->restrictions)
                            <p class="text-xs text-amber-700 mt-1">Restricción: {{ $group->restrictions }}</p>
                        @endif
                    </div>

                    <form action="{{ route('admin.nutrition-plans.substitutions.groups.destroy', [$nutritionPlan, $group]) }}" method="POST"
                        onsubmit="return confirm('¿Eliminar este grupo y todas sus opciones autorizadas?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-800">Eliminar grupo</button>
                    </form>
                </div>

                <div class="p-5 space-y-4">
                    <!-- Opciones actuales -->
                    @if($group->options->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($group->options as $opt)
                                <div class="border border-gray-200 rounded-lg p-3 flex items-start justify-between gap-2 bg-gray-50/60">
                                    <div>
                                        @if($opt->is_combination)
                                            <span class="px-1.5 py-0.5 text-[10px] font-bold uppercase rounded bg-violet-100 text-violet-800">Combinación</span>
                                            <div class="font-bold text-sm text-gray-900 mt-1">{{ $opt->combination_label }}</div>
                                            <ul class="text-xs text-gray-600 mt-1 space-y-0.5">
                                                @foreach(($opt->combination_items ?? []) as $ci)
                                                    <li>• {{ $ci['food_name'] ?? 'Alimento' }}: <strong>{{ $ci['quantity'] ?? '' }} {{ $ci['unit'] ?? 'g' }}</strong></li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <div class="font-bold text-sm text-gray-900">{{ $opt->food?->name ?? 'Alimento' }}</div>
                                            <div class="text-xs text-gray-500">
                                                {{ $opt->food?->state }} · <strong class="text-indigo-700">{{ number_format($opt->quantity ?? 0, 1) }} {{ $opt->unit }}</strong>
                                                ({{ number_format($opt->equivalents, 2) }} eq)
                                            </div>
                                        @endif
                                    </div>
                                    <form action="{{ route('admin.nutrition-plans.substitutions.options.destroy', [$nutritionPlan, $opt]) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-red-500 hover:text-red-700 font-bold" title="Quitar">&times;</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-gray-400 italic">Aún no hay opciones autorizadas en este grupo.</p>
                    @endif

                    <!-- Formulario para agregar opción individual -->
                    <form action="{{ route('admin.nutrition-plans.substitutions.options.store', [$nutritionPlan, $group]) }}" method="POST"
                        class="pt-3 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-6 gap-2.5 items-end">
                        @csrf
                        <input type="hidden" name="is_combination" value="0">
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">Autorizar Alimento del Catálogo</label>
                            <select name="food_id" required
                                class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white focus:border-indigo-500 focus:outline-none">
                                <option value="">Seleccionar alimento...</option>
                                @foreach($foods as $f)
                                    @if(!$group->food_exchange_group_id || (int) $f->food_exchange_group_id === (int) $group->food_exchange_group_id)
                                        <option value="{{ $f->id }}">
                                            {{ $f->name }} ({{ $f->state ?: 'Estándar' }}) — 1 eq: {{ $f->grams_per_equivalent ? $f->grams_per_equivalent . 'g' : 'N/A' }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">Equivalentes</label>
                            <input type="number" step="0.25" min="0.25" name="equivalents" value="{{ $group->equivalents }}" required
                                class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">Gramos (auto si vacío)</label>
                            <input type="number" step="0.5" min="0.1" name="quantity" placeholder="Automático"
                                class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-1.5 px-3 rounded-lg text-xs transition">
                                + Autorizar
                            </button>
                        </div>
                    </form>

                    @if($group->allow_combinations)
                        <!-- Formulario para agregar combinación autorizada (2 alimentos) -->
                        <form action="{{ route('admin.nutrition-plans.substitutions.options.store', [$nutritionPlan, $group]) }}" method="POST"
                            class="pt-3 border-t border-dashed border-violet-200 bg-violet-50/40 rounded-lg p-3 grid grid-cols-1 sm:grid-cols-6 gap-2.5 items-end">
                            @csrf
                            <input type="hidden" name="is_combination" value="1">
                            <input type="hidden" name="equivalents" value="{{ $group->equivalents }}">
                            <div class="sm:col-span-6">
                                <span class="text-xs font-bold text-violet-700">Agregar Combinación Autorizada (2 alimentos)</span>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Etiqueta de Combinación *</label>
                                <input type="text" name="combination_label" required placeholder="Ej. 1 eq Tortilla + 1 eq Arroz"
                                    class="w-full rounded-lg border border-violet-300 bg-white px-2.5 py-1.5 text-xs">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Alimento 1 + Gramos</label>
                                <div class="flex gap-1">
                                    <select name="combo_food_ids[]" required class="w-2/3 rounded-lg border border-gray-300 bg-white px-2 py-1.5 text-xs">
                                        @foreach($foods as $f)
                                            <option value="{{ $f->id }}">{{ $f->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="number" step="0.5" min="1" name="combo_quantities[]" required placeholder="g"
                                        class="w-1/3 rounded-lg border border-gray-300 bg-white px-2 py-1.5 text-xs">
                                </div>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Alimento 2 + Gramos</label>
                                <div class="flex gap-1">
                                    <select name="combo_food_ids[]" required class="w-2/3 rounded-lg border border-gray-300 bg-white px-2 py-1.5 text-xs">
                                        @foreach($foods as $f)
                                            <option value="{{ $f->id }}">{{ $f->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="number" step="0.5" min="1" name="combo_quantities[]" required placeholder="g"
                                        class="w-1/3 rounded-lg border border-gray-300 bg-white px-2 py-1.5 text-xs">
                                </div>
                            </div>
                            <div class="sm:col-span-6 flex justify-end">
                                <button type="submit" class="bg-violet-600 hover:bg-violet-700 text-white font-semibold py-1.5 px-4 rounded-lg text-xs transition">
                                    + Guardar Combinación Autorizada
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white border border-gray-200 rounded-xl p-8 text-center text-gray-500 text-sm">
                Aún no has configurado grupos de sustitución para este plan. Crea el primero arriba para controlar qué intercambios puede realizar el paciente.
            </div>
        @endforelse
    </div>

    <!-- Historial de Sustituciones Aplicadas por el Paciente -->
    <div class="bg-white shadow-xs border border-gray-200 rounded-xl p-5">
        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700 mb-3">Historial de Sustituciones del Paciente</h3>
        @if($history->isEmpty())
            <p class="text-xs text-gray-400">El paciente aún no ha registrado sustituciones en este plan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-xs">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left font-semibold text-gray-500">Fecha</th>
                            <th class="px-3 py-2 text-left font-semibold text-gray-500">Comida / Grupo</th>
                            <th class="px-3 py-2 text-left font-semibold text-gray-500">Opción Elegida</th>
                            <th class="px-3 py-2 text-center font-semibold text-gray-500">Equivalentes</th>
                            <th class="px-3 py-2 text-center font-semibold text-gray-500">Versión Plan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($history as $item)
                            <tr>
                                <td class="px-3 py-2 text-gray-600">{{ $item->substituted_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-2 font-semibold text-gray-800">{{ $item->meal?->name ?? 'General' }} · {{ $item->substitutionGroup?->name }}</td>
                                <td class="px-3 py-2 text-indigo-700 font-semibold">
                                    {{ $item->substitutionOption?->is_combination ? $item->substitutionOption->combination_label : ($item->substitutionOption?->food?->name ?? 'Opción') }}
                                </td>
                                <td class="px-3 py-2 text-center font-bold">{{ number_format($item->applied_equivalents, 2) }} eq</td>
                                <td class="px-3 py-2 text-center">v{{ $item->planVersion?->version_number ?? $nutritionPlan->current_version }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
