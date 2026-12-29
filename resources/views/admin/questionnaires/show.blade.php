@extends('layouts.admin')

@section('header', $questionnaire->title)

@section('content')
<div class="w-full max-w-[1500px] mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.questionnaires.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
            &larr; Volver a Cuestionarios
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.questionnaires.edit', $questionnaire) }}"
                class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition">
                Editar Preguntas
            </a>
            <form action="{{ route('admin.questionnaires.toggle-active', $questionnaire) }}" method="POST" class="inline">
                @csrf
                @method('PATCH')
                <button type="submit"
                    class="px-4 py-2 rounded-xl {{ $questionnaire->is_active ? 'bg-amber-100 text-amber-800 hover:bg-amber-200' : 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' }} text-xs font-bold transition cursor-pointer">
                    {{ $questionnaire->is_active ? 'Pausar' : 'Activar' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Cabecera -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-1 rounded-lg text-xs font-bold {{ $questionnaire->type === 'review' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                {{ $questionnaire->type_label }}
            </span>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $questionnaire->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                {{ $questionnaire->is_active ? 'Activo' : 'Pausado' }}
            </span>
            <span class="text-xs text-slate-500 font-semibold">
                &bull; {{ $questionnaire->questions->count() }} preguntas &bull; {{ $questionnaire->responses->count() }} respuestas recibidas
            </span>
        </div>
        <h2 class="text-xl font-bold text-slate-900">{{ $questionnaire->title }}</h2>
        @if($questionnaire->description)
            <p class="text-sm text-slate-600">{{ $questionnaire->description }}</p>
        @endif
    </div>

    <!-- Panel de Tendencias Mensuales (Adherencia, Hambre, Digestión, Hidratación y Energía + Plan Nutricional + Progreso) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Tendencias de Seguimiento por Cliente</h3>
                <p class="text-xs text-slate-500">Evolución mensual de adherencia, hambre, digestión, hidratación y energía junto con el plan nutricional vigente y su progreso físico.</p>
            </div>
            <form method="GET" action="{{ route('admin.questionnaires.show', $questionnaire) }}" class="flex items-center gap-2">
                @if($selectedPeriodFilter)
                    <input type="hidden" name="period_filter" value="{{ $selectedPeriodFilter }}">
                @endif
                <select name="trend_client_id" onchange="this.form.submit()"
                    class="rounded-xl border-slate-300 text-xs font-bold text-slate-700 py-2 px-3 bg-white focus:border-indigo-500">
                    <option value="">Seleccionar cliente para ver tendencias...</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}" {{ ($trendClient?->id === $c->id) ? 'selected' : '' }}>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- Aviso Clínico Obligatorio -->
        <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 flex items-start gap-2.5">
            <span class="text-amber-600 text-base leading-none mt-0.5">&#9888;</span>
            <p>
                <strong>Importante:</strong> las respuestas deben interpretarse en conjunto con los registros de peso, medidas y progreso; por sí solas no determinan si el plan nutricional está funcionando.
            </p>
        </div>

        @if($clientTrends && !empty($clientTrends['periods']))
            <!-- Tarjetas Resumen de las 5 Tendencias -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                @foreach($clientTrends['summary'] as $mKey => $m)
                    @php
                        $arrow = $m['direction'] === 'up' ? '↑' : ($m['direction'] === 'down' ? '↓' : '=');
                        $badgeColor = $m['direction'] === 'up'
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : ($m['direction'] === 'down' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-100 text-slate-600 border-slate-200');
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-1">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $m['label'] }}</span>
                            @if($m['delta'] !== null)
                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold border {{ $badgeColor }}">
                                    {{ $arrow }} {{ $m['delta'] > 0 ? '+' : '' }}{{ $m['delta'] }}
                                </span>
                            @endif
                        </div>
                        <div class="text-xl font-black text-slate-900">
                            {{ $m['latest'] !== null ? number_format($m['latest'], 1) . ' / 10' : '—' }}
                        </div>
                        <div class="text-[11px] text-slate-500">
                            Prom: <strong>{{ $m['average'] !== null ? number_format($m['average'], 1) : '—' }}</strong>
                            ({{ $m['samples'] }} {{ $m['samples'] === 1 ? 'mes' : 'meses' }})
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Tabla Histórica Mensual + Plan Nutricional + Peso/Medidas -->
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-2.5 text-left font-bold text-slate-600 uppercase">Periodo</th>
                            <th class="px-3 py-2.5 text-left font-bold text-slate-600 uppercase">Plan Nutricional Vigente</th>
                            <th class="px-3 py-2.5 text-center font-bold text-slate-600 uppercase">Adherencia</th>
                            <th class="px-3 py-2.5 text-center font-bold text-slate-600 uppercase">Hambre</th>
                            <th class="px-3 py-2.5 text-center font-bold text-slate-600 uppercase">Digestión</th>
                            <th class="px-3 py-2.5 text-center font-bold text-slate-600 uppercase">Hidratación</th>
                            <th class="px-3 py-2.5 text-center font-bold text-slate-600 uppercase">Energía</th>
                            <th class="px-3 py-2.5 text-left font-bold text-slate-600 uppercase">Peso / Medidas del Mes</th>
                            <th class="px-3 py-2.5 text-center font-bold text-slate-600 uppercase">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($clientTrends['periods'] as $p)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-3 py-2.5 font-bold text-slate-900 whitespace-nowrap">{{ $p['period_label'] }}</td>
                                <td class="px-3 py-2.5">
                                    @if($p['nutrition_plan'])
                                        <a href="{{ route('admin.nutrition-plans.show', $p['nutrition_plan']['id']) }}"
                                            class="font-bold text-indigo-600 hover:underline">
                                            {{ $p['nutrition_plan']['name'] }}
                                        </a>
                                        @if($p['nutrition_plan']['calories'])
                                            <span class="text-slate-400 ml-1">({{ round($p['nutrition_plan']['calories']) }} kcal)</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400 italic">Sin plan asignado</span>
                                    @endif
                                </td>
                                @foreach(['adherence', 'hunger', 'digestion', 'hydration', 'energy'] as $mk)
                                    @php $val = $p['metrics'][$mk]; @endphp
                                    <td class="px-3 py-2.5 text-center font-bold">
                                        @if($val !== null)
                                            <span class="px-2 py-0.5 rounded-md {{ $val >= 7.5 ? 'bg-emerald-50 text-emerald-700' : ($val >= 5 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                                                {{ number_format($val, 1) }}
                                            </span>
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    @if($p['progress'])
                                        <span class="font-bold text-slate-800">{{ $p['progress']['weight'] ? $p['progress']['weight'] . ' kg' : '—' }}</span>
                                        @if($p['progress']['body_fat'])
                                            <span class="text-slate-500 ml-1">· {{ $p['progress']['body_fat'] }}% grasa</span>
                                        @endif
                                        @if($p['progress']['waist'])
                                            <span class="text-slate-500 ml-1">· Cintura {{ $p['progress']['waist'] }} cm</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400 italic">Sin registro físico</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $p['is_closed'] ? 'bg-slate-200 text-slate-700' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $p['is_closed'] ? 'Cerrado' : 'Abierto' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-xs text-slate-500 italic text-center py-4">
                Selecciona un cliente con evaluaciones registradas para consultar sus tendencias mensuales y su evolución junto al plan nutricional.
            </p>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Columna Izquierda: Vista Previa / Captura Manual en Consulta -->
        <div class="lg:col-span-5 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Registrar Respuesta para Cliente</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Vista previa interactiva: puedes llenar este cuestionario en consulta o dejar que el cliente lo responda desde la app.</p>
                </div>

                @if($errors->any())
                    <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-3 text-xs">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.questionnaires.responses.store', $questionnaire) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="client_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Cliente <span class="text-rose-500">*</span>
                            </label>
                            <select id="client_id" name="client_id" required
                                class="w-full rounded-xl border-slate-300 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Selecciona un cliente...</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" {{ old('client_id') == $client->id ? 'selected' : '' }}>
                                        {{ $client->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="period_key" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Periodo (Mes / Año) <span class="text-rose-500">*</span>
                            </label>
                            <input type="month" id="period_key" name="period_key" required
                                value="{{ old('period_key', $currentPeriodKey) }}"
                                class="w-full rounded-xl border-slate-300 text-sm py-2 px-3 font-semibold text-slate-800 focus:border-indigo-500 focus:ring-indigo-500">
                            <p class="text-[10px] text-slate-400 mt-0.5">1 evaluación por periodo; meses previos se conservan.</p>
                        </div>
                    </div>

                    <!-- Indicadores opcionales de seguimiento (1 a 10) -->
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Indicadores del Periodo (1–10, opcional)</span>
                            <span class="text-[10px] text-slate-400">Si se dejan vacíos, se detectan de las respuestas</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                            @foreach(['adherence' => 'Adherencia', 'hunger' => 'Hambre', 'digestion' => 'Digestión', 'hydration' => 'Hidratación', 'energy' => 'Energía'] as $mk => $ml)
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 mb-0.5">{{ $ml }}</label>
                                    <input type="number" name="metrics[{{ $mk }}]" min="1" max="10" step="0.5"
                                        value="{{ old("metrics.{$mk}") }}" placeholder="1-10"
                                        class="w-full rounded-lg border-slate-300 text-xs text-center font-bold py-1 px-1.5">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Enviar cuestionario al cliente se gestiona desde la tabla de Usuarios -->

                    <div class="space-y-4 pt-2 border-t border-slate-100">
                        @foreach($questionnaire->questions as $idx => $q)
                            <div class="space-y-2">
                                <label class="block text-sm font-semibold text-slate-800">
                                    {{ $idx + 1 }}. {{ $q->question_text }}
                                    @if($q->is_required)
                                        <span class="text-rose-500">*</span>
                                    @endif
                                </label>

                                @if($q->question_type === 'checkbox')
                                    <div class="space-y-1.5 pl-1">
                                        @foreach(($q->options ?? []) as $opt)
                                            @php
                                                $oldSelected = (array) old("answers.{$q->id}", []);
                                            @endphp
                                            <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer hover:text-indigo-700">
                                                <input type="checkbox"
                                                    name="answers[{{ $q->id }}][]"
                                                    value="{{ $opt }}"
                                                    {{ in_array($opt, $oldSelected) ? 'checked' : '' }}
                                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                <span>{{ $opt }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @else
                                    <textarea name="answers[{{ $q->id }}]" rows="2"
                                        {{ $q->is_required ? 'required' : '' }}
                                        placeholder="Respuesta del cliente..."
                                        class="w-full rounded-xl border-slate-300 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">{{ old("answers.{$q->id}") }}</textarea>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                        Guardar Respuesta del Cliente
                    </button>
                </form>
            </div>
        </div>

        <!-- Columna Derecha: Respuestas Históricas por Periodo -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-base font-bold text-slate-900">Historial de Evaluaciones ({{ $filteredResponses->count() }})</h3>
                    @if($availablePeriods->isNotEmpty())
                        <form method="GET" action="{{ route('admin.questionnaires.show', $questionnaire) }}" class="flex items-center gap-2">
                            @if($trendClient)
                                <input type="hidden" name="trend_client_id" value="{{ $trendClient->id }}">
                            @endif
                            <select name="period_filter" onchange="this.form.submit()"
                                class="rounded-lg border-slate-300 text-xs font-semibold text-slate-700 py-1.5 px-2.5 bg-white">
                                <option value="">Todos los periodos</option>
                                @foreach($availablePeriods as $ap)
                                    <option value="{{ $ap['key'] }}" {{ $selectedPeriodFilter === $ap['key'] ? 'selected' : '' }}>
                                        {{ $ap['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                </div>

                @if($filteredResponses->isEmpty())
                    <div class="py-10 text-center border-2 border-dashed border-slate-200 rounded-xl">
                        <p class="text-sm font-semibold text-slate-600">Aún no hay evaluaciones registradas para este filtro.</p>
                        <p class="text-xs text-slate-400 mt-1">Las respuestas que envíen tus clientes desde la app o la web se conservarán aquí por periodo sin sobrescribir meses anteriores.</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($filteredResponses as $resp)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                                <div class="flex items-start justify-between flex-wrap gap-2 pb-2.5 border-b border-slate-200/80">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-bold text-slate-900">{{ $resp->client->name ?? 'Cliente eliminado' }}</p>
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                                {{ $resp->period_label }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $resp->is_closed ? 'bg-slate-200 text-slate-700' : 'bg-emerald-100 text-emerald-800' }}">
                                                {{ $resp->is_closed ? 'Cerrado (Bloqueado)' : 'Abierto (Editable)' }}
                                            </span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                            <span>{{ ($resp->submitted_at ?? $resp->created_at)->format('d/m/Y h:i A') }}</span>
                                            @if($resp->nutritionPlan)
                                                <span>·</span>
                                                <a href="{{ route('admin.nutrition-plans.show', $resp->nutritionPlan) }}"
                                                    class="font-semibold text-emerald-700 hover:underline">
                                                    Plan: {{ $resp->nutritionPlan->name ?: 'Plan Nutricional' }}
                                                </a>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5">
                                        @if($resp->client)
                                            <a href="{{ route('admin.questionnaires.show', ['questionnaire' => $questionnaire->id, 'trend_client_id' => $resp->client_id]) }}"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 transition">
                                                Ver tendencias
                                            </a>
                                        @endif
                                        <form action="{{ route('admin.questionnaires.responses.toggle-close', ['questionnaire' => $questionnaire->id, 'response' => $resp->id]) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer {{ $resp->is_closed ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200' : 'bg-slate-900 hover:bg-slate-800 text-white border-slate-900' }}">
                                                {{ $resp->is_closed ? 'Reabrir periodo' : 'Cerrar periodo' }}
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                @php
                                    $respMetricChips = array_filter([
                                        'Adherencia' => $resp->metric_adherence,
                                        'Hambre' => $resp->metric_hunger,
                                        'Digestión' => $resp->metric_digestion,
                                        'Hidratación' => $resp->metric_hydration,
                                        'Energía' => $resp->metric_energy,
                                    ], fn ($v) => $v !== null);
                                @endphp
                                @if(!empty($respMetricChips))
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($respMetricChips as $label => $score)
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white border border-slate-200 text-slate-700">
                                                {{ $label }}: <strong class="text-indigo-700">{{ number_format($score, 1) }}/10</strong>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="space-y-2.5">
                                    @foreach(($resp->answers ?? []) as $ans)
                                        <div class="bg-white rounded-lg p-3 border border-slate-200/70">
                                            <p class="text-xs font-bold text-slate-700">{{ $ans['question_text'] ?? 'Pregunta' }}</p>
                                            @if(($ans['question_type'] ?? 'open') === 'checkbox')
                                                <div class="flex flex-wrap gap-1.5 mt-1.5">
                                                    @forelse(($ans['selected_options'] ?? []) as $opt)
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-800 border border-purple-200">
                                                            &#10003; {{ $opt }}
                                                        </span>
                                                    @empty
                                                        <span class="text-xs text-slate-400 italic">Sin opciones seleccionadas</span>
                                                    @endforelse
                                                </div>
                                            @else
                                                <p class="text-sm text-slate-800 mt-1 whitespace-pre-line">
                                                    {{ !empty($ans['answer_text']) ? $ans['answer_text'] : 'Sin respuesta' }}
                                                </p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
