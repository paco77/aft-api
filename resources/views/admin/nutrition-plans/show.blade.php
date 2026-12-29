@extends('layouts.admin')

@section('header', 'Detalle del Plan de Alimentación')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <!-- Header Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden relative">
        <!-- Decorative Header Background -->
        <div class="h-32 bg-gradient-to-r from-blue-600 to-indigo-700"></div>
        
        <div class="px-8 pb-8">
            <div class="flex justify-between items-end -mt-12 mb-6">
                <div class="flex items-center gap-6">
                    <div class="w-24 h-24 rounded-2xl bg-white p-2 shadow-lg flex items-center justify-center">
                        <div class="w-full h-full rounded-xl bg-blue-50 flex items-center justify-center text-blue-600 text-3xl font-bold">
                            {{ substr($nutritionPlan->client->name ?? 'C', 0, 1) }}
                        </div>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mt-12">
                            <h1 class="text-3xl font-bold text-gray-900">{{ $nutritionPlan->name ?: 'Plan Personalizado' }}</h1>
                            @php
                                $modLabels = ['grams' => 'Por Gramos', 'equivalents' => 'Por Equivalentes', 'combined' => 'Combinado'];
                                $modColors = ['grams' => 'bg-indigo-100 text-indigo-800', 'equivalents' => 'bg-emerald-100 text-emerald-800', 'combined' => 'bg-violet-100 text-violet-800'];
                                $modKey = $nutritionPlan->modality ?: 'grams';
                            @endphp
                            <span class="px-2.5 py-0.5 text-xs font-bold rounded-full {{ $modColors[$modKey] ?? 'bg-indigo-100 text-indigo-800' }}">
                                {{ $modLabels[$modKey] ?? 'Por Gramos' }}
                            </span>
                            <span class="px-2.5 py-0.5 text-xs font-bold rounded-full {{ ($nutritionPlan->status ?? 'published') === 'published' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                {{ ($nutritionPlan->status ?? 'published') === 'published' ? 'Publicado' : 'Borrador' }} · v{{ $nutritionPlan->current_version ?? 1 }}
                            </span>
                        </div>
                        <p class="text-gray-500 font-medium">Cliente: <span class="text-gray-800">{{ $nutritionPlan->client->name ?? 'N/A' }}</span></p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.nutrition-plans.edit', $nutritionPlan) }}" class="text-white bg-blue-600 hover:bg-blue-700 font-medium rounded-lg text-sm px-3.5 py-2 flex items-center transition-colors">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        Editar
                    </a>
                    <a href="{{ route('admin.nutrition-plans.substitutions', $nutritionPlan) }}" class="text-white bg-violet-600 hover:bg-violet-700 font-medium rounded-lg text-sm px-3.5 py-2 flex items-center transition-colors">
                        Sustituciones
                    </a>
                    <a href="{{ route('admin.nutrition-plans.versions', $nutritionPlan) }}" class="text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 font-medium rounded-lg text-sm px-3.5 py-2 flex items-center transition-colors">
                        Versiones (v{{ $nutritionPlan->current_version ?? 1 }})
                    </a>
                    <a href="{{ route('admin.nutrition-plans.patient-preview', $nutritionPlan) }}" class="text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 font-medium rounded-lg text-sm px-3.5 py-2 flex items-center transition-colors">
                        Vista Paciente
                    </a>
                    <button type="button" 
                        onclick="openDuplicateNutritionModal({{ $nutritionPlan->id }}, '{{ addslashes($nutritionPlan->name ?: 'Plan Personalizado') }}', {{ $nutritionPlan->client_id ?? 'null' }})"
                        class="text-white bg-emerald-600 hover:bg-emerald-700 font-medium rounded-lg text-sm px-3.5 py-2 flex items-center transition-colors">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                        Duplicar
                    </button>
                    <a href="{{ route('admin.nutrition-plans.pdf', $nutritionPlan) }}" class="text-white bg-indigo-600 hover:bg-indigo-700 font-medium rounded-lg text-sm px-3.5 py-2 flex items-center transition-colors">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Exportar PDF
                    </a>
                    <form action="{{ route('admin.nutrition-plans.destroy', $nutritionPlan) }}" method="POST" class="inline-block" onsubmit="return confirm('¿Estás seguro de eliminar este plan de alimentación?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-white bg-red-600 hover:bg-red-700 font-medium rounded-lg text-sm px-4 py-2 flex items-center transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            Eliminar
                        </button>
                    </form>
                    <a href="{{ route('admin.nutrition-plans.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 hover:bg-gray-200 rounded-lg font-medium transition-colors">
                        Volver
                    </a>
                </div>
            </div>

            @if($nutritionPlan->description)
                <div class="mb-8 p-4 bg-gray-50 rounded-xl border border-gray-100">
                    <h3 class="text-sm font-bold text-gray-900 mb-2">Comentarios Adicionales:</h3>
                    <p class="text-gray-600">{{ $nutritionPlan->description }}</p>
                </div>
            @endif

            <!-- Macros Overview -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                    <p class="text-sm text-gray-500 font-semibold mb-1">Calorías Totales</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $nutritionPlan->total_calories ?? $nutritionPlan->target_calories }} <span class="text-sm font-medium text-gray-500">kcal</span></p>
                </div>
                <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                    <p class="text-sm text-blue-600 font-semibold mb-1">Proteínas</p>
                    <p class="text-2xl font-bold text-blue-900">{{ $nutritionPlan->total_protein }} <span class="text-sm font-medium text-blue-600/70">g</span></p>
                </div>
                <div class="bg-orange-50 rounded-xl p-4 border border-orange-100">
                    <p class="text-sm text-orange-600 font-semibold mb-1">Carbohidratos</p>
                    <p class="text-2xl font-bold text-orange-900">{{ $nutritionPlan->total_carbs }} <span class="text-sm font-medium text-orange-600/70">g</span></p>
                </div>
                <div class="bg-yellow-50 rounded-xl p-4 border border-yellow-100">
                    <p class="text-sm text-yellow-600 font-semibold mb-1">Grasas</p>
                    <p class="text-2xl font-bold text-yellow-900">{{ $nutritionPlan->total_fat }} <span class="text-sm font-medium text-yellow-600/70">g</span></p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Sidebar Details -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Información Base
                </h3>
                <ul class="space-y-3">
                    <li class="flex justify-between items-center py-2 border-b border-gray-50">
                        <span class="text-gray-500">Coach</span>
                        <span class="font-medium text-gray-900">{{ $nutritionPlan->coach->name ?? 'N/A' }}</span>
                    </li>
                    <li class="flex justify-between items-center py-2 border-b border-gray-50">
                        <span class="text-gray-500">Objetivo</span>
                        <span class="font-medium text-gray-900 capitalize">{{ str_replace('_', ' ', $nutritionPlan->objective) }}</span>
                    </li>
                    <li class="flex justify-between items-center py-2 border-b border-gray-50">
                        <span class="text-gray-500">TDEE</span>
                        <span class="font-medium text-gray-900">{{ $nutritionPlan->tdee }} kcal</span>
                    </li>
                    <li class="flex justify-between items-center py-2 border-b border-gray-50">
                        <span class="text-gray-500">Nivel de Actividad</span>
                        <span class="font-medium text-gray-900 capitalize">{{ str_replace('_', ' ', $nutritionPlan->activity_level) }}</span>
                    </li>
                </ul>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    Fisiología
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-gray-50 p-3 rounded-xl text-center">
                        <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Peso</p>
                        <p class="text-lg font-bold text-gray-900">{{ $nutritionPlan->weight }} kg</p>
                    </div>
                    <div class="bg-gray-50 p-3 rounded-xl text-center">
                        <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Altura</p>
                        <p class="text-lg font-bold text-gray-900">{{ $nutritionPlan->height }} cm</p>
                    </div>
                    <div class="bg-gray-50 p-3 rounded-xl text-center">
                        <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Edad</p>
                        <p class="text-lg font-bold text-gray-900">{{ $nutritionPlan->age }} años</p>
                    </div>
                    <div class="bg-gray-50 p-3 rounded-xl text-center">
                        <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Género</p>
                        <p class="text-lg font-bold text-gray-900 capitalize">{{ $nutritionPlan->gender === 'male' ? 'Masculino' : ($nutritionPlan->gender === 'female' ? 'Femenino' : $nutritionPlan->gender) }}</p>
                    </div>
                </div>
            </div>
            @if($nutritionPlan->planExchanges->isNotEmpty())
                <div class="bg-white rounded-2xl shadow-sm border border-emerald-200 p-6">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-base font-bold text-gray-900">Equivalentes Diarios</h3>
                        <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full">
                            {{ number_format($nutritionPlan->planExchanges->sum('daily_equivalents'), 2) }} eq/día
                        </span>
                    </div>
                    <ul class="space-y-2 text-sm">
                        @foreach($nutritionPlan->planExchanges as $pe)
                            <li class="flex items-center justify-between py-1.5 border-b border-gray-50 last:border-0">
                                <span class="flex items-center gap-2 text-gray-700 font-medium">
                                    <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $pe->exchangeGroup?->color ?: '#4f46e5' }}"></span>
                                    {{ $pe->exchangeGroup?->short_name ?: $pe->exchangeGroup?->name }}
                                </span>
                                <span class="font-bold text-indigo-700">{{ number_format($pe->daily_equivalents, 2) }} eq</span>
                            </li>
                        @endforeach
                    </ul>
                    @if(isset($smaeCalculation))
                        <div class="mt-4 pt-3 border-t border-gray-100 text-xs text-gray-600 space-y-1">
                            <div class="flex justify-between"><span>Calculado:</span><span class="font-bold text-gray-900">{{ $smaeCalculation['totals']['calories'] }} kcal · Fibra {{ $smaeCalculation['totals']['fiber'] }} g</span></div>
                            @if(($smaeCalculation['targets']['calories'] ?? 0) > 0)
                                <div class="flex justify-between"><span>Cumplimiento calórico:</span><span class="font-bold text-emerald-700">{{ $smaeCalculation['compliance_pct']['calories'] }}%</span></div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- Meals List -->
        <div class="lg:col-span-2 space-y-4">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Comidas del Día</h2>
            
            @forelse($nutritionPlan->meals as $meal)
                @php
                    $opt2Count = $meal->foodsOption2()->count();
                    $foods1 = $opt2Count > 0 ? $meal->foodsOption1 : $meal->foods;
                    $foods2 = $meal->foodsOption2;
                    $totals1 = $meal->getTotalsForOption(1);
                    $totals2 = $meal->getTotalsForOption(2);
                    $comparison = $meal->compareOptions();
                @endphp
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden group hover:border-blue-200 transition-colors">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center group-hover:bg-blue-50/50 transition-colors flex-wrap gap-2">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-white shadow-sm flex items-center justify-center text-blue-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">{{ $meal->name }}</h3>
                                @if($meal->time)
                                    <p class="text-sm text-gray-500">{{ \Carbon\Carbon::parse($meal->time)->format('h:i A') }}</p>
                                @endif
                            </div>
                        </div>

                        @if($opt2Count > 0)
                            <div class="flex items-center gap-2">
                                @if($comparison['meets_rule'])
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <span>✅</span> Menús Equivalentes (≤ 10%)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                        <span>⚠️</span> Diferencia > 10%
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="p-0">
                        @if($meal->exchanges->isNotEmpty())
                            <div class="px-6 py-3 bg-emerald-50/50 border-b border-emerald-100 flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 mr-1">Equivalentes:</span>
                                @foreach($meal->exchanges->where('option', 1) as $ex)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold text-white"
                                        style="background-color: {{ $ex->exchangeGroup?->color ?: '#4f46e5' }}">
                                        {{ $ex->exchangeGroup?->short_name ?: $ex->exchangeGroup?->name }}: {{ number_format($ex->equivalents, 2) }} eq
                                    </span>
                                @endforeach
                            </div>
                        @endif
                        @if($opt2Count > 0)
                            <!-- Vista en 2 Opciones de Menú -->
                            <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-gray-100">
                                <!-- Opción 1 -->
                                <div class="p-5 space-y-3">
                                    <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">Opción 1</span>
                                        <span class="text-xs font-bold text-slate-700">{{ round($totals1['calories']) }} kcal · P: {{ round($totals1['protein'], 1) }}g · C: {{ round($totals1['carbs'], 1) }}g · G: {{ round($totals1['fat'], 1) }}g</span>
                                    </div>
                                    <ul class="divide-y divide-gray-50">
                                        @forelse($foods1 as $food)
                                            <li class="py-2.5 flex justify-between items-center gap-3">
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-sm text-gray-900">{{ $food->name }}</p>
                                                    <p class="text-xs text-gray-500">
                                                        {{ is_numeric($food->serving_size) ? (float)$food->serving_size : $food->serving_size }} {{ $food->serving_unit }}
                                                        <span class="text-gray-400 ml-1">· P: {{ round($food->protein, 1) }}g · C: {{ round($food->carbs, 1) }}g · G: {{ round($food->fat, 1) }}g</span>
                                                    </p>
                                                </div>
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <span class="text-xs font-semibold text-slate-600 bg-slate-50 px-2 py-0.5 rounded">{{ round($food->calories) }} kcal</span>
                                                    <button type="button" onclick="openFoodSwapModal({{ $food->id }})" title="Intercambiar alimento por un equivalente"
                                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                                                        Intercambiar
                                                    </button>
                                                </div>
                                            </li>
                                        @empty
                                            <li class="py-4 text-center text-xs text-gray-400 italic">Sin alimentos registrados</li>
                                        @endforelse
                                    </ul>
                                </div>

                                <!-- Opción 2 -->
                                <div class="p-5 space-y-3 bg-slate-50/30">
                                    <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-purple-50 text-purple-700 border border-purple-100">Opción 2 (Alternativa)</span>
                                        <span class="text-xs font-bold text-slate-700">{{ round($totals2['calories']) }} kcal · P: {{ round($totals2['protein'], 1) }}g · C: {{ round($totals2['carbs'], 1) }}g · G: {{ round($totals2['fat'], 1) }}g</span>
                                    </div>
                                    <ul class="divide-y divide-gray-50">
                                        @forelse($foods2 as $food)
                                            <li class="py-2.5 flex justify-between items-center gap-3">
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-sm text-gray-900">{{ $food->name }}</p>
                                                    <p class="text-xs text-gray-500">
                                                        {{ is_numeric($food->serving_size) ? (float)$food->serving_size : $food->serving_size }} {{ $food->serving_unit }}
                                                        <span class="text-gray-400 ml-1">· P: {{ round($food->protein, 1) }}g · C: {{ round($food->carbs, 1) }}g · G: {{ round($food->fat, 1) }}g</span>
                                                    </p>
                                                </div>
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <span class="text-xs font-semibold text-slate-600 bg-slate-50 px-2 py-0.5 rounded">{{ round($food->calories) }} kcal</span>
                                                    <button type="button" onclick="openFoodSwapModal({{ $food->id }})" title="Intercambiar alimento por un equivalente"
                                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                                                        Intercambiar
                                                    </button>
                                                </div>
                                            </li>
                                        @empty
                                            <li class="py-4 text-center text-xs text-gray-400 italic">Sin alimentos registrados</li>
                                        @endforelse
                                    </ul>
                                </div>
                            </div>

                            <!-- Comparativa de Variación -->
                            <div class="bg-gray-50/80 px-6 py-3 border-t border-gray-100 flex items-center justify-between flex-wrap gap-2 text-xs">
                                <span class="font-semibold text-gray-600">Diferencias relativas entre opciones:</span>
                                <div class="flex items-center gap-3 font-bold">
                                    <span class="{{ $comparison['diff_calories'] > 10 ? 'text-rose-600' : 'text-emerald-700' }}">Δ Kcal: {{ $comparison['diff_calories'] }}%</span>
                                    <span class="{{ $comparison['diff_protein'] > 10 ? 'text-rose-600' : 'text-emerald-700' }}">Δ Proteína: {{ $comparison['diff_protein'] }}%</span>
                                    <span class="{{ $comparison['diff_carbs'] > 10 ? 'text-rose-600' : 'text-emerald-700' }}">Δ Carbos: {{ $comparison['diff_carbs'] }}%</span>
                                    <span class="{{ $comparison['diff_fat'] > 10 ? 'text-rose-600' : 'text-emerald-700' }}">Δ Grasas: {{ $comparison['diff_fat'] }}%</span>
                                </div>
                            </div>
                        @else
                            <!-- Vista Estándar (1 Opción) -->
                            @if($meal->foods->count() > 0)
                                <ul class="divide-y divide-gray-100">
                                    @foreach($meal->foods as $food)
                                        <li class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-gray-50/50">
                                            <div class="flex-1">
                                                <p class="font-semibold text-gray-900">{{ $food->name }}</p>
                                                <p class="text-sm text-gray-500 mt-0.5">
                                                    {{ is_numeric($food->serving_size) ? (float)$food->serving_size : $food->serving_size }} {{ $food->serving_unit }}
                                                    <span class="text-xs text-gray-400 ml-1.5">· P: {{ round($food->protein, 1) }}g · C: {{ round($food->carbs, 1) }}g · G: {{ round($food->fat, 1) }}g</span>
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span class="text-xs font-semibold text-slate-600 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200">{{ round($food->calories) }} kcal</span>
                                                <button type="button" onclick="openFoodSwapModal({{ $food->id }})" title="Intercambiar alimento por un equivalente"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                                                    Intercambiar alimento
                                                </button>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                                <div class="px-6 py-3 bg-slate-50 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="font-bold text-slate-600 uppercase tracking-wider text-[11px]">Total {{ $meal->name }}</span>
                                    <div class="flex flex-wrap items-center gap-2 font-bold">
                                        <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[11px]">{{ round($totals1['calories']) }} kcal</span>
                                        <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200/80 text-[11px]">Proteína: {{ round($totals1['protein'], 1) }} g</span>
                                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200/80 text-[11px]">Carbos: {{ round($totals1['carbs'], 1) }} g</span>
                                        <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[11px]">Grasas: {{ round($totals1['fat'], 1) }} g</span>
                                    </div>
                                </div>
                            @else
                                <div class="px-6 py-8 text-center text-gray-500">
                                    <p>No hay alimentos registrados para esta comida.</p>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1">Sin comidas registradas</h3>
                    <p class="text-gray-500">Este plan de alimentación aún no tiene comidas asignadas.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

@include('admin.nutrition-plans._duplicate_modal')
@include('admin.nutrition-plans._food_swap_modal', ['swapMode' => 'persist'])
@endsection
