@extends('layouts.admin')

@section('header', 'Vista Previa del Paciente')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Banner Vista Previa -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white rounded-2xl p-6 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 mb-2">
                Vista Previa de Solo Lectura — Así lo ve tu Paciente
            </span>
            <h1 class="text-2xl font-extrabold">{{ $nutritionPlan->name ?: 'Plan de Alimentación' }}</h1>
            <p class="text-sm text-slate-300 mt-0.5">
                Paciente: <strong>{{ $nutritionPlan->client->name ?? 'N/A' }}</strong> ·
                Coach: {{ $nutritionPlan->coach->name ?? 'N/A' }} ·
                Versión v{{ $nutritionPlan->current_version ?? 1 }}
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('admin.nutrition-plans.substitutions', $nutritionPlan) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white/10 hover:bg-white/20 text-white border border-white/15 transition">
                Editar Sustituciones
            </a>
            <a href="{{ route('admin.nutrition-plans.show', $nutritionPlan) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition">
                Volver al Detalle
            </a>
        </div>
    </div>

    <!-- Resumen Nutricional Diario -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="bg-white border border-gray-200 rounded-xl p-4 text-center">
            <div class="text-xs font-semibold text-gray-500 uppercase">Energía</div>
            <div class="text-xl font-extrabold text-orange-600">{{ $smaeCalculation['totals']['calories'] ?: $nutritionPlan->total_calories }} kcal</div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4 text-center">
            <div class="text-xs font-semibold text-gray-500 uppercase">Proteína</div>
            <div class="text-xl font-extrabold text-blue-600">{{ $smaeCalculation['totals']['protein'] ?: $nutritionPlan->total_protein }} g</div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4 text-center">
            <div class="text-xs font-semibold text-gray-500 uppercase">Carbohidratos</div>
            <div class="text-xl font-extrabold text-emerald-600">{{ $smaeCalculation['totals']['carbs'] ?: $nutritionPlan->total_carbs }} g</div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4 text-center">
            <div class="text-xs font-semibold text-gray-500 uppercase">Grasas</div>
            <div class="text-xl font-extrabold text-amber-600">{{ $smaeCalculation['totals']['fat'] ?: $nutritionPlan->total_fat }} g</div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4 text-center">
            <div class="text-xs font-semibold text-gray-500 uppercase">Fibra</div>
            <div class="text-xl font-extrabold text-lime-600">{{ $smaeCalculation['totals']['fiber'] ?? 0 }} g</div>
        </div>
    </div>

    <!-- Tiempos de Comida -->
    <div class="space-y-4">
        @foreach($nutritionPlan->meals as $meal)
            @php
                $mealSubGroups = $nutritionPlan->substitutionGroups->where('nutrition_plan_meal_id', $meal->id);
            @endphp
            <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-xs">
                <div class="px-5 py-3.5 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">{{ $meal->name }}</h3>
                        @if($meal->time)
                            <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($meal->time)->format('h:i A') }}</span>
                        @endif
                    </div>
                    @if($meal->exchanges->isNotEmpty())
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($meal->exchanges->where('option', 1) as $ex)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold text-white"
                                    style="background-color: {{ $ex->exchangeGroup?->color ?: '#4f46e5' }}">
                                    {{ $ex->exchangeGroup?->short_name ?: $ex->exchangeGroup?->name }}: {{ number_format($ex->equivalents, 2) }} eq
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="p-5 space-y-4">
                    @if($meal->foods->isNotEmpty())
                        <ul class="divide-y divide-gray-100">
                            @foreach($meal->foods->where('option', 1) as $mf)
                                <li data-preview-meal-food="{{ $mf->id }}" class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <div class="min-w-0">
                                        <span data-preview-name class="font-semibold text-gray-900">{{ $mf->name }}</span>
                                        <span data-preview-portion class="text-xs text-gray-500 ml-1">({{ $mf->serving_size }} {{ $mf->serving_unit }} · P:{{ round($mf->protein, 1) }}g C:{{ round($mf->carbs, 1) }}g G:{{ round($mf->fat, 1) }}g)</span>
                                        <span data-preview-swapped-badge class="hidden items-center gap-1 ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            Intercambiado
                                            <button type="button" onclick="revertPreviewSwap({{ $mf->id }})" class="underline ml-1 hover:text-emerald-950 cursor-pointer">Restaurar</button>
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span data-preview-kcal class="text-xs font-bold text-gray-600">{{ round($mf->calories) }} kcal</span>
                                        <button type="button" onclick="openFoodSwapModal({{ $mf->id }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                                            Intercambiar alimento
                                        </button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if($mealSubGroups->isNotEmpty())
                        <div class="bg-emerald-50/60 border border-emerald-200 rounded-xl p-4 space-y-2.5">
                            <div class="text-xs font-bold uppercase tracking-wider text-emerald-800">
                                Alternativas Autorizadas por tu Nutriólogo
                            </div>
                            @foreach($mealSubGroups as $sg)
                                <div class="bg-white rounded-lg p-3 border border-emerald-100">
                                    <div class="text-xs font-bold text-gray-900 mb-1.5">{{ $sg->name }} ({{ number_format($sg->equivalents, 2) }} eq)</div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($sg->activeOptions as $opt)
                                            <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-indigo-50 text-indigo-800 border border-indigo-100">
                                                @if($opt->is_combination)
                                                    {{ $opt->combination_label }}
                                                @else
                                                    {{ $opt->food?->name }} — <strong>{{ number_format($opt->quantity ?? 0, 1) }} {{ $opt->unit }}</strong>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <!-- Sustituciones Generales del Plan -->
    @php
        $globalSubGroups = $nutritionPlan->substitutionGroups->whereNull('nutrition_plan_meal_id');
    @endphp
    @if($globalSubGroups->isNotEmpty())
        <div class="bg-white border border-emerald-200 rounded-2xl p-5 space-y-3">
            <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-800">Opciones de Intercambio Generales del Plan</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($globalSubGroups as $sg)
                    <div class="bg-emerald-50/40 border border-emerald-100 rounded-xl p-4">
                        <div class="font-bold text-sm text-gray-900 mb-2">{{ $sg->name }} ({{ number_format($sg->equivalents, 2) }} eq)</div>
                        <ul class="space-y-1 text-xs text-gray-700">
                            @foreach($sg->activeOptions as $opt)
                                <li>• {{ $opt->is_combination ? $opt->combination_label : ($opt->food?->name . ' — ' . number_format($opt->quantity ?? 0, 1) . ' ' . $opt->unit) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

@include('admin.nutrition-plans._food_swap_modal', ['swapMode' => 'preview'])
@endsection
