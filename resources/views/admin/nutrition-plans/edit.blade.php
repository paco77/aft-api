@extends('layouts.admin')

@section('header', 'Editar Plan de Alimentación')

@section('content')
    <div class="max-w-6xl mx-auto space-y-8 pb-12">
        
        <!-- Hero Header -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl border border-slate-800">
            <div class="absolute -right-10 -top-10 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute right-40 -bottom-10 w-48 h-48 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>
                        Modo Edición · Plan Nutricional
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white flex items-center gap-3">
                        <span class="p-2.5 rounded-2xl bg-indigo-500/20 text-indigo-400 border border-indigo-500/30">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                </path>
                            </svg>
                        </span>
                        Editar Plan: {{ $nutritionPlan->name ?: 'Plan de Alimentación' }}
                    </h2>
                    <p class="text-slate-300 text-sm max-w-2xl leading-relaxed">
                        Ajusta las calorías meta, modula los macronutrientes asignados o actualiza los tiempos de comida del atleta.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 self-start md:self-auto shrink-0">
                    <button type="button" id="btn_submit_top" onclick="document.getElementById('input_save_as_new').value='0'; document.getElementById('btn_submit').click();"
                        style="background-color: #2563eb; color: #ffffff;"
                        class="px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md transition-all flex items-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Guardar Edición
                    </button>
                    <form action="{{ route('admin.nutrition-plans.destroy', $nutritionPlan) }}" method="POST" class="inline-block" onsubmit="return confirm('¿Estás seguro de eliminar este plan de alimentación?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            style="background-color: #dc2626; color: #ffffff;"
                            class="px-4 py-2 rounded-xl text-sm font-medium text-white bg-red-600 hover:bg-red-700 border border-red-500/30 transition-all flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Eliminar Plan
                        </button>
                    </form>
                    <a href="{{ route('admin.nutrition-plans.index') }}"
                        class="px-4 py-2 rounded-xl text-sm font-medium text-slate-300 bg-white/5 hover:bg-white/10 hover:text-white border border-white/10 transition-all flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Volver a Planes
                    </a>
                </div>
            </div>
        </div>

        <form action="{{ route('admin.nutrition-plans.update', $nutritionPlan->id) }}" method="POST" id="nutrition-form" class="space-y-8">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-start gap-3 shadow-xs">
                    <svg class="w-5 h-5 text-rose-500 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <h4 class="font-bold text-sm">Revisa los siguientes campos:</h4>
                        <ul class="mt-1 list-disc list-inside text-xs space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <!-- STEP 1: Client & Plan Basic Info -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 sm:p-8 transition-all hover:shadow-md">
                <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                    <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 font-bold text-sm border border-indigo-100">01</span>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Información del Cliente y Plan</h3>
                        <p class="text-xs text-slate-500">Datos generales del usuario y nombre asignado</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="client_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Cliente <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <select name="client_id" id="client_id" required
                                class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2.5 px-3.5 bg-slate-50/60 transition-colors">
                                <option value="">Selecciona un cliente</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" data-weight="{{ $client->weight ?? '' }}"
                                        data-height="{{ $client->height ?? '' }}" data-age="{{ $client->age ?? '' }}"
                                        data-gender="{{ $client->gender ?? 'male' }}" data-phone="{{ $client->phone ?? '' }}" data-name="{{ $client->name }}" {{ (old('client_id', $nutritionPlan->client_id)) == $client->id ? 'selected' : '' }}>
                                        {{ $client->name }} ({{ $client->email }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('client_id')<p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nombre del Plan</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $nutritionPlan->name) }}"
                            placeholder="Ej: Plan de Definición - Junio"
                            class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2.5 px-3.5 transition-colors">
                    </div>

                    <div class="md:col-span-2">
                        <label for="description" class="block text-sm font-semibold text-slate-700 mb-1.5">Indicaciones y Recomendaciones Generales</label>
                        <textarea name="description" id="description" rows="2"
                            placeholder="Ej: Mantener hidratación continua, respetar los tiempos entre comidas..."
                            class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2.5 px-3.5 transition-colors">{{ old('description', $nutritionPlan->description) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- STEP 2: Physiological Data & Calculation Engine -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 sm:p-8 transition-all hover:shadow-md">
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100 flex-wrap gap-4">
                    <div class="flex items-center gap-3">
                        <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-blue-50 text-blue-600 font-bold text-sm border border-blue-100">02</span>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Datos Fisiológicos y Metodología</h3>
                            <p class="text-xs text-slate-500">Parámetros biométricos y fórmula metabólica basal</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Género</label>
                        <select id="calc_gender" name="gender"
                            class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 bg-white">
                            <option value="male" {{ (old('gender', $nutritionPlan->gender ?? 'male') === 'male') ? 'selected' : '' }}>Hombre</option>
                            <option value="female" {{ (old('gender', $nutritionPlan->gender ?? 'male') === 'female') ? 'selected' : '' }}>Mujer</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Peso (kg)</label>
                        <div class="relative">
                            <input type="number" id="calc_weight" name="weight" step="0.1" value="{{ old('weight', $nutritionPlan->weight) }}"
                                class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 pr-8">
                            <span class="absolute right-3 top-2.5 text-xs text-slate-400 font-medium pointer-events-none">kg</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Altura (cm)</label>
                        <div class="relative">
                            <input type="number" id="calc_height" name="height" value="{{ old('height', $nutritionPlan->height) }}"
                                class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 pr-8">
                            <span class="absolute right-3 top-2.5 text-xs text-slate-400 font-medium pointer-events-none">cm</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Edad (años)</label>
                        <div class="relative">
                            <input type="number" id="calc_age" name="age" value="{{ old('age', $nutritionPlan->age) }}"
                                class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 pr-8">
                            <span class="absolute right-3 top-2.5 text-xs text-slate-400 font-medium pointer-events-none">años</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Nivel de Actividad</label>
                        <select id="calc_activity" name="activity_level"
                            class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 bg-white">
                            <option value="1.2">1.2 - Sedentario (poco ejercicio)</option>
                            <option value="1.375">1.375 - Ligero (1-3 días/sem)</option>
                            <option value="1.55">1.55 - Moderado (3-5 días/sem)</option>
                            <option value="1.725">1.725 - Intenso (6-7 días/sem)</option>
                            <option value="1.9">1.9 - Muy Intenso (atleta doble sesión)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Fórmula Metabólica</label>
                        <select id="calc_formula" name="formula"
                            class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 bg-white">
                            <option value="mifflin">Mifflin-St Jeor (Estándar)</option>
                            <option value="harris">Harris-Benedict</option>
                            <option value="tinsley">Tinsley (Atletas & Fuerza)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Objetivo</label>
                        <select id="calc_objective" name="objective"
                            class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 bg-white">
                            <option value="mantenimiento">Mantenimiento</option>
                            <option value="perdida_grasa">Pérdida de Grasa</option>
                            <option value="volumen">Aumento de Masa (Volumen)</option>
                            <option value="definicion">Definición Extrema</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Ajuste Calórico</label>
                        <div class="relative">
                            <input type="number" id="calc_adjustment" name="caloric_adjustment" value="{{ old('caloric_adjustment', $nutritionPlan->caloric_adjustment ?? '0') }}"
                                class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 pr-10">
                            <span class="absolute right-3 top-2.5 text-xs text-slate-400 font-medium pointer-events-none">kcal</span>
                        </div>
                    </div>
                </div>

                <div class="mt-8 pt-5 border-t border-slate-100 flex justify-end">
                    <button type="button" id="btn_calculate"
                        style="background-color: #4f46e5; color: #ffffff;"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-8 rounded-xl shadow-lg active:scale-95 transition-all flex items-center gap-2.5 text-sm cursor-pointer">
                        <svg class="w-5 h-5 text-indigo-200 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                        Recalcular Requerimientos
                    </button>
                </div>
            </div>

            <!-- STEP 3: Results & Macro Distribution Dashboard -->
            <div class="bg-gradient-to-b from-slate-50 to-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm space-y-8">
                <div class="flex items-center justify-between pb-4 border-b border-slate-200/80 flex-wrap gap-4">
                    <div class="flex items-center gap-3">
                        <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 font-bold text-sm border border-emerald-100">03</span>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Resultados Energéticos y Distribución de Macronutrientes</h3>
                            <p class="text-xs text-slate-500">Valores de la prescripción nutricional del plan</p>
                        </div>
                    </div>
                </div>

                <!-- Hero Metrics Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- TDEE & Target Hero Card -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between relative overflow-hidden">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.879 16.121A3 3 0 1012.015 11L11 14H9c0 .768.293 1.536.879 2.121z" />
                                </svg>
                                Gasto Calórico Total (TDEE)
                            </span>
                            <span class="text-xs px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-medium">Mantenimiento</span>
                        </div>
                        <div class="mt-2 mb-4">
                            <div class="flex items-baseline gap-2">
                                <span id="display_tdee" class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">0</span>
                                <span class="text-sm font-semibold text-slate-400">kcal/día</span>
                            </div>
                        </div>

                        <div class="h-px bg-gradient-to-r from-transparent via-slate-200 to-transparent my-2"></div>

                        <div class="mt-2">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-indigo-600 animate-ping"></span>
                                    Calorías Objetivo Diarias
                                </span>
                                <span class="text-xs px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-semibold border border-indigo-100">Meta Plan</span>
                            </div>
                            <div class="flex items-baseline gap-2">
                                <span id="display_target" class="text-4xl sm:text-5xl font-black text-indigo-600 tracking-tight">{{ old('target_calories', (int) round($nutritionPlan->target_calories ?: ($nutritionPlan->total_calories ?: 0))) }}</span>
                                <span class="text-base font-bold text-indigo-400">kcal</span>
                            </div>
                            <input type="hidden" name="target_calories" id="input_target_calories" value="{{ old('target_calories', (int) round($nutritionPlan->target_calories ?: ($nutritionPlan->total_calories ?: 0))) }}">
                        </div>
                    </div>

                    <!-- Macro Settings Card -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <h4 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                                    <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                    </svg>
                                    Ajuste de Macros por Peso (g / kg)
                                </h4>
                                <span class="text-xs text-slate-400 font-medium">Modula la prescripción</span>
                            </div>

                            <div class="space-y-3.5">
                                <div class="flex items-center justify-between p-3 rounded-xl bg-blue-50/50 border border-blue-100/70">
                                    <div>
                                        <p class="text-xs font-bold text-blue-900">Proteínas</p>
                                        <p class="text-[11px] text-blue-600">Recomendado: 1.8 - 2.5 g/kg</p>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <input type="number" id="calc_protein_kg" value="2.2" step="0.1"
                                            class="w-20 text-center font-bold text-blue-900 rounded-lg border-blue-200 shadow-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 text-sm py-1.5 bg-white">
                                        <span class="text-xs font-bold text-blue-700">g/kg</span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between p-3 rounded-xl bg-emerald-50/50 border border-emerald-100/70">
                                    <div>
                                        <p class="text-xs font-bold text-emerald-900">Grasas (Lípidos)</p>
                                        <p class="text-[11px] text-emerald-600">Recomendado: 0.6 - 1.2 g/kg</p>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <input type="number" id="calc_lipids_kg" value="0.8" step="0.1"
                                            class="w-20 text-center font-bold text-emerald-900 rounded-lg border-emerald-200 shadow-xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 text-sm py-1.5 bg-white">
                                        <span class="text-xs font-bold text-emerald-700">g/kg</span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between p-3 rounded-xl bg-amber-50/50 border border-amber-100/70">
                                    <div>
                                        <p class="text-xs font-bold text-amber-900">Carbohidratos (Restante)</p>
                                        <p class="text-[11px] text-amber-600">Se calcula automáticamente</p>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <input type="number" id="display_carbs_kg" value="0.0" disabled
                                            class="w-20 text-center font-bold text-amber-900 rounded-lg border-amber-200/80 bg-white/70 shadow-xs text-sm py-1.5 cursor-not-allowed">
                                        <span class="text-xs font-bold text-amber-700">g/kg</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3 Calculated Macro Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <!-- Proteínas -->
                    <div class="bg-gradient-to-br from-blue-500/10 via-white to-blue-50/40 border border-blue-200/80 rounded-2xl p-5 shadow-xs relative overflow-hidden group hover:border-blue-300 transition-all">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-blue-700 flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                                Proteínas
                            </span>
                            <span class="text-xs font-bold px-2 py-0.5 rounded-md bg-blue-100/80 text-blue-700">4 kcal/g</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span id="display_protein_g" class="text-3xl font-black text-slate-900 tracking-tight">{{ old('total_protein', $nutritionPlan->total_protein ?? 0) }}</span>
                            <span class="text-sm font-bold text-blue-600">gramos</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Aporte: <span id="display_protein_kcal" class="font-bold text-blue-700">0</span> kcal</p>
                        <input type="hidden" name="total_protein" id="input_protein" value="{{ old('total_protein', $nutritionPlan->total_protein ?? 0) }}">
                    </div>

                    <!-- Carbohidratos -->
                    <div class="bg-gradient-to-br from-amber-500/10 via-white to-amber-50/40 border border-amber-200/80 rounded-2xl p-5 shadow-xs relative overflow-hidden group hover:border-amber-300 transition-all">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-amber-700 flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                Carbohidratos
                            </span>
                            <span class="text-xs font-bold px-2 py-0.5 rounded-md bg-amber-100/80 text-amber-700">4 kcal/g</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span id="display_carbs_g" class="text-3xl font-black text-slate-900 tracking-tight">{{ old('total_carbs', $nutritionPlan->total_carbs ?? 0) }}</span>
                            <span class="text-sm font-bold text-amber-600">gramos</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Aporte: <span id="display_carbs_kcal" class="font-bold text-amber-700">0</span> kcal</p>
                        <input type="hidden" name="total_carbs" id="input_carbs" value="{{ old('total_carbs', $nutritionPlan->total_carbs ?? 0) }}">
                    </div>

                    <!-- Grasas -->
                    <div class="bg-gradient-to-br from-emerald-500/10 via-white to-emerald-50/40 border border-emerald-200/80 rounded-2xl p-5 shadow-xs relative overflow-hidden group hover:border-emerald-300 transition-all">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                Grasas (Lípidos)
                            </span>
                            <span class="text-xs font-bold px-2 py-0.5 rounded-md bg-emerald-100/80 text-emerald-700">9 kcal/g</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span id="display_lipids_g" class="text-3xl font-black text-slate-900 tracking-tight">{{ old('total_fat', $nutritionPlan->total_fat ?? 0) }}</span>
                            <span class="text-sm font-bold text-emerald-600">gramos</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Aporte: <span id="display_lipids_kcal" class="font-bold text-emerald-700">0</span> kcal</p>
                        <input type="hidden" name="total_fat" id="input_fat" value="{{ old('total_fat', $nutritionPlan->total_fat ?? 0) }}">
                    </div>
                </div>
            </div>

            @include('admin.nutrition-plans._smae_builder')

            <!-- STEP 4: Meal Planner (Tiempos de Comida) -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 sm:p-8 transition-all hover:shadow-md">
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100 flex-wrap gap-4">
                    <div class="flex items-center gap-3">
                        <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-purple-50 text-purple-600 font-bold text-sm border border-purple-100">04</span>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Planificador de Tiempos de Comida</h3>
                            <p class="text-xs text-slate-500">Configura 2 opciones de menú por tiempo de comida con cálculo de equivalencia (±5%)</p>
                        </div>
                    </div>

                    <!-- Selector de Cantidad de Tiempos de Comida -->
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="text-xs font-bold text-slate-600">Tiempos de Comida:</span>
                        <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200/80 gap-1" id="quick_meal_buttons">
                            <button type="button" class="btn-quick-meals px-3 py-1.5 text-xs font-bold rounded-lg transition-all text-slate-600 hover:text-slate-900 cursor-pointer" data-count="3">3</button>
                            <button type="button" class="btn-quick-meals px-3 py-1.5 text-xs font-bold rounded-lg transition-all text-slate-600 hover:text-slate-900 cursor-pointer" data-count="4">4</button>
                            <button type="button" class="btn-quick-meals px-3 py-1.5 text-xs font-bold rounded-lg transition-all bg-indigo-600 text-white shadow-xs cursor-pointer" data-count="5">5</button>
                            <button type="button" class="btn-quick-meals px-3 py-1.5 text-xs font-bold rounded-lg transition-all text-slate-600 hover:text-slate-900 cursor-pointer" data-count="6">6</button>
                        </div>
                        <select id="select_meal_count" class="bg-white border border-slate-300 text-slate-700 text-xs font-bold rounded-xl px-2.5 py-1.5 focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                            <option value="1">1 tiempo</option>
                            <option value="2">2 tiempos</option>
                            <option value="3">3 tiempos</option>
                            <option value="4">4 tiempos</option>
                            <option value="5" selected>5 tiempos</option>
                            <option value="6">6 tiempos</option>
                            <option value="7">7 tiempos</option>
                            <option value="8">8 tiempos</option>
                        </select>
                        <button type="button" id="btn_add_meal"
                            class="inline-flex items-center gap-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold px-3 py-1.5 rounded-xl border border-indigo-200/60 shadow-xs transition-all active:scale-95 text-xs cursor-pointer"
                            title="Añadir un tiempo de comida adicional manual">
                            <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            + Tiempo
                        </button>
                    </div>
                </div>

                <div id="meals_container" class="space-y-5">
                    <!-- Meal templates injected via JS -->
                </div>

                <input type="hidden" name="meals_data" id="input_meals_data">
                <input type="hidden" name="save_as_new" id="input_save_as_new" value="0">
            </div>

            <!-- Form Actions Bar -->
            <div class="bg-white rounded-2xl shadow-md border border-slate-200 p-5 flex items-center justify-between flex-wrap gap-4 sticky bottom-4 z-20">
                <a href="{{ route('admin.nutrition-plans.index') }}"
                    class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold hover:bg-slate-50 transition-colors text-sm">
                    Cancelar
                </a>

                <div class="flex items-center gap-3 flex-wrap">
                    <button type="button" id="btn_save_as_new"
                        style="background-color: #059669; color: #ffffff;"
                        class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow-sm transition-all text-sm flex items-center gap-2 cursor-pointer"
                        title="Guarda una nueva copia de este plan asignada al cliente seleccionado sin modificar el original">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                        Guardar como Nuevo Plan
                    </button>

                    <button type="submit" id="btn_submit"
                        style="background-color: #2563eb; color: #ffffff;"
                        class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold shadow-md transition-all text-sm flex items-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Guardar Edición del Plan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Modal para añadir alimento desde Base de Datos / Manual / FatSecret -->
    <div id="modal_add_food" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs hidden z-[60] items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl overflow-hidden border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
            <!-- Modal Header -->
            <div class="px-6 py-4.5 border-b border-slate-100 flex justify-between items-center bg-gradient-to-r from-slate-50 to-white">
                <div class="flex items-center gap-2.5">
                    <span class="p-2 rounded-xl bg-blue-50 text-blue-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="font-bold text-slate-900 text-base" id="modal_food_title">Añadir Alimento al Tiempo de Comida</h4>
                            <span id="modal_option_badge" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700 border border-indigo-200">Opción 1</span>
                        </div>
                        <p class="text-xs text-slate-500">Consulta el catálogo nutricional por categoría o nombre y calcula sus macros automáticamente</p>
                    </div>
                </div>
                <button type="button" id="btn_close_modal" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="p-6 space-y-5 max-h-[82vh] overflow-y-auto">
                <input type="hidden" id="modal_meal_index">
                <input type="hidden" id="modal_food_index">
                <input type="hidden" id="modal_option_index" value="1">
                <input type="hidden" id="modal_fatsecret_id">

                <!-- BUSCADOR CATÁLOGO BASE DE DATOS NUTRICIONAL -->
                <div class="bg-gradient-to-br from-emerald-50/70 via-teal-50/40 to-slate-50 p-4 sm:p-5 rounded-2xl border border-emerald-200/80 space-y-3">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <label class="text-xs font-bold text-emerald-950 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"></path>
                            </svg>
                            Catálogo de Alimentos en Base de Datos
                        </label>
                        <div class="flex items-center gap-2">
                            <span id="db_results_count" class="text-[11px] font-semibold text-emerald-700 bg-emerald-100/80 px-2.5 py-0.5 rounded-full">
                                {{ count($catalogFoods ?? []) }} alimentos disponibles
                            </span>
                            @if(in_array(auth()->user()->role, ['admin', 'super_admin']))
                                <a href="{{ route('admin.foods.create') }}" target="_blank"
                                    class="inline-flex items-center gap-1 text-[11px] font-bold text-white bg-emerald-600 hover:bg-emerald-700 px-2.5 py-1 rounded-full shadow-2xs transition">
                                    <span>+ Dar de Alta Alimento</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                        <!-- Select por Categoría (sin repetir en BD) -->
                        <div class="sm:col-span-5">
                            <label for="db_category_select" class="block text-[11px] font-semibold text-slate-600 mb-1">Filtrar por Categoría</label>
                            <select id="db_category_select"
                                class="w-full rounded-xl border-slate-300 shadow-xs focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 text-sm py-2 px-3 bg-white font-medium text-slate-700">
                                <option value="">Todas las categorías</option>
                                @foreach($foodCategories ?? [] as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Buscador por Nombre -->
                        <div class="sm:col-span-7">
                            <label for="db_search_input" class="block text-[11px] font-semibold text-slate-600 mb-1">Buscar Alimento por Nombre</label>
                            <div class="relative">
                                <input type="text" id="db_search_input" placeholder="Ej. Pechuga de pollo, Arroz, Huevo, Leche, Avena..."
                                    class="w-full rounded-xl border-slate-300 shadow-xs focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 text-sm py-2 pl-9 pr-8 bg-white">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                                <button type="button" id="btn_clear_db_search" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Lista de Resultados de la Base de Datos -->
                    <div id="db_food_results" class="max-h-56 overflow-y-auto bg-white rounded-xl shadow-xs border border-emerald-100 divide-y divide-slate-100">
                        <!-- Injected dynamically via JS -->
                    </div>

                    <!-- Toggle Opcional para FatSecret Online -->
                    
                </div>

                <!-- BÚSQUEDA FATSECRET (Secundaria / Colapsable) -->
                <div id="fatsecret_search_box" class="hidden bg-gradient-to-br from-indigo-50/70 via-blue-50/50 to-slate-50 p-4 rounded-2xl border border-indigo-100/80">
                    <label class="block text-xs font-bold text-indigo-900 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        Buscador Nutricional Online (FatSecret API)
                    </label>
                    <div class="flex gap-2">
                        <input type="text" id="fs_search_input" placeholder="Ej. Producto de marca o alimento externo..." 
                            class="flex-1 rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 bg-white">
                        <button type="button" id="btn_fs_search" 
                            class="bg-indigo-600 text-white px-4 py-2 rounded-xl hover:bg-indigo-700 font-semibold text-sm flex items-center gap-1.5 shadow-sm active:scale-95 transition-all">
                            Buscar
                        </button>
                    </div>
                    <div id="fs_loading" class="hidden mt-2 text-xs font-medium text-indigo-600 flex items-center gap-1.5">
                        <svg class="animate-spin h-3.5 w-3.5" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        Consultando FatSecret...
                    </div>
                    <div id="fs_results" class="mt-3 max-h-48 overflow-y-auto hidden bg-white rounded-xl shadow-xs border border-indigo-100 divide-y divide-slate-100">
                    </div>
                </div>

                <!-- Banner del Alimento Seleccionado desde la BD -->
                <div id="selected_db_food_banner" class="hidden bg-emerald-50/90 border border-emerald-200 rounded-2xl p-3.5 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span id="selected_db_food_cat" class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-md"></span>
                            <h5 id="selected_db_food_title" class="text-sm font-bold text-slate-900 mt-1"></h5>
                        </div>
                        <span class="text-[11px] font-semibold text-emerald-700">Porciones de referencia:</span>
                    </div>
                    <div id="selected_db_food_portions" class="flex flex-wrap gap-1.5">
                        <!-- Quick portion buttons for the selected food -->
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="h-px bg-slate-200 flex-1"></div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Cantidad, Unidad y Cálculo de Macros</span>
                    <div class="h-px bg-slate-200 flex-1"></div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alimento seleccionado <span class="text-rose-500">*</span></label>
                    <input type="text" id="modal_food_name" placeholder="Selecciona un alimento del buscador o escríbelo..."
                        class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 font-medium">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label class="block text-xs font-semibold text-slate-700">Cantidad <span class="text-rose-500">*</span></label>
                            <span class="text-[10px] text-slate-400">Ej: 100, 150, 1, 1/2, 2</span>
                        </div>
                        <input type="text" id="modal_food_qty" value="100" placeholder="100"
                            class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 font-bold text-slate-900">
                        <div id="fraction_quick_buttons" class="flex flex-wrap gap-1 mt-2">
                            <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 rounded-lg px-2 py-0.5 font-semibold text-slate-700 transition-colors" data-val="1/4">1/4</button>
                            <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 rounded-lg px-2 py-0.5 font-semibold text-slate-700 transition-colors" data-val="1/3">1/3</button>
                            <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 rounded-lg px-2 py-0.5 font-semibold text-slate-700 transition-colors" data-val="1/2">1/2</button>
                            <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 rounded-lg px-2 py-0.5 font-semibold text-slate-700 transition-colors" data-val="3/4">3/4</button>
                            <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 rounded-lg px-2 py-0.5 font-semibold text-slate-700 transition-colors" data-val="1">1</button>
                            <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 rounded-lg px-2 py-0.5 font-semibold text-slate-700 transition-colors" data-val="1 1/2">1 1/2</button>
                            <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 rounded-lg px-2 py-0.5 font-semibold text-slate-700 transition-colors" data-val="2">2</button>
                            <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 rounded-lg px-2 py-0.5 font-semibold text-slate-700 transition-colors" data-val="100">100</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Unidad de Medida</label>
                        <select id="modal_food_unit"
                            class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 text-sm py-2 px-3 bg-white font-semibold text-slate-800">
                            <option value="g">Gramos (g)</option>
                            <option value="ml">Mililitros (ml)</option>
                            <option value="taza">Taza (1 taza)</option>
                            <option value="pz">Pieza (1 pieza)</option>
                            <option value="cda">Cucharada (1 cda)</option>
                            <option value="cdita">Cucharadita (cdita)</option>
                            <option value="porcion">Porción</option>
                            <option value="rebanada">Rebanada</option>
                            <option value="scoop">Scoop / Medida</option>
                            <option value="vaso">Vaso</option>
                            <option value="lata">Lata</option>
                        </select>
                        <p id="unit_portion_detail_hint" class="text-[11px] text-emerald-700 font-medium mt-1.5 min-h-[16px]"></p>
                    </div>
                </div>

                <!-- Nutrition Breakdown for the quantity and unit entered (Always Visible) -->
                <div id="macro_breakdown_container" class="border border-slate-200 bg-slate-50/80 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2.5">
                        <p class="text-xs font-bold text-slate-700 uppercase tracking-wider">Cálculo de Macronutrientes según Cantidad y Unidad</p>
                        <span id="macro_calc_formula_badge" class="text-[11px] font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-md">Tiempo real</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="bg-white p-2.5 rounded-xl border border-slate-200/80 text-center">
                            <label class="block text-[11px] text-slate-600 font-bold mb-0.5">Kcal (Calorías)</label>
                            <input type="number" id="modal_food_cals" step="0.1" value="0"
                                class="w-full text-center text-sm font-black text-slate-900 rounded-lg border-slate-200 shadow-xs focus:border-indigo-500 py-1">
                        </div>
                        <div class="bg-blue-50/60 p-2.5 rounded-xl border border-blue-200/80 text-center">
                            <label class="block text-[11px] text-blue-700 font-bold mb-0.5">Proteína (g)</label>
                            <input type="number" id="modal_food_prot" step="0.1" value="0"
                                class="w-full text-center text-sm font-black text-blue-700 rounded-lg border-blue-200 shadow-xs focus:border-blue-500 py-1">
                        </div>
                        <div class="bg-amber-50/60 p-2.5 rounded-xl border border-amber-200/80 text-center">
                            <label class="block text-[11px] text-amber-700 font-bold mb-0.5">Carbos (g)</label>
                            <input type="number" id="modal_food_carbs" step="0.1" value="0"
                                class="w-full text-center text-sm font-black text-amber-700 rounded-lg border-amber-200 shadow-xs focus:border-amber-500 py-1">
                        </div>
                        <div class="bg-emerald-50/60 p-2.5 rounded-xl border border-emerald-200/80 text-center">
                            <label class="block text-[11px] text-emerald-700 font-bold mb-0.5">Grasa (g)</label>
                            <input type="number" id="modal_food_fat" step="0.1" value="0"
                                class="w-full text-center text-sm font-black text-emerald-700 rounded-lg border-emerald-200 shadow-xs focus:border-emerald-500 py-1">
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex justify-end gap-3">
                    <button type="button" onclick="document.getElementById('btn_close_modal').click()"
                        class="px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                        Cancelar
                    </button>
                    <button type="button" id="btn_save_food"
                        class="bg-indigo-600 text-white px-6 py-2.5 rounded-xl font-bold hover:bg-indigo-700 transition-colors shadow-md shadow-indigo-500/20 active:scale-95 text-sm flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span id="btn_save_food_text">Añadir a la Comida</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const DB_CATALOG_FOODS = @json($catalogFoods ?? []);
        document.addEventListener('DOMContentLoaded', function () {
            const clientSelect = document.getElementById('client_id');
            const calcGender = document.getElementById('calc_gender');
            const calcWeight = document.getElementById('calc_weight');
            const calcHeight = document.getElementById('calc_height');
            const calcAge = document.getElementById('calc_age');
            const calcActivity = document.getElementById('calc_activity');
            const calcFormula = document.getElementById('calc_formula');
            const calcObjective = document.getElementById('calc_objective');
            const calcAdjustment = document.getElementById('calc_adjustment');

            const calcProteinKg = document.getElementById('calc_protein_kg');
            const calcLipidsKg = document.getElementById('calc_lipids_kg');
            const displayCarbsKg = document.getElementById('display_carbs_kg');

            const displayTdee = document.getElementById('display_tdee');
            const displayTarget = document.getElementById('display_target');
            const displayProteinG = document.getElementById('display_protein_g');
            const displayProteinKcal = document.getElementById('display_protein_kcal');
            const displayCarbsG = document.getElementById('display_carbs_g');
            const displayCarbsKcal = document.getElementById('display_carbs_kcal');
            const displayLipidsG = document.getElementById('display_lipids_g');
            const displayLipidsKcal = document.getElementById('display_lipids_kcal');

            const inputTargetCalories = document.getElementById('input_target_calories');
            const inputProtein = document.getElementById('input_protein');
            const inputCarbs = document.getElementById('input_carbs');
            const inputFat = document.getElementById('input_fat');
            const btnSubmit = document.getElementById('btn_submit');
            const btnCalculate = document.getElementById('btn_calculate');

            // Meal Builder UI Elements
            const btnAddMeal = document.getElementById('btn_add_meal');
            const mealsContainer = document.getElementById('meals_container');
            const inputMealsData = document.getElementById('input_meals_data');
            const form = document.getElementById('nutrition-form');

            // Modal Elements
            const modalAddFood = document.getElementById('modal_add_food');
            const btnCloseModal = document.getElementById('btn_close_modal');
            const modalMealIndex = document.getElementById('modal_meal_index');
            const modalFoodIndex = document.getElementById('modal_food_index');
            const modalOptionIndex = document.getElementById('modal_option_index');
            const modalOptionBadge = document.getElementById('modal_option_badge');
            const modalFoodTitle = document.getElementById('modal_food_title');
            const btnSaveFoodText = document.getElementById('btn_save_food_text');
            const modalFoodName = document.getElementById('modal_food_name');
            const modalFoodQty = document.getElementById('modal_food_qty');
            const modalFoodUnit = document.getElementById('modal_food_unit');
            const modalFoodCals = document.getElementById('modal_food_cals');
            const modalFoodProt = document.getElementById('modal_food_prot');
            const modalFoodCarbs = document.getElementById('modal_food_carbs');
            const modalFoodFat = document.getElementById('modal_food_fat');
            const btnSaveFood = document.getElementById('btn_save_food');

            let targetCals = {{ (float) ($nutritionPlan->target_calories ?? 0) }};
            let w = {{ (float) ($nutritionPlan->weight ?? 0) }};
            let meals = [];

            function formatServingSize(qty) {
                if (qty === null || qty === undefined || qty === '') return '0';
                const str = String(qty).trim();
                if (str.includes('/')) return str;
                const num = parseFloat(str);
                return isNaN(num) ? str : String(num);
            }

            function ensureFoodBase(food) {
                if (!food._baseQty || food._baseQty <= 0) {
                    const cur = parseQuantityValue(food.serving_size) || 1;
                    food._baseQty = cur;
                    food._baseCals = parseFloat(food.calories || 0);
                    food._baseProt = parseFloat(food.protein || 0);
                    food._baseCarbs = parseFloat(food.carbs || 0);
                    food._baseFat = parseFloat(food.fat || 0);
                }
            }

            function updateMealsData() {
                inputMealsData.value = JSON.stringify(meals);
                window.meals = meals;
            }

            const defaultMealNames = {
                1: ['Comida 1'],
                2: ['Comida 1', 'Comida 2'],
                3: ['Desayuno', 'Comida', 'Cena'],
                4: ['Desayuno', 'Almuerzo', 'Comida', 'Cena'],
                5: ['Desayuno', 'Colación Matutina', 'Comida', 'Colación Vespertina', 'Cena'],
                6: ['Desayuno', 'Media Mañana', 'Comida', 'Merienda', 'Cena', 'Colación Nocturna'],
                7: ['Desayuno', 'Media Mañana', 'Comida', 'Merienda', 'Cena', 'Colación 1', 'Colación 2'],
                8: ['Desayuno', 'Media Mañana', 'Almuerzo', 'Comida', 'Merienda', 'Pre-Entreno', 'Cena', 'Post-Cena'],
            };

            function syncMealCountControls(count) {
                document.querySelectorAll('.btn-quick-meals').forEach(btn => {
                    const c = parseInt(btn.getAttribute('data-count'));
                    if (c === count) {
                        btn.className = 'btn-quick-meals px-3 py-1.5 text-xs font-bold rounded-lg transition-all bg-indigo-600 text-white shadow-xs cursor-pointer';
                    } else {
                        btn.className = 'btn-quick-meals px-3 py-1.5 text-xs font-bold rounded-lg transition-all text-slate-600 hover:text-slate-900 cursor-pointer';
                    }
                });
                const sel = document.getElementById('select_meal_count');
                if (sel) {
                    sel.value = String(count);
                }
            }

            function setMealCount(targetCount) {
                targetCount = Math.max(1, Math.min(8, parseInt(targetCount) || 5));
                if (meals.length === 0) {
                    const names = defaultMealNames[targetCount] || Array.from({length: targetCount}, (_, i) => `Comida ${i + 1}`);
                    meals = names.map(name => ({
                        name: name,
                        time: '',
                        active_option: 1,
                        foods: [],
                        foods_option_2: []
                    }));
                } else if (meals.length < targetCount) {
                    const suggested = defaultMealNames[targetCount] || [];
                    while (meals.length < targetCount) {
                        const idx = meals.length;
                        meals.push({
                            name: suggested[idx] || `Comida ${idx + 1}`,
                            time: '',
                            active_option: 1,
                            foods: [],
                            foods_option_2: []
                        });
                    }
                } else if (meals.length > targetCount) {
                    const hasFoodsInRemoved = meals.slice(targetCount).some(m => (m.foods?.length > 0) || (m.foods_option_2?.length > 0));
                    if (hasFoodsInRemoved) {
                        if (!confirm(`Reducir a ${targetCount} tiempos de comida eliminará las comidas adicionales que contienen alimentos. ¿Deseas continuar?`)) {
                            syncMealCountControls(meals.length);
                            return;
                        }
                    }
                    meals = meals.slice(0, targetCount);
                }
                syncMealCountControls(meals.length);
                renderMeals();
            }

            function calcDiffPercent(v1, v2) {
                const base = Math.max(v1, v2);
                if (base <= 0) return 0;
                return Math.round((Math.abs(v1 - v2) / base) * 1000) / 10;
            }

            function renderMeals() {
                mealsContainer.innerHTML = '';

                if (meals.length === 0) {
                    mealsContainer.innerHTML = `
                        <div class="text-center py-12 px-4 border-2 border-dashed border-slate-200 rounded-2xl bg-slate-50/50">
                            <div class="w-12 h-12 mx-auto mb-3 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                            </div>
                            <h4 class="text-sm font-bold text-slate-800">No hay tiempos de comida agregados</h4>
                            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Selecciona arriba cuántos tiempos de comida deseas (3, 4, 5, 6...) para generarlos al instante.</p>
                        </div>`;
                    updateMealsData();
                    return;
                }

                let planTotalCalsOpt1 = 0, planTotalProtOpt1 = 0, planTotalCarbsOpt1 = 0, planTotalFatOpt1 = 0;
                let planTotalCalsOpt2 = 0, planTotalProtOpt2 = 0, planTotalCarbsOpt2 = 0, planTotalFatOpt2 = 0;
                let anyMealWarning = false;

                meals.forEach((meal, mealIndex) => {
                    if (!meal.foods) meal.foods = [];
                    if (!meal.foods_option_2) meal.foods_option_2 = [];
                    if (!meal.active_option) meal.active_option = 1;

                    // Totales Opción 1
                    let cals1 = 0, prot1 = 0, carbs1 = 0, fat1 = 0;
                    meal.foods.forEach(f => {
                        ensureFoodBase(f);
                        cals1 += parseFloat(f.calories || 0);
                        prot1 += parseFloat(f.protein || 0);
                        carbs1 += parseFloat(f.carbs || 0);
                        fat1 += parseFloat(f.fat || 0);
                    });

                    // Totales Opción 2
                    let cals2 = 0, prot2 = 0, carbs2 = 0, fat2 = 0;
                    meal.foods_option_2.forEach(f => {
                        ensureFoodBase(f);
                        cals2 += parseFloat(f.calories || 0);
                        prot2 += parseFloat(f.protein || 0);
                        carbs2 += parseFloat(f.carbs || 0);
                        fat2 += parseFloat(f.fat || 0);
                    });

                    planTotalCalsOpt1 += cals1;
                    planTotalProtOpt1 += prot1;
                    planTotalCarbsOpt1 += carbs1;
                    planTotalFatOpt1 += fat1;

                    planTotalCalsOpt2 += (meal.foods_option_2.length > 0 ? cals2 : cals1);
                    planTotalProtOpt2 += (meal.foods_option_2.length > 0 ? prot2 : prot1);
                    planTotalCarbsOpt2 += (meal.foods_option_2.length > 0 ? carbs2 : carbs1);
                    planTotalFatOpt2 += (meal.foods_option_2.length > 0 ? fat2 : fat1);

                    const activeOpt = meal.active_option;
                    const activeFoods = activeOpt === 2 ? meal.foods_option_2 : meal.foods;

                    // Comparación de tolerancia (máximo 10% de diferencia)
                    const diffCals = calcDiffPercent(cals1, cals2);
                    const diffProt = calcDiffPercent(prot1, prot2);
                    const diffCarbs = calcDiffPercent(carbs1, carbs2);
                    const diffFat = calcDiffPercent(fat1, fat2);

                    const hasOpt1 = meal.foods.length > 0;
                    const hasOpt2 = meal.foods_option_2.length > 0;

                    const calsExceeded = hasOpt1 && hasOpt2 && diffCals > 10.0;
                    const protExceeded = hasOpt1 && hasOpt2 && diffProt > 10.0;
                    const carbsExceeded = hasOpt1 && hasOpt2 && diffCarbs > 10.0;
                    const fatExceeded = hasOpt1 && hasOpt2 && diffFat > 10.0;

                    const hasExceeded = calsExceeded || protExceeded || carbsExceeded || fatExceeded;
                    if (hasExceeded) anyMealWarning = true;

                    // Renderizado de lista de alimentos de la opción activa
                    let foodsHtml = '';
                    if (activeFoods && activeFoods.length > 0) {
                        foodsHtml = `<ul class="divide-y divide-slate-100 border-t border-slate-100 mt-2">`;
                        activeFoods.forEach((food, foodIndex) => {
                            ensureFoodBase(food);
                            foodsHtml += `
                                <li class="py-2.5 px-3 rounded-xl hover:bg-slate-50 flex justify-between items-center group transition-colors gap-3" data-meal-idx="${mealIndex}" data-food-idx="${foodIndex}" data-opt="${activeOpt}">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-2.5 h-2.5 rounded-full ${activeOpt === 1 ? 'bg-indigo-500' : 'bg-purple-500'} shrink-0"></div>
                                        <div class="min-w-0">
                                            <p class="font-bold text-sm text-slate-800 truncate">${food.name}</p>
                                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                <!-- Cantidad editable directamente -->
                                                <div class="inline-flex items-center gap-1 bg-white border border-slate-200/90 rounded-lg px-2 py-0.5 shadow-2xs hover:border-indigo-400 focus-within:ring-2 focus-within:ring-indigo-500 focus-within:border-indigo-500 transition-all" title="Haz clic para modificar la cantidad">
                                                    <span class="text-[10px] font-bold text-slate-400 uppercase select-none">Cant:</span>
                                                    <input type="text" 
                                                        value="${formatServingSize(food.serving_size)}" 
                                                        class="food-qty-input w-12 sm:w-14 text-xs font-bold text-slate-900 bg-transparent text-center border-0 p-0 focus:ring-0 focus:outline-none"
                                                        data-meal-idx="${mealIndex}" 
                                                        data-food-idx="${foodIndex}"
                                                        data-opt="${activeOpt}"
                                                        title="Modificar cantidad de este alimento">
                                                    <span class="text-xs font-semibold text-slate-600 select-none">${food.serving_unit}</span>
                                                </div>
                                                <span class="food-cals-badge text-xs font-bold px-2 py-0.5 bg-slate-900 text-white rounded-md">
                                                    <span class="food-cals-val">${parseFloat(food.calories || 0).toFixed(0)}</span> kcal
                                                </span>
                                                <span class="food-prot-badge text-[11px] font-semibold px-2 py-0.5 bg-blue-50 text-blue-700 rounded-md border border-blue-100">
                                                    <span class="food-prot-val">P: ${parseFloat(food.protein || 0).toFixed(1)}g</span>
                                                </span>
                                                <span class="food-carbs-badge text-[11px] font-semibold px-2 py-0.5 bg-amber-50 text-amber-700 rounded-md border border-amber-100">
                                                    <span class="food-carbs-val">C: ${parseFloat(food.carbs || 0).toFixed(1)}g</span>
                                                </span>
                                                <span class="food-fat-badge text-[11px] font-semibold px-2 py-0.5 bg-emerald-50 text-emerald-700 rounded-md border border-emerald-100">
                                                    <span class="food-fat-val">G: ${parseFloat(food.fat || 0).toFixed(1)}g</span>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button type="button" class="btn-edit-food text-slate-400 hover:text-indigo-600 p-1.5 rounded-lg hover:bg-indigo-50 transition-colors cursor-pointer" data-meal-idx="${mealIndex}" data-food-idx="${foodIndex}" data-opt="${activeOpt}" title="Modificar alimento / porción">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                        <button type="button" class="btn-remove-food text-slate-300 hover:text-rose-500 p-1.5 rounded-lg hover:bg-rose-50 transition-colors cursor-pointer" data-meal-idx="${mealIndex}" data-food-idx="${foodIndex}" data-opt="${activeOpt}" title="Eliminar alimento">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                </li>`;
                        });
                        foodsHtml += `</ul>`;
                    } else {
                        foodsHtml = `<div class="py-4 text-center text-xs text-slate-400 italic">Sin alimentos registrados en la Opción ${activeOpt} aún ${activeOpt === 2 ? '(la Opción 2 es opcional)' : ''}</div>`;
                    }

                    // Renderizado del comparador de equivalencia (Opción 1 vs Opción 2)
                    let comparisonHtml = '';
                    if (hasOpt1 && hasOpt2) {
                        if (hasExceeded) {
                            let exceededList = [];
                            if (calsExceeded) exceededList.push(`Calorías (Δ ${diffCals}%)`);
                            if (protExceeded) exceededList.push(`Proteínas (Δ ${diffProt}%)`);
                            if (carbsExceeded) exceededList.push(`Carbohidratos (Δ ${diffCarbs}%)`);
                            if (fatExceeded) exceededList.push(`Grasas (Δ ${diffFat}%)`);

                            comparisonHtml = `
                                <div class="mt-3 p-3.5 rounded-xl bg-amber-50/90 border border-amber-300 text-amber-950 text-xs">
                                    <div class="flex items-start gap-2.5">
                                        <span class="text-amber-600 font-bold text-base shrink-0 leading-none">⚠️</span>
                                        <div class="flex-1">
                                            <div class="flex items-center justify-between flex-wrap gap-1">
                                                <p class="font-bold text-amber-950">Advertencia al Coach: Variación mayor al 10% entre menús</p>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-200 text-amber-900 uppercase">Ajustar Alimentos</span>
                                            </div>
                                            <p class="text-amber-800 text-[11px] mt-0.5">La diferencia entre Opción 1 y Opción 2 supera el 10% de tolerancia en: <strong>${exceededList.join(', ')}</strong>. Ajusta alimentos o porciones en cualquiera de las opciones para equilibrarlas.</p>
                                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-2 pt-2 border-t border-amber-200/70 text-center font-semibold">
                                                <div class="p-1.5 rounded-lg ${calsExceeded ? 'bg-rose-100 text-rose-800 border border-rose-300' : 'bg-white/80 text-slate-700'}">
                                                    <span class="block text-[10px] uppercase text-slate-500">Calorías</span>
                                                    <span>${cals1.toFixed(0)} vs ${cals2.toFixed(0)}</span>
                                                    <span class="block text-[10px] font-bold ${calsExceeded ? 'text-rose-600' : 'text-emerald-600'}">Δ ${diffCals}%</span>
                                                </div>
                                                <div class="p-1.5 rounded-lg ${protExceeded ? 'bg-rose-100 text-rose-800 border border-rose-300' : 'bg-white/80 text-slate-700'}">
                                                    <span class="block text-[10px] uppercase text-slate-500">Proteína</span>
                                                    <span>${prot1.toFixed(1)}g vs ${prot2.toFixed(1)}g</span>
                                                    <span class="block text-[10px] font-bold ${protExceeded ? 'text-rose-600' : 'text-emerald-600'}">Δ ${diffProt}%</span>
                                                </div>
                                                <div class="p-1.5 rounded-lg ${carbsExceeded ? 'bg-rose-100 text-rose-800 border border-rose-300' : 'bg-white/80 text-slate-700'}">
                                                    <span class="block text-[10px] uppercase text-slate-500">Carbos</span>
                                                    <span>${carbs1.toFixed(1)}g vs ${carbs2.toFixed(1)}g</span>
                                                    <span class="block text-[10px] font-bold ${carbsExceeded ? 'text-rose-600' : 'text-emerald-600'}">Δ ${diffCarbs}%</span>
                                                </div>
                                                <div class="p-1.5 rounded-lg ${fatExceeded ? 'bg-rose-100 text-rose-800 border border-rose-300' : 'bg-white/80 text-slate-700'}">
                                                    <span class="block text-[10px] uppercase text-slate-500">Grasas</span>
                                                    <span>${fat1.toFixed(1)}g vs ${fat2.toFixed(1)}g</span>
                                                    <span class="block text-[10px] font-bold ${fatExceeded ? 'text-rose-600' : 'text-emerald-600'}">Δ ${diffFat}%</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>`;
                        } else {
                            comparisonHtml = `
                                <div class="mt-3 p-2.5 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-xs">
                                    <div class="flex items-center justify-between flex-wrap gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="text-emerald-600 font-bold">✅</span>
                                            <span class="font-bold text-emerald-950">Menús Equivalentes: Opción 1 y Opción 2 cumplen con la variación máxima del 10%</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-[11px] font-semibold text-emerald-800">
                                            <span>Δ Kcal: ${diffCals}%</span> &bull;
                                            <span>Δ Pro: ${diffProt}%</span> &bull;
                                            <span>Δ Car: ${diffCarbs}%</span> &bull;
                                            <span>Δ Gra: ${diffFat}%</span>
                                        </div>
                                    </div>
                                </div>`;
                        }
                    } else if (hasOpt1 && !hasOpt2) {
                        comparisonHtml = `
                            <div class="mt-3 p-2.5 rounded-xl bg-indigo-50/70 border border-indigo-100 text-indigo-900 text-xs flex items-center justify-between flex-wrap gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-indigo-500 font-bold">ℹ️</span>
                                    <span class="text-slate-600">La <strong>Opción 2 es opcional</strong>. Si deseas ofrecer una alternativa equivalente (máx. 10% de variación), añade alimentos o copia la Opción 1.</span>
                                </div>
                                <button type="button" class="btn-copy-option text-[11px] font-bold text-indigo-700 hover:text-indigo-900 bg-white hover:bg-indigo-100 px-3 py-1 rounded-lg border border-indigo-200 shadow-2xs transition-all cursor-pointer" data-meal-idx="${mealIndex}">
                                    Copiar Opción 1 a Opción 2
                                </button>
                            </div>`;
                    }

                    mealsContainer.innerHTML += `
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs hover:border-indigo-200 transition-all space-y-3.5">
                            <!-- Cabecera del tiempo de comida -->
                            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 pb-3 border-b border-slate-100">
                                <div class="flex-1 mr-4 flex items-center gap-2.5">
                                    <span class="p-2 rounded-xl bg-indigo-50 text-indigo-600 shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                        </svg>
                                    </span>
                                    <input type="text" class="meal-name-input font-bold text-slate-900 border-b-2 border-dashed border-slate-200 hover:border-indigo-400 focus:border-indigo-600 bg-transparent py-1 px-1 focus:ring-0 w-full placeholder-slate-400 focus:outline-none transition-colors text-base" value="${meal.name ? meal.name : ''}" data-meal-idx="${mealIndex}" placeholder="Ej. Desayuno, Almuerzo, Merienda, Cena...">
                                </div>
                                <div class="flex items-center justify-between sm:justify-end gap-2 flex-wrap">
                                    <div class="flex items-center gap-1 bg-slate-50 px-2.5 py-1 rounded-xl border border-slate-200 text-xs">
                                        <span class="text-slate-400 font-medium">Hora:</span>
                                        <input type="time" class="meal-time-input bg-transparent border-0 p-0 text-slate-700 text-xs font-semibold focus:ring-0 cursor-pointer" value="${meal.time || ''}" data-meal-idx="${mealIndex}">
                                    </div>
                                    <button type="button" class="btn-remove-meal text-slate-400 hover:text-rose-600 p-1.5 rounded-lg hover:bg-rose-50 transition-colors cursor-pointer" data-meal-idx="${mealIndex}" title="Eliminar tiempo de comida">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Barra de Selección de Menús: Opción 1 vs Opción 2 -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/80 p-2.5 rounded-xl border border-slate-200/60">
                                <div class="flex items-center gap-2">
                                    <button type="button" class="btn-switch-option px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 cursor-pointer ${activeOpt === 1 ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200'}" data-meal-idx="${mealIndex}" data-opt="1">
                                        <span>Opción 1</span>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded ${activeOpt === 1 ? 'bg-indigo-700 text-white' : 'bg-slate-100 text-slate-600'}">${cals1.toFixed(0)} kcal &bull; P: ${prot1.toFixed(0)}g</span>
                                    </button>
                                    <button type="button" class="btn-switch-option px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 cursor-pointer ${activeOpt === 2 ? 'bg-purple-600 text-white shadow-xs' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200'}" data-meal-idx="${mealIndex}" data-opt="2">
                                        <span>Opción 2 <span class="text-[9px] font-normal opacity-85">(Opcional)</span></span>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded ${activeOpt === 2 ? 'bg-purple-700 text-white' : 'bg-slate-100 text-slate-600'}">${cals2.toFixed(0)} kcal &bull; P: ${prot2.toFixed(0)}g</span>
                                    </button>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button" class="btn-open-modal text-xs font-bold ${activeOpt === 1 ? 'text-indigo-600 bg-indigo-50 hover:bg-indigo-100' : 'text-purple-600 bg-purple-50 hover:bg-purple-100'} px-3.5 py-1.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs" data-meal-idx="${mealIndex}" data-opt="${activeOpt}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                        + Añadir Alimento a Opción ${activeOpt}
                                    </button>
                                </div>
                            </div>

                            <!-- Lista de alimentos de la opción activa -->
                            ${foodsHtml}

                            <!-- Comparador de equivalencia (Opción 1 vs Opción 2 con regla del 10%) -->
                            ${comparisonHtml}
                        </div>`;
                });

                // Resumen acumulado del plan (mostrando Opción 1 y Opción 2)
                mealsContainer.innerHTML += `
                    <div class="bg-slate-900 text-white rounded-2xl p-5 flex flex-col gap-3 shadow-md">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-white/10 pb-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-300">Resumen Nutricional del Plan</p>
                                <p class="text-xs text-slate-400">Totales diarios calculados por cada opción de menú</p>
                            </div>
                            ${anyMealWarning ? `
                                <div class="px-3 py-1 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-300 text-xs font-bold flex items-center gap-1.5">
                                    <span>⚠️</span>
                                    <span>Hay comidas que superan el 10% de variación entre opciones</span>
                                </div>` : `
                                <div class="px-3 py-1 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-xs font-bold flex items-center gap-1.5">
                                    <span>✅</span>
                                    <span>Opciones balanceadas</span>
                                </div>`}
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                            <div class="bg-white/5 rounded-xl p-3 border border-white/10">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="font-bold text-indigo-300 uppercase tracking-wider text-[11px]">Menú Completo: Opción 1</span>
                                    <span id="plan_total_cals" class="font-bold text-white bg-indigo-600 px-2 py-0.5 rounded">${planTotalCalsOpt1.toFixed(0)} kcal</span>
                                </div>
                                <div class="flex items-center gap-3 text-slate-300 text-[11px]">
                                    <span id="plan_total_prot">Proteína: <strong>${planTotalProtOpt1.toFixed(1)}g</strong></span>
                                    <span id="plan_total_carbs">Carbos: <strong>${planTotalCarbsOpt1.toFixed(1)}g</strong></span>
                                    <span id="plan_total_fat">Grasas: <strong>${planTotalFatOpt1.toFixed(1)}g</strong></span>
                                </div>
                            </div>

                            <div class="bg-white/5 rounded-xl p-3 border border-white/10">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="font-bold text-purple-300 uppercase tracking-wider text-[11px]">Menú Completo: Opción 2</span>
                                    <span class="font-bold text-white bg-purple-600 px-2 py-0.5 rounded">${planTotalCalsOpt2.toFixed(0)} kcal</span>
                                </div>
                                <div class="flex items-center gap-3 text-slate-300 text-[11px]">
                                    <span>Proteína: <strong>${planTotalProtOpt2.toFixed(1)}g</strong></span>
                                    <span>Carbos: <strong>${planTotalCarbsOpt2.toFixed(1)}g</strong></span>
                                    <span>Grasas: <strong>${planTotalFatOpt2.toFixed(1)}g</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                updateMealsData();
                attachMealEventListeners();
            }

            // --- CATÁLOGO DE ALIMENTOS EN BASE DE DATOS Y CÁLCULO DE MACROS ---
            const dbCategorySelect = document.getElementById('db_category_select');
            const dbSearchInput = document.getElementById('db_search_input');
            const btnClearDbSearch = document.getElementById('btn_clear_db_search');
            const dbFoodResults = document.getElementById('db_food_results');
            const dbResultsCount = document.getElementById('db_results_count');
            const selectedDbFoodBanner = document.getElementById('selected_db_food_banner');
            const selectedDbFoodCat = document.getElementById('selected_db_food_cat');
            const selectedDbFoodTitle = document.getElementById('selected_db_food_title');
            const selectedDbFoodPortions = document.getElementById('selected_db_food_portions');
            const unitPortionDetailHint = document.getElementById('unit_portion_detail_hint');
            const macroCalcFormulaBadge = document.getElementById('macro_calc_formula_badge');
            const btnToggleFatsecret = document.getElementById('btn_toggle_fatsecret');
            const fatsecretSearchBox = document.getElementById('fatsecret_search_box');
            const modalFatsecretId = document.getElementById('modal_fatsecret_id');

            let currentSelectedDbFood = null;

            if (btnToggleFatsecret && fatsecretSearchBox) {
                btnToggleFatsecret.addEventListener('click', function () {
                    fatsecretSearchBox.classList.toggle('hidden');
                });
            }

            function normalizeText(str) {
                return String(str || '')
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '');
            }

            function parseQuantityValue(raw) {
                const str = String(raw || '').trim().replace(',', '.');
                if (!str) return 0;
                if (str.includes('/')) {
                    try {
                        const parts = str.split(/\s+/);
                        if (parts.length === 2) {
                            const frac = parts[1].split('/');
                            return (parseFloat(parts[0]) || 0) + ((parseFloat(frac[0]) || 0) / (parseFloat(frac[1]) || 1));
                        } else {
                            const frac = parts[0].split('/');
                            return (parseFloat(frac[0]) || 0) / (parseFloat(frac[1]) || 1);
                        }
                    } catch (e) {
                        return 0;
                    }
                }
                return parseFloat(str) || 0;
            }

            function findPortionForUnit(foodItem, unitValue) {
                if (!foodItem || !Array.isArray(foodItem.portions) || foodItem.portions.length === 0) {
                    return null;
                }
                const portions = foodItem.portions;
                const portion100 = portions.find(p => Number(p.base_quantity) === 100 || ['g', 'ml'].includes(p.base_unit));
                const portionTaza = portions.find(p => p.base_unit === 'taza');
                const portionPz = portions.find(p => p.base_unit === 'pz');
                const portionCda = portions.find(p => p.base_unit === 'cda');

                if (unitValue === 'g' || unitValue === 'ml') {
                    if (portion100) {
                        return {
                            ...portion100,
                            effectiveBaseQty: 100,
                            hint: `Base: ${portion100.portion_type} (${portion100.portion_detail || '100 ' + unitValue}) = ${portion100.calories} kcal`
                        };
                    }
                }

                if (unitValue === 'taza' || unitValue === 'vaso') {
                    if (portionTaza) {
                        return {
                            ...portionTaza,
                            effectiveBaseQty: 1,
                            hint: `1 ${unitValue} (${portionTaza.portion_detail || '240 ml'}) = ${portionTaza.calories} kcal`
                        };
                    }
                    if (portion100) {
                        const factor = 2.4;
                        return {
                            calories: portion100.calories * factor,
                            protein: portion100.protein * factor,
                            carbs: portion100.carbs * factor,
                            fat: portion100.fat * factor,
                            effectiveBaseQty: 1,
                            hint: `Equivalencia aprox: 1 ${unitValue} (240 g/ml)`
                        };
                    }
                }

                if (['pz', 'porcion', 'rebanada', 'scoop', 'lata'].includes(unitValue)) {
                    if (portionPz) {
                        return {
                            ...portionPz,
                            effectiveBaseQty: 1,
                            hint: `${portionPz.portion_type} (${portionPz.portion_detail || '1 pieza'}) = ${portionPz.calories} kcal`
                        };
                    }
                    if (portionCda && unitValue === 'scoop') {
                        return {
                            ...portionCda,
                            effectiveBaseQty: 1,
                            hint: `Base: ${portionCda.portion_detail || '1 medida'} = ${portionCda.calories} kcal`
                        };
                    }
                    if (portion100) {
                        const stdGrams = unitValue === 'rebanada' || unitValue === 'scoop' ? 30 : 100;
                        const factor = stdGrams / 100;
                        return {
                            calories: portion100.calories * factor,
                            protein: portion100.protein * factor,
                            carbs: portion100.carbs * factor,
                            fat: portion100.fat * factor,
                            effectiveBaseQty: 1,
                            hint: `Equivalencia aprox: 1 ${unitValue} (${stdGrams} g)`
                        };
                    }
                }

                if (unitValue === 'cda') {
                    if (portionCda) {
                        return {
                            ...portionCda,
                            effectiveBaseQty: 1,
                            hint: `1 cda (${portionCda.portion_detail || '15 g/ml'}) = ${portionCda.calories} kcal`
                        };
                    }
                    if (portion100) {
                        const factor = 0.15;
                        return {
                            calories: portion100.calories * factor,
                            protein: portion100.protein * factor,
                            carbs: portion100.carbs * factor,
                            fat: portion100.fat * factor,
                            effectiveBaseQty: 1,
                            hint: `Equivalencia aprox: 1 cda (15 g/ml)`
                        };
                    }
                }

                if (unitValue === 'cdita') {
                    if (portionCda) {
                        return {
                            calories: portionCda.calories / 3,
                            protein: portionCda.protein / 3,
                            carbs: portionCda.carbs / 3,
                            fat: portionCda.fat / 3,
                            effectiveBaseQty: 1,
                            hint: `1 cdita (1/3 de cda · ~5 g/ml)`
                        };
                    }
                    if (portion100) {
                        const factor = 0.05;
                        return {
                            calories: portion100.calories * factor,
                            protein: portion100.protein * factor,
                            carbs: portion100.carbs * factor,
                            fat: portion100.fat * factor,
                            effectiveBaseQty: 1,
                            hint: `Equivalencia aprox: 1 cdita (5 g/ml)`
                        };
                    }
                }

                const fallback = portions[0];
                return {
                    ...fallback,
                    effectiveBaseQty: Number(fallback.base_quantity) || 1,
                    hint: `Base: ${fallback.portion_type} (${fallback.portion_detail || ''})`
                };
            }

            function applyPortionBaseToDataset(portionInfo) {
                if (!portionInfo) return;
                modalFoodQty.dataset.baseQty = portionInfo.effectiveBaseQty || portionInfo.base_quantity || 100;
                modalFoodQty.dataset.baseCals = portionInfo.calories || 0;
                modalFoodQty.dataset.baseProt = portionInfo.protein || 0;
                modalFoodQty.dataset.baseCarbs = portionInfo.carbs || 0;
                modalFoodQty.dataset.baseFat = portionInfo.fat || 0;

                if (unitPortionDetailHint) {
                    unitPortionDetailHint.textContent = portionInfo.hint || (portionInfo.portion_detail ? `Referencia: ${portionInfo.portion_type} (${portionInfo.portion_detail})` : '');
                }
            }

            function recalculateMacros() {
                if (!modalFoodQty.dataset.baseQty) return;
                const baseQty = parseFloat(modalFoodQty.dataset.baseQty);
                if (isNaN(baseQty) || baseQty <= 0) return;

                const currentQty = parseQuantityValue(modalFoodQty.value);

                if (currentQty > 0) {
                    const ratio = currentQty / baseQty;
                    modalFoodCals.value = (parseFloat(modalFoodQty.dataset.baseCals || 0) * ratio).toFixed(1);
                    modalFoodProt.value = (parseFloat(modalFoodQty.dataset.baseProt || 0) * ratio).toFixed(1);
                    modalFoodCarbs.value = (parseFloat(modalFoodQty.dataset.baseCarbs || 0) * ratio).toFixed(1);
                    modalFoodFat.value = (parseFloat(modalFoodQty.dataset.baseFat || 0) * ratio).toFixed(1);

                    if (macroCalcFormulaBadge) {
                        macroCalcFormulaBadge.textContent = `${modalFoodQty.value.trim()} ${modalFoodUnit.value} (${(ratio * 100).toFixed(0)}% de porción base)`;
                    }
                } else {
                    modalFoodCals.value = 0;
                    modalFoodProt.value = 0;
                    modalFoodCarbs.value = 0;
                    modalFoodFat.value = 0;
                }
            }

            function selectDatabaseFood(foodItem, preferredPortionIndex = 0) {
                currentSelectedDbFood = foodItem;
                const chosenPortion = foodItem.portions[preferredPortionIndex] || foodItem.portions[0];
                if (!chosenPortion) return;

                modalFoodName.value = foodItem.display_name || foodItem.name;
                modalFatsecretId.value = 'db_' + chosenPortion.id;

                modalFoodUnit.value = chosenPortion.base_unit || 'g';
                modalFoodQty.value = String(chosenPortion.base_quantity || (chosenPortion.base_unit === 'g' || chosenPortion.base_unit === 'ml' ? 100 : 1));

                const portionInfo = findPortionForUnit(foodItem, modalFoodUnit.value);
                applyPortionBaseToDataset(portionInfo);
                recalculateMacros();

                if (selectedDbFoodBanner) {
                    selectedDbFoodCat.textContent = `${foodItem.category_name}${foodItem.subcategory ? ' · ' + foodItem.subcategory : ''} · ${foodItem.state}`;
                    selectedDbFoodTitle.textContent = foodItem.name;
                    selectedDbFoodPortions.innerHTML = '';

                    foodItem.portions.forEach((p, idx) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        const isSelected = idx === preferredPortionIndex;
                        btn.className = `text-xs px-2.5 py-1 rounded-lg border font-semibold transition-all ${
                            isSelected
                                ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs'
                                : 'bg-white text-slate-700 border-emerald-200 hover:bg-emerald-100'
                        }`;
                        btn.innerHTML = `${p.portion_type} <span class="opacity-80 font-normal">(${p.portion_detail || ''}) · ${p.calories} kcal</span>`;
                        btn.addEventListener('click', function () {
                            selectDatabaseFood(foodItem, idx);
                        });
                        selectedDbFoodPortions.appendChild(btn);
                    });

                    selectedDbFoodBanner.classList.remove('hidden');
                }
            }

            function renderDbFoodCatalog() {
                const catId = dbCategorySelect ? dbCategorySelect.value : '';
                const rawQuery = dbSearchInput ? dbSearchInput.value.trim() : '';
                const normQuery = normalizeText(rawQuery);

                if (btnClearDbSearch) {
                    btnClearDbSearch.classList.toggle('hidden', rawQuery.length === 0);
                }

                const filtered = DB_CATALOG_FOODS.filter(item => {
                    if (catId !== '' && String(item.food_category_id) !== String(catId)) {
                        return false;
                    }
                    if (normQuery !== '') {
                        const haystack = normalizeText(`${item.name} ${item.state} ${item.subcategory} ${item.category_name}`);
                        return haystack.includes(normQuery);
                    }
                    return true;
                });

                if (dbResultsCount) {
                    dbResultsCount.textContent = `${filtered.length} alimento${filtered.length === 1 ? '' : 's'}`;
                }

                if (filtered.length === 0) {
                    dbFoodResults.innerHTML = `
                        <div class="p-4 text-center text-xs text-slate-500">
                            No se encontraron alimentos en esta categoría con "<strong>${rawQuery}</strong>".
                        </div>`;
                    return;
                }

                const maxRender = 80;
                let html = '';
                filtered.slice(0, maxRender).forEach((item) => {
                    const baseP = item.portions[0] || {};
                    const stateBadgeColor = normalizeText(item.state).includes('cocido')
                        ? 'bg-amber-100 text-amber-800'
                        : normalizeText(item.state).includes('crudo')
                            ? 'bg-rose-100 text-rose-700'
                            : 'bg-slate-100 text-slate-600';

                    let portionsBadges = '';
                    item.portions.forEach((p, pIdx) => {
                        portionsBadges += `
                            <button type="button" class="db-portion-pill text-[11px] font-semibold px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 transition-colors"
                                data-food-key="${item.key}" data-portion-idx="${pIdx}" title="${p.portion_detail || ''}">
                                ${p.portion_type}${p.portion_detail ? ' (' + p.portion_detail + ')' : ''}
                            </button>`;
                    });

                    html += `
                        <div class="p-3 hover:bg-emerald-50/50 transition cursor-pointer db-food-item" data-food-key="${item.key}">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center flex-wrap gap-1.5">
                                        <span class="font-bold text-sm text-slate-900">${item.name}</span>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${stateBadgeColor}">${item.state}</span>
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700">${item.category_name}${item.subcategory ? ' · ' + item.subcategory : ''}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-600 mt-1 flex flex-wrap items-center gap-2">
                                        <span>Por ${baseP.portion_type}: <strong class="text-slate-800">${baseP.calories} kcal</strong></span>
                                        <span class="text-blue-600 font-semibold">P: ${baseP.protein}g</span>
                                        <span class="text-amber-600 font-semibold">C: ${baseP.carbs}g</span>
                                        <span class="text-emerald-600 font-semibold">G: ${baseP.fat}g</span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-[10px] text-slate-400 font-medium">Elegir medida:</span>
                                ${portionsBadges}
                            </div>
                        </div>`;
                });

                dbFoodResults.innerHTML = html;

                dbFoodResults.querySelectorAll('.db-food-item').forEach(el => {
                    el.addEventListener('click', function (e) {
                        if (e.target.closest('.db-portion-pill')) return;
                        const key = this.getAttribute('data-food-key');
                        const found = DB_CATALOG_FOODS.find(f => f.key === key);
                        if (found) selectDatabaseFood(found, 0);
                    });
                });

                dbFoodResults.querySelectorAll('.db-portion-pill').forEach(btn => {
                    btn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        const key = this.getAttribute('data-food-key');
                        const pIdx = parseInt(this.getAttribute('data-portion-idx')) || 0;
                        const found = DB_CATALOG_FOODS.find(f => f.key === key);
                        if (found) selectDatabaseFood(found, pIdx);
                    });
                });
            }

            if (dbCategorySelect) {
                dbCategorySelect.addEventListener('change', renderDbFoodCatalog);
            }
            if (dbSearchInput) {
                dbSearchInput.addEventListener('input', renderDbFoodCatalog);
            }
            if (btnClearDbSearch) {
                btnClearDbSearch.addEventListener('click', function () {
                    dbSearchInput.value = '';
                    renderDbFoodCatalog();
                    dbSearchInput.focus();
                });
            }

            function attachMealEventListeners() {
                // Alternar entre Opción 1 y Opción 2 dentro de un tiempo de comida
                document.querySelectorAll('.btn-switch-option').forEach(btn => {
                    btn.addEventListener('click', function () {
                        const mIdx = parseInt(this.getAttribute('data-meal-idx'));
                        const opt = parseInt(this.getAttribute('data-opt')) || 1;
                        if (meals[mIdx]) {
                            meals[mIdx].active_option = opt;
                            renderMeals();
                        }
                    });
                });

                // Copiar Opción 1 a Opción 2
                document.querySelectorAll('.btn-copy-option').forEach(btn => {
                    btn.addEventListener('click', function () {
                        const mIdx = parseInt(this.getAttribute('data-meal-idx'));
                        if (meals[mIdx] && meals[mIdx].foods && meals[mIdx].foods.length > 0) {
                            meals[mIdx].foods_option_2 = JSON.parse(JSON.stringify(meals[mIdx].foods));
                            meals[mIdx].active_option = 2;
                            renderMeals();
                        }
                    });
                });

                // Eliminar tiempo de comida completo
                document.querySelectorAll('.btn-remove-meal').forEach(btn => {
                    btn.addEventListener('click', function () {
                        const idx = parseInt(this.getAttribute('data-meal-idx'));
                        meals.splice(idx, 1);
                        syncMealCountControls(meals.length);
                        renderMeals();
                    });
                });

                // Eliminar alimento de la opción activa
                document.querySelectorAll('.btn-remove-food').forEach(btn => {
                    btn.addEventListener('click', function () {
                        const mIdx = parseInt(this.getAttribute('data-meal-idx'));
                        const fIdx = parseInt(this.getAttribute('data-food-idx'));
                        const opt = parseInt(this.getAttribute('data-opt')) || 1;
                        const targetFoods = opt === 2 ? meals[mIdx]?.foods_option_2 : meals[mIdx]?.foods;
                        if (targetFoods && targetFoods[fIdx] !== undefined) {
                            targetFoods.splice(fIdx, 1);
                            renderMeals();
                        }
                    });
                });

                // Modificación directa de cantidad en la fila del alimento
                document.querySelectorAll('.food-qty-input').forEach(input => {
                    input.addEventListener('input', function () {
                        const mIdx = parseInt(this.getAttribute('data-meal-idx'));
                        const fIdx = parseInt(this.getAttribute('data-food-idx'));
                        const opt = parseInt(this.getAttribute('data-opt')) || 1;
                        const targetFoods = opt === 2 ? meals[mIdx]?.foods_option_2 : meals[mIdx]?.foods;
                        const food = targetFoods?.[fIdx];
                        if (!food) return;

                        ensureFoodBase(food);
                        const val = this.value.trim();
                        const newQty = parseQuantityValue(val);
                        food.serving_size = val;

                        if (newQty > 0 && food._baseQty > 0) {
                            const ratio = newQty / food._baseQty;
                            food.calories = Number((food._baseCals * ratio).toFixed(1));
                            food.protein = Number((food._baseProt * ratio).toFixed(1));
                            food.carbs = Number((food._baseCarbs * ratio).toFixed(1));
                            food.fat = Number((food._baseFat * ratio).toFixed(1));
                        } else if (newQty === 0) {
                            food.calories = 0;
                            food.protein = 0;
                            food.carbs = 0;
                            food.fat = 0;
                        }

                        // Actualizar insignias de macros de la fila sin perder foco
                        const row = this.closest('li');
                        if (row) {
                            const calsEl = row.querySelector('.food-cals-val');
                            const protEl = row.querySelector('.food-prot-val');
                            const carbsEl = row.querySelector('.food-carbs-val');
                            const fatEl = row.querySelector('.food-fat-val');
                            if (calsEl) calsEl.textContent = `${food.calories.toFixed(0)}`;
                            if (protEl) protEl.textContent = `P: ${food.protein.toFixed(1)}g`;
                            if (carbsEl) carbsEl.textContent = `C: ${food.carbs.toFixed(1)}g`;
                            if (fatEl) fatEl.textContent = `G: ${food.fat.toFixed(1)}g`;
                        }

                        updateMealsData();
                    });

                    input.addEventListener('change', function () {
                        renderMeals();
                    });

                    input.addEventListener('keydown', function (e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            this.blur();
                        }
                    });
                });

                // Botón para editar alimento en modal
                document.querySelectorAll('.btn-edit-food').forEach(btn => {
                    btn.addEventListener('click', function () {
                        const mIdx = parseInt(this.getAttribute('data-meal-idx'));
                        const fIdx = parseInt(this.getAttribute('data-food-idx'));
                        const opt = parseInt(this.getAttribute('data-opt')) || 1;
                        const targetFoods = opt === 2 ? meals[mIdx]?.foods_option_2 : meals[mIdx]?.foods;
                        const food = targetFoods?.[fIdx];
                        if (!food) return;

                        ensureFoodBase(food);

                        modalMealIndex.value = mIdx;
                        modalFoodIndex.value = fIdx;
                        modalOptionIndex.value = opt;

                        if (modalOptionBadge) {
                            modalOptionBadge.textContent = `Opción ${opt}`;
                            modalOptionBadge.className = opt === 2
                                ? 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-700 border border-purple-200'
                                : 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700 border border-indigo-200';
                        }

                        if (modalFoodTitle) modalFoodTitle.textContent = `Modificar Alimento (Opción ${opt})`;
                        if (btnSaveFoodText) btnSaveFoodText.textContent = 'Guardar Cambios';

                        modalFoodName.value = food.name;
                        modalFatsecretId.value = food.fatsecret_food_id || '';
                        modalFoodQty.value = food.serving_size || '1';
                        modalFoodUnit.value = food.serving_unit || 'g';
                        modalFoodCals.value = food.calories || '0';
                        modalFoodProt.value = food.protein || '0';
                        modalFoodCarbs.value = food.carbs || '0';
                        modalFoodFat.value = food.fat || '0';

                        modalFoodQty.dataset.baseQty = food._baseQty || parseQuantityValue(food.serving_size) || 100;
                        modalFoodQty.dataset.baseCals = food._baseCals !== undefined ? food._baseCals : food.calories;
                        modalFoodQty.dataset.baseProt = food._baseProt !== undefined ? food._baseProt : food.protein;
                        modalFoodQty.dataset.baseCarbs = food._baseCarbs !== undefined ? food._baseCarbs : food.carbs;
                        modalFoodQty.dataset.baseFat = food._baseFat !== undefined ? food._baseFat : food.fat;

                        if (selectedDbFoodBanner) selectedDbFoodBanner.classList.add('hidden');
                        if (unitPortionDetailHint) unitPortionDetailHint.textContent = `Porción base: ${modalFoodQty.dataset.baseQty} ${food.serving_unit}`;
                        if (macroCalcFormulaBadge) macroCalcFormulaBadge.textContent = 'Edición activa';

                        modalAddFood.classList.remove('hidden');
                        modalAddFood.classList.add('flex');
                        document.body.style.overflow = 'hidden';
                    });
                });

                document.querySelectorAll('.meal-name-input').forEach(input => {
                    input.addEventListener('input', function () {
                        const mIdx = parseInt(this.getAttribute('data-meal-idx'));
                        if (meals[mIdx]) {
                            meals[mIdx].name = this.value;
                            updateMealsData();
                        }
                    });
                    input.addEventListener('change', function () {
                        const mIdx = parseInt(this.getAttribute('data-meal-idx'));
                        if (meals[mIdx]) {
                            meals[mIdx].name = this.value;
                            updateMealsData();
                        }
                    });
                });

                document.querySelectorAll('.meal-time-input').forEach(input => {
                    input.addEventListener('change', function () {
                        const mIdx = parseInt(this.getAttribute('data-meal-idx'));
                        if (meals[mIdx]) {
                            meals[mIdx].time = this.value;
                            updateMealsData();
                        }
                    });
                });

                document.querySelectorAll('.btn-open-modal').forEach(btn => {
                    btn.addEventListener('click', function () {
                        const idx = parseInt(this.getAttribute('data-meal-idx'));
                        const opt = parseInt(this.getAttribute('data-opt')) || 1;
                        modalMealIndex.value = idx;
                        modalFoodIndex.value = '';
                        modalOptionIndex.value = opt;

                        if (modalOptionBadge) {
                            modalOptionBadge.textContent = `Opción ${opt}`;
                            modalOptionBadge.className = opt === 2
                                ? 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-700 border border-purple-200'
                                : 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700 border border-indigo-200';
                        }

                        if (modalFoodTitle) modalFoodTitle.textContent = `Añadir Alimento a Opción ${opt}`;
                        if (btnSaveFoodText) btnSaveFoodText.textContent = `Añadir a Opción ${opt}`;

                        currentSelectedDbFood = null;
                        delete modalFoodQty.dataset.baseQty;
                        modalFoodName.value = '';
                        modalFoodUnit.value = 'g';
                        modalFoodQty.value = '100';
                        modalFoodCals.value = '0';
                        modalFoodProt.value = '0';
                        modalFoodCarbs.value = '0';
                        modalFoodFat.value = '0';
                        if (selectedDbFoodBanner) selectedDbFoodBanner.classList.add('hidden');
                        if (unitPortionDetailHint) unitPortionDetailHint.textContent = '';
                        if (macroCalcFormulaBadge) macroCalcFormulaBadge.textContent = 'Tiempo real';
                        if (dbSearchInput) dbSearchInput.value = '';
                        if (dbCategorySelect) dbCategorySelect.value = '';
                        renderDbFoodCatalog();

                        modalAddFood.classList.remove('hidden');
                        modalAddFood.classList.add('flex');
                        document.body.style.overflow = 'hidden';
                    });
                });
            }

            document.querySelectorAll('.btn-fraction').forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    modalFoodQty.value = this.getAttribute('data-val');
                    recalculateMacros();
                    modalFoodQty.focus();
                });
            });

            modalFoodUnit.addEventListener('change', function () {
                const val = this.value;
                if (['g', 'ml'].includes(val)) {
                    if (modalFoodQty.value === '1' || modalFoodQty.value.includes('/')) {
                        modalFoodQty.value = '100';
                    }
                } else {
                    if (modalFoodQty.value === '100') {
                        modalFoodQty.value = '1';
                    }
                }

                if (currentSelectedDbFood) {
                    const portionInfo = findPortionForUnit(currentSelectedDbFood, val);
                    applyPortionBaseToDataset(portionInfo);
                }
                recalculateMacros();
            });

            modalFoodQty.addEventListener('input', recalculateMacros);

            btnAddMeal.addEventListener('click', function () {
                const nextIdx = meals.length + 1;
                meals.push({
                    name: `Comida ${nextIdx}`,
                    time: '',
                    active_option: 1,
                    foods: [],
                    foods_option_2: []
                });
                syncMealCountControls(meals.length);
                renderMeals();
            });

            btnCloseModal.addEventListener('click', function () {
                modalAddFood.classList.add('hidden');
                modalAddFood.classList.remove('flex');
                document.body.style.overflow = '';
            });

            btnSaveFood.addEventListener('click', function () {
                const idx = parseInt(modalMealIndex.value);
                if (isNaN(idx) || !meals[idx]) return;

                const opt = parseInt(modalOptionIndex.value) || 1;
                const name = modalFoodName.value.trim();
                if (!name) { alert('Selecciona o ingresa un nombre para el alimento.'); return; }

                const rawQty = modalFoodQty.value.trim();
                const updatedFood = {
                    fatsecret_food_id: modalFatsecretId.value || null,
                    name: name,
                    serving_size: rawQty || '1',
                    serving_unit: modalFoodUnit.value,
                    calories: parseFloat(modalFoodCals.value) || 0,
                    protein: parseFloat(modalFoodProt.value) || 0,
                    carbs: parseFloat(modalFoodCarbs.value) || 0,
                    fat: parseFloat(modalFoodFat.value) || 0,
                    _baseQty: parseFloat(modalFoodQty.dataset.baseQty) || parseQuantityValue(rawQty) || 100,
                    _baseCals: parseFloat(modalFoodQty.dataset.baseCals) || parseFloat(modalFoodCals.value) || 0,
                    _baseProt: parseFloat(modalFoodQty.dataset.baseProt) || parseFloat(modalFoodProt.value) || 0,
                    _baseCarbs: parseFloat(modalFoodQty.dataset.baseCarbs) || parseFloat(modalFoodCarbs.value) || 0,
                    _baseFat: parseFloat(modalFoodQty.dataset.baseFat) || parseFloat(modalFoodFat.value) || 0
                };

                if (!meals[idx].foods) meals[idx].foods = [];
                if (!meals[idx].foods_option_2) meals[idx].foods_option_2 = [];

                const targetFoods = opt === 2 ? meals[idx].foods_option_2 : meals[idx].foods;
                const foodIdxStr = modalFoodIndex.value;
                if (foodIdxStr !== '' && !isNaN(parseInt(foodIdxStr))) {
                    const fIdx = parseInt(foodIdxStr);
                    targetFoods[fIdx] = updatedFood;
                } else {
                    targetFoods.push(updatedFood);
                }

                meals[idx].active_option = opt;

                modalAddFood.classList.add('hidden');
                modalAddFood.classList.remove('flex');
                document.body.style.overflow = '';

                renderMeals();
            });

            // --- FATSECRET SEARCH LOGIC ---
            const btnFsSearch = document.getElementById('btn_fs_search');
            const fsSearchInput = document.getElementById('fs_search_input');
            const fsLoading = document.getElementById('fs_loading');
            const fsResults = document.getElementById('fs_results');

            if (btnFsSearch) {
                btnFsSearch.addEventListener('click', async function() {
                    const query = fsSearchInput.value.trim();
                    if(!query) return;

                    fsLoading.classList.remove('hidden');
                    fsResults.classList.add('hidden');
                    fsResults.innerHTML = '';

                    try {
                        const response = await fetch(`/admin/fatsecret/search?query=${encodeURIComponent(query)}`);
                        const data = await response.json();

                        fsLoading.classList.add('hidden');
                        
                        if(data.error) {
                            alert("Error: " + data.error);
                            return;
                        }

                        if(data.length === 0) {
                            fsResults.innerHTML = '<div class="p-4 text-sm text-slate-500">No se encontraron resultados.</div>';
                            fsResults.classList.remove('hidden');
                            return;
                        }

                        data.sort((a, b) => {
                            const typeA = a.food_type || '';
                            const typeB = b.food_type || '';
                            if (typeA === 'Generic' && typeB !== 'Generic') return -1;
                            if (typeA !== 'Generic' && typeB === 'Generic') return 1;
                            return 0;
                        });

                        let html = '';
                        data.forEach(item => {
                            const desc = item.food_description || '';
                            
                            let displayDesc = desc
                                .replace(/Calories:/gi, 'Calorías:')
                                .replace(/Fat:/gi, 'Grasa:')
                                .replace(/Carbs:/gi, 'Carbh:')
                                .replace(/Protein:/gi, 'Prot:')
                                .replace(/Per /gi, 'por ');

                            html += `
                                <div class="p-3 hover:bg-indigo-50/70 cursor-pointer transition fs-result-item border-b border-slate-100 last:border-0" 
                                     data-id="${item.food_id}" 
                                     data-name="${item.food_name}" 
                                     data-desc="${desc}">
                                    <div class="font-bold text-sm text-indigo-700 flex items-center justify-between">
                                        <span>${item.food_name}</span>
                                        ${item.brand_name ? `<span class="text-xs font-normal text-slate-400 bg-slate-100 px-2 py-0.5 rounded">${item.brand_name}</span>` : ''}
                                    </div>
                                    <div class="text-xs text-slate-600 mt-1">${displayDesc}</div>
                                </div>
                            `;
                        });

                        fsResults.innerHTML = html;
                        fsResults.classList.remove('hidden');

                        document.querySelectorAll('.fs-result-item').forEach(el => {
                            el.addEventListener('click', function() {
                                currentSelectedDbFood = null;
                                if (selectedDbFoodBanner) selectedDbFoodBanner.classList.add('hidden');

                                const name = this.getAttribute('data-name');
                                const desc = this.getAttribute('data-desc');
                                const fsId = this.getAttribute('data-id');

                                let cals = 0, fat = 0, carbs = 0, prot = 0;
                                let servingQty = "100";
                                let servingUnit = "g";

                                const extractNumber = (str) => parseFloat(str.replace(',', '.'));

                                const calsMatch = desc.match(/(?:Calories|Calorías):\s*([\d,\.]+)kcal/i);
                                const fatMatch = desc.match(/(?:Fat|Grasa):\s*([\d,\.]+)g/i);
                                const carbsMatch = desc.match(/(?:Carbs|Carbh|Carbohidratos):\s*([\d,\.]+)g/i);
                                const protMatch = desc.match(/(?:Protein|Prot|Proteína|Proteínas):\s*([\d,\.]+)g/i);
                                
                                const servingMatch = desc.match(/(?:Per|Por)\s+([\d,\.\/]+)\s*([a-zA-Z]+)/i);
                                if(servingMatch) {
                                    servingQty = servingMatch[1].replace(',', '.');
                                    const rawUnit = servingMatch[2].toLowerCase();
                                    if(rawUnit === 'oz' || rawUnit === 'onza') {
                                        servingUnit = 'g';
                                        try { servingQty = (eval(servingQty) * 28.35).toFixed(0); } catch(e){}
                                    } else if(rawUnit === 'cup' || rawUnit === 'taza') {
                                        servingUnit = 'taza';
                                    } else if(rawUnit === 'tbsp' || rawUnit === 'cda') {
                                        servingUnit = 'cda';
                                    } else if(rawUnit === 'tsp' || rawUnit === 'cdita') {
                                        servingUnit = 'cdita';
                                    } else if(rawUnit === 'slice' || rawUnit === 'rebanada' || rawUnit === 'rebanadas') {
                                        servingUnit = 'rebanada';
                                    } else if(rawUnit === 'serving' || rawUnit === 'porción' || rawUnit === 'porcion') {
                                        servingUnit = 'porcion';
                                    }
                                }

                                if(calsMatch) cals = extractNumber(calsMatch[1]);
                                if(fatMatch) fat = extractNumber(fatMatch[1]);
                                if(carbsMatch) carbs = extractNumber(carbsMatch[1]);
                                if(protMatch) prot = extractNumber(protMatch[1]);

                                modalFoodName.value = name;
                                modalFatsecretId.value = fsId;
                                modalFoodQty.value = servingQty;
                                
                                const unitExists = Array.from(modalFoodUnit.options).some(opt => opt.value === servingUnit);
                                modalFoodUnit.value = unitExists ? servingUnit : 'porcion';

                                const baseQtyParsed = parseQuantityValue(servingQty) || 100;

                                modalFoodQty.dataset.baseQty = baseQtyParsed;
                                modalFoodQty.dataset.baseCals = cals;
                                modalFoodQty.dataset.baseProt = prot;
                                modalFoodQty.dataset.baseCarbs = carbs;
                                modalFoodQty.dataset.baseFat = fat;

                                recalculateMacros();

                                fsResults.classList.add('hidden');
                                fsSearchInput.value = '';
                            });
                        });

                    } catch(e) {
                        fsLoading.classList.add('hidden');
                        alert("Error conectando con la API");
                    }
                });
            }

            if (fsSearchInput) {
                fsSearchInput.addEventListener('keypress', function(e) {
                    if(e.key === 'Enter') {
                        e.preventDefault();
                        btnFsSearch.click();
                    }
                });
            }

            renderDbFoodCatalog();

            clientSelect.addEventListener('change', function () {
                const selected = this.options[this.selectedIndex];
                if (selected.value) {
                    calcWeight.value = selected.getAttribute('data-weight') || '';
                    calcHeight.value = selected.getAttribute('data-height') || '';
                    calcAge.value = selected.getAttribute('data-age') || '';
                    const g = selected.getAttribute('data-gender');
                    calcGender.value = (g === 'male' || g === 'Hombre') ? 'male' : 'female';
                }
            });

            calcObjective.addEventListener('change', function () {
                if (this.value === 'mantenimiento') calcAdjustment.value = 0;
                if (this.value === 'volumen') calcAdjustment.value = 300;
                if (this.value === 'perdida_grasa') calcAdjustment.value = -300;
                if (this.value === 'definicion') calcAdjustment.value = -500;
            });

            function calculateRequirements() {
                w = parseFloat(calcWeight.value);
                const h = parseFloat(calcHeight.value);
                const a = parseInt(calcAge.value);
                const activity = parseFloat(calcActivity.value);
                const adjustment = parseFloat(calcAdjustment.value) || 0;
                const formula = calcFormula.value;
                const gender = calcGender.value;

                if (!w || !h || !a) {
                    alert('Por favor ingresa peso, altura y edad.');
                    return;
                }

                let rmr = 0;

                if (formula === 'mifflin') {
                    if (gender === 'male') {
                        rmr = (10 * w) + (6.25 * h) - (5 * a) + 5;
                    } else {
                        rmr = (10 * w) + (6.25 * h) - (5 * a) - 161;
                    }
                } else if (formula === 'harris') {
                    if (gender === 'male') {
                        rmr = 66.5 + (13.75 * w) + (5.003 * h) - (6.75 * a);
                    } else {
                        rmr = 655.1 + (9.563 * w) + (1.850 * h) - (4.676 * a);
                    }
                } else if (formula === 'tinsley') {
                    rmr = (24.8 * w) + 10;
                }

                const tdee = Math.round(rmr * activity);
                targetCals = tdee + adjustment;

                displayTdee.innerText = tdee;
                displayTarget.innerText = targetCals;
                inputTargetCalories.value = targetCals;

                calculateMacros();
                btnSubmit.disabled = false;
            }

            function calculateMacros() {
                if (targetCals <= 0 || !w) return;

                const pPerKg = parseFloat(calcProteinKg.value) || 0;
                const lPerKg = parseFloat(calcLipidsKg.value) || 0;

                const pGrams = pPerKg * w;
                const pCals = pGrams * 4;

                const lGrams = lPerKg * w;
                const lCals = lGrams * 9;

                const remainingCals = targetCals - pCals - lCals;
                const cCals = Math.max(0, remainingCals);
                const cGrams = cCals / 4;

                displayProteinG.innerText = pGrams.toFixed(1);
                displayProteinKcal.innerText = pCals.toFixed(0);
                inputProtein.value = pGrams.toFixed(1);

                displayLipidsG.innerText = lGrams.toFixed(1);
                displayLipidsKcal.innerText = lCals.toFixed(0);
                inputFat.value = lGrams.toFixed(1);

                displayCarbsG.innerText = cGrams.toFixed(1);
                displayCarbsKcal.innerText = cCals.toFixed(0);
                inputCarbs.value = cGrams.toFixed(1);

                displayCarbsKg.value = (cGrams / w).toFixed(1);
            }

            btnCalculate.addEventListener('click', function () {
                const wVal = parseFloat(calcWeight.value);
                const hVal = parseFloat(calcHeight.value);
                const aVal = parseInt(calcAge.value);

                if (!wVal || !hVal || !aVal) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Datos incompletos', 'Por favor ingresa peso, altura y edad para calcular los requerimientos.', 'warning');
                    } else {
                        alert('Por favor ingresa peso, altura y edad.');
                    }
                    return;
                }

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Calculando requerimientos...',
                        text: 'Estimando gasto energético y distribuyendo macronutrientes',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        timer: 500,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    }).then(() => {
                        calculateRequirements();
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000,
                            timerProgressBar: true
                        });
                        Toast.fire({
                            icon: 'success',
                            title: 'Requerimientos calculados'
                        });
                    });
                } else {
                    calculateRequirements();
                }
            });
            calcProteinKg.addEventListener('input', calculateMacros);
            calcLipidsKg.addEventListener('input', calculateMacros);

            // PREFILL DATA
            calcGender.value = "{{ old('gender', $nutritionPlan->gender ?? 'male') }}";
            calcWeight.value = "{{ old('weight', $nutritionPlan->weight) }}";
            calcHeight.value = "{{ old('height', $nutritionPlan->height) }}";
            calcAge.value = "{{ old('age', $nutritionPlan->age) }}";
            calcActivity.value = "{{ old('activity_level', $nutritionPlan->activity_level ?? '1.2') }}";
            calcFormula.value = "{{ old('formula', $nutritionPlan->formula ?? 'mifflin') }}";
            calcObjective.value = "{{ old('objective', $nutritionPlan->objective ?? 'mantenimiento') }}";
            calcAdjustment.value = "{{ old('caloric_adjustment', $nutritionPlan->caloric_adjustment ?? '0') }}";

            @if($nutritionPlan->weight && ($nutritionPlan->total_protein || $nutritionPlan->total_fat))
                calcProteinKg.value = ({{ (float) ($nutritionPlan->total_protein ?? 0) }} / {{ (float) ($nutritionPlan->weight ?: 1) }}).toFixed(1);
                calcLipidsKg.value = ({{ (float) ($nutritionPlan->total_fat ?? 0) }} / {{ (float) ($nutritionPlan->weight ?: 1) }}).toFixed(1);
            @endif

            @php
                $oldMeals = old('meals_data') ? json_decode(old('meals_data'), true) : null;
                $defaultMeals = $nutritionPlan->meals->map(function($meal) {
                    $foodsOpt1 = $meal->foods->where('option', 1)->values();
                    if ($foodsOpt1->isEmpty() && $meal->foods->where('option', 2)->isEmpty()) {
                        $foodsOpt1 = $meal->foods;
                    }
                    $foodsOpt2 = $meal->foods->where('option', 2)->values();

                    $mapFood = function($food) {
                        return [
                            'fatsecret_food_id' => $food->fatsecret_food_id,
                            'name' => $food->name,
                            'serving_size' => $food->serving_size,
                            'serving_unit' => $food->serving_unit,
                            'calories' => (float)$food->calories,
                            'protein' => (float)$food->protein,
                            'carbs' => (float)$food->carbs,
                            'fat' => (float)$food->fat
                        ];
                    };

                    return [
                        'name' => $meal->name,
                        'time' => $meal->time,
                        'active_option' => 1,
                        'foods' => $foodsOpt1->map($mapFood)->toArray(),
                        'foods_option_2' => $foodsOpt2->map($mapFood)->toArray()
                    ];
                })->toArray();
                $mealsData = $oldMeals ?: $defaultMeals;
            @endphp
            meals = @json($mealsData);

            // --- Listeners para selector de cantidad de tiempos de comida ---
            document.querySelectorAll('.btn-quick-meals').forEach(btn => {
                btn.addEventListener('click', function () {
                    const count = parseInt(this.getAttribute('data-count'));
                    setMealCount(count);
                });
            });

            const selectMealCount = document.getElementById('select_meal_count');
            if (selectMealCount) {
                selectMealCount.addEventListener('change', function () {
                    setMealCount(parseInt(this.value));
                });
            }

            syncMealCountControls(meals.length);
            renderMeals();

            const originalClientId = "{{ $nutritionPlan->client_id }}";

            clientSelect.addEventListener('change', function () {
                const selected = this.options[this.selectedIndex];
                if (!selected.value) return;

                const newWeight = selected.getAttribute('data-weight');
                const newHeight = selected.getAttribute('data-height');
                const newAge = selected.getAttribute('data-age');
                const newGender = selected.getAttribute('data-gender');
                const clientName = selected.getAttribute('data-name');

                if (selected.value !== originalClientId && (newWeight || newHeight || newAge) && typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: '¿Cargar datos del nuevo cliente?',
                        html: `Has cambiado el cliente asignado a <strong>${clientName}</strong>.<br><br>` +
                              `<div class="text-xs text-left bg-slate-50 p-3 rounded-xl border border-slate-200 space-y-1">` +
                              `<div>• Peso: <strong>${newWeight ? newWeight + ' kg' : 'No registrado'}</strong></div>` +
                              `<div>• Altura: <strong>${newHeight ? newHeight + ' cm' : 'No registrado'}</strong></div>` +
                              `<div>• Edad: <strong>${newAge ? newAge + ' años' : 'No registrado'}</strong></div>` +
                              `<div>• Género: <strong>${newGender === 'female' ? 'Mujer' : 'Hombre'}</strong></div>` +
                              `</div><br>` +
                              `<span class="text-xs text-slate-500">¿Deseas actualizar los datos biométricos de la calculadora con los de este cliente?</span>`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, cargar datos',
                        cancelButtonText: 'Conservar actuales',
                        confirmButtonColor: '#4f46e5',
                        cancelButtonColor: '#64748b',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            if (newWeight) calcWeight.value = newWeight;
                            if (newHeight) calcHeight.value = newHeight;
                            if (newAge) calcAge.value = newAge;
                            if (newGender) calcGender.value = (newGender === 'female' || newGender === 'Mujer') ? 'female' : 'male';
                            calculateRequirements();
                        }
                    });
                }
            });

            function syncFormBeforeSubmit() {
                document.querySelectorAll('.meal-name-input').forEach(input => {
                    const mIdx = parseInt(input.getAttribute('data-meal-idx'));
                    if (!isNaN(mIdx) && meals[mIdx]) {
                        meals[mIdx].name = input.value;
                    }
                });
                updateMealsData();

                let sumCals = 0, sumProt = 0, sumCarbs = 0, sumFat = 0;
                meals.forEach(m => {
                    (m.foods || []).forEach(f => {
                        sumCals += parseFloat(f.calories || 0);
                        sumProt += parseFloat(f.protein || 0);
                        sumCarbs += parseFloat(f.carbs || 0);
                        sumFat += parseFloat(f.fat || 0);
                    });
                });

                if (!inputTargetCalories.value || parseFloat(inputTargetCalories.value) <= 0) {
                    inputTargetCalories.value = Math.round(sumCals);
                } else {
                    inputTargetCalories.value = Math.round(parseFloat(inputTargetCalories.value));
                }
                if (!inputProtein.value || parseFloat(inputProtein.value) <= 0) {
                    inputProtein.value = sumProt.toFixed(1);
                }
                if (!inputCarbs.value || parseFloat(inputCarbs.value) <= 0) {
                    inputCarbs.value = sumCarbs.toFixed(1);
                }
                if (!inputFat.value || parseFloat(inputFat.value) <= 0) {
                    inputFat.value = sumFat.toFixed(1);
                }
            }

            function finalizeSubmit(formEl, isSaveAsNew) {
                syncFormBeforeSubmit();
                formEl.dataset.confirmed = 'true';

                const btn = isSaveAsNew ? document.getElementById('btn_save_as_new') : document.getElementById('btn_submit');
                if (btn) {
                    btn.disabled = true;
                    btn.classList.add('opacity-50', 'cursor-not-allowed');
                    btn.innerHTML = '<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-current inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Guardando...';
                }

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: isSaveAsNew ? 'Guardando copia del plan...' : 'Guardando cambios del plan...',
                        text: 'Procesando alimentos, opciones y cálculos nutricionales. Por favor espera un momento.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                }

                HTMLFormElement.prototype.submit.call(formEl);
            }

            const formElement = document.getElementById('nutrition-form');

            if (btnSubmit) {
                btnSubmit.addEventListener('click', function () {
                    document.getElementById('input_save_as_new').value = '0';
                });
            }

            const btnSaveAsNew = document.getElementById('btn_save_as_new');
            if (btnSaveAsNew && formElement) {
                btnSaveAsNew.addEventListener('click', function () {
                    const select = document.getElementById('client_id');
                    if (!select.value) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Atención', 'Por favor selecciona un cliente para el nuevo plan.', 'warning');
                        } else {
                            alert('Por favor selecciona un cliente para el nuevo plan.');
                        }
                        return;
                    }
                    const option = select.options[select.selectedIndex];
                    const clientName = option.getAttribute('data-name') || 'el cliente';

                    if (typeof Swal === 'undefined') {
                        if (confirm(`¿Guardar una nueva copia de este plan asignada a ${clientName}?`)) {
                            document.getElementById('input_save_as_new').value = '1';
                            finalizeSubmit(formElement, true);
                        }
                        return;
                    }

                    Swal.fire({
                        title: '¿Guardar como nuevo plan?',
                        text: `Se creará un nuevo plan de alimentación independiente asignado a ${clientName}. El plan original no será sobreescrito.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, crear nuevo plan',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#10b981',
                    }).then((res) => {
                        if (res.isConfirmed) {
                            document.getElementById('input_save_as_new').value = '1';
                            if (formElement.requestSubmit) {
                                formElement.requestSubmit();
                            } else {
                                formElement.dispatchEvent(new Event('submit', { cancelable: true }));
                            }
                        }
                    });
                });
            }

            function checkMealsOptionWarnings() {
                const warnings = [];
                meals.forEach((meal, idx) => {
                    const opt1 = meal.foods || [];
                    const opt2 = meal.foods_option_2 || [];
                    if (opt1.length > 0 && opt2.length > 0) {
                        let c1 = 0, p1 = 0, cb1 = 0, f1 = 0;
                        let c2 = 0, p2 = 0, cb2 = 0, f2 = 0;
                        opt1.forEach(f => {
                            c1 += parseFloat(f.calories || 0);
                            p1 += parseFloat(f.protein || 0);
                            cb1 += parseFloat(f.carbs || 0);
                            f1 += parseFloat(f.fat || 0);
                        });
                        opt2.forEach(f => {
                            c2 += parseFloat(f.calories || 0);
                            p2 += parseFloat(f.protein || 0);
                            cb2 += parseFloat(f.carbs || 0);
                            f2 += parseFloat(f.fat || 0);
                        });

                        const dc = calcDiffPercent(c1, c2);
                        const dp = calcDiffPercent(p1, p2);
                        const dcb = calcDiffPercent(cb1, cb2);
                        const df = calcDiffPercent(f1, f2);

                        const exceeded = [];
                        if (dc > 10.0) exceeded.push(`Calorías: Δ ${dc}% (${c1.toFixed(0)} vs ${c2.toFixed(0)} kcal)`);
                        if (dp > 10.0) exceeded.push(`Proteínas: Δ ${dp}% (${p1.toFixed(1)}g vs ${p2.toFixed(1)}g)`);
                        if (dcb > 10.0) exceeded.push(`Carbohidratos: Δ ${dcb}% (${cb1.toFixed(1)}g vs ${cb2.toFixed(1)}g)`);
                        if (df > 10.0) exceeded.push(`Grasas: Δ ${df}% (${f1.toFixed(1)}g vs ${f2.toFixed(1)}g)`);

                        if (exceeded.length > 0) {
                            warnings.push({
                                mealName: meal.name || `Comida ${idx + 1}`,
                                items: exceeded
                            });
                        }
                    }
                });
                return warnings;
            }

            function proceedWithEditWhatsAppPrompt(formEl, isSaveAsNew) {
                const select = document.getElementById('client_id');
                const option = select.selectedIndex > 0 ? select.options[select.selectedIndex] : null;
                const clientName = option ? option.getAttribute('data-name') : 'el cliente';

                if (typeof Swal === 'undefined') {
                    finalizeSubmit(formEl, isSaveAsNew);
                    return;
                }

                Swal.fire({
                    title: '¿Avisar por WhatsApp?',
                    text: isSaveAsNew 
                        ? `¿Deseas avisar a ${clientName} por WhatsApp sobre este nuevo plan de alimentación?` 
                        : `¿Deseas avisar a ${clientName} por WhatsApp sobre la actualización de su plan de alimentación?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, avisar y guardar',
                    cancelButtonText: 'No, solo guardar',
                    confirmButtonColor: '#25D366'
                }).then((result) => {
                    if (result.isConfirmed && option) {
                        const phone = option.getAttribute('data-phone');
                        const name = option.getAttribute('data-name');
                        
                        if (phone) {
                            const cleanPhone = phone.replace(/[^0-9]/g, '');
                            const planName = document.getElementById('name').value;
                            const planText = planName ? `: ${planName}` : '';
                            const actionText = isSaveAsNew ? "un nuevo plan de alimentación" : "tu plan de alimentación";
                            const message = encodeURIComponent(`Hola ${name}, he preparado ${actionText}${planText}. Puedes revisarlo en tu app.`);
                            window.open(`https://wa.me/${cleanPhone}?text=${message}`, '_blank');
                        }
                    }

                    finalizeSubmit(formEl, isSaveAsNew);
                });
            }

            if (formElement) {
                formElement.addEventListener('submit', function (e) {
                    if (!this.dataset.confirmed) {
                        e.preventDefault();

                        const isSaveAsNew = document.getElementById('input_save_as_new').value === '1';
                        const select = document.getElementById('client_id');
                        if (!select.value) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire('Atención', 'Por favor selecciona un cliente.', 'warning');
                            } else {
                                alert('Por favor selecciona un cliente.');
                            }
                            return;
                        }

                        // Verificar regla del 10% de equivalencia entre opciones
                        const warnings = checkMealsOptionWarnings();
                        if (warnings.length > 0 && typeof Swal !== 'undefined') {
                            let warningListHtml = '<div style="text-align: left; font-size: 13px; max-height: 220px; overflow-y: auto;" class="mt-2 space-y-2">';
                            warnings.forEach(w => {
                                warningListHtml += `<div><strong>${w.mealName}:</strong><ul style="list-style-type: disc; margin-left: 20px; font-size: 12px; color: #b45309;">${w.items.map(i => `<li>${i}</li>`).join('')}</ul></div>`;
                            });
                            warningListHtml += '</div>';

                            Swal.fire({
                                title: 'Advertencia de Equivalencia (> 10%)',
                                html: `<p class="text-xs text-slate-700">La variación entre la <strong>Opción 1</strong> y la <strong>Opción 2</strong> excede el 10% de tolerancia en:</p>${warningListHtml}<p class="mt-3 text-xs text-slate-500 font-medium">¿Deseas ajustar los alimentos para equilibrar las opciones o guardar el plan de todos modos?</p>`,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Guardar de todos modos',
                                cancelButtonText: 'Ajustar alimentos',
                                confirmButtonColor: '#4f46e5',
                                cancelButtonColor: '#64748b'
                            }).then((res) => {
                                if (res.isConfirmed) {
                                    proceedWithEditWhatsAppPrompt(this, isSaveAsNew);
                                }
                            });
                            return;
                        }

                        proceedWithEditWhatsAppPrompt(this, isSaveAsNew);
                    }
                });
            }
        });
    </script>
@endpush