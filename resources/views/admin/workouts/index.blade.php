@extends('layouts.admin')

@section('header', 'Entrenamientos de ' . $user->name)

@section('content')
<div class="space-y-6">
    @if(!$sessions->isEmpty())
    <!-- Matriz de Análisis y Progresión de Ejercicios -->
    <div class="rounded-2xl shadow-xl border border-slate-800 overflow-hidden" style="background-color: #14161a; color: #f1f5f9;">
        <!-- Toolbar superior -->
        <div class="px-5 py-4 border-b border-slate-800/90 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <h3 class="text-base font-bold text-white tracking-tight">Análisis de Progresión por Ejercicio</h3>
                    <p class="text-xs text-slate-400">Compara carga, repeticiones, orden y récords sesión a sesión.</p>
                </div>

                @if(!empty($progression['plans']))
                    <form method="GET" action="{{ route('admin.users.workouts', $user) }}" class="flex flex-wrap items-center gap-2 ml-0 lg:ml-3">
                        <select name="plan_id" onchange="this.form.submit()"
                            class="rounded-lg border border-slate-700 bg-slate-900 text-slate-100 text-xs font-semibold px-3 py-1.5 focus:border-indigo-500 focus:outline-none">
                            @foreach($progression['plans'] as $idx => $p)
                                <option value="{{ $p['id'] }}" {{ !$progression['show_all_plans'] && (int) $progression['selected_plan_id'] === (int) $p['id'] ? 'selected' : '' }}>
                                    {{ $p['name'] }} ({{ $p['sessions_count'] }} ses.){{ $idx === 0 ? ' · Último' : '' }}
                                </option>
                            @endforeach
                            @if(count($progression['plans']) > 1)
                                <option value="all" {{ $progression['show_all_plans'] ? 'selected' : '' }}>
                                    Ver todos los planes ({{ $progression['total_sessions'] }} ses.)
                                </option>
                            @endif
                        </select>

                        @if(!empty($progression['days']))
                            <select name="day_number" onchange="this.form.submit()"
                                class="rounded-lg border border-slate-700 bg-slate-900 text-slate-100 text-xs font-semibold px-3 py-1.5 focus:border-indigo-500 focus:outline-none">
                                <option value="">Todos los días</option>
                                @foreach($progression['days'] as $d)
                                    <option value="{{ $d['day_number'] }}" {{ (string) $progression['selected_day_number'] === (string) $d['day_number'] ? 'selected' : '' }}>
                                        Día {{ $d['day_number'] }} — {{ $d['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        @endif

                        @if($progression['compare_plan_id'] && !$progression['show_all_plans'])
                            <input type="hidden" name="compare_plan_id" value="{{ $progression['compare_plan_id'] }}">
                        @endif
                    </form>
                @endif

                @php
                    $otherPlans = $progression['show_all_plans']
                        ? []
                        : array_values(array_filter(
                            $progression['plans'] ?? [],
                            fn($p) => (int) $p['id'] !== (int) $progression['selected_plan_id']
                        ));
                @endphp
                @if(!empty($otherPlans))
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs text-slate-400 font-medium mr-1">Comparar con</span>
                        @foreach($otherPlans as $op)
                            @php
                                $isComparing = (int) $progression['compare_plan_id'] === (int) $op['id'];
                                $params = array_filter([
                                    'plan_id' => $progression['selected_plan_id'],
                                    'day_number' => $progression['selected_day_number'],
                                    'compare_plan_id' => $isComparing ? null : $op['id'],
                                ], fn($v) => $v !== null);
                            @endphp
                            <a href="{{ route('admin.users.workouts', array_merge(['user' => $user->id], $params)) }}"
                                class="px-3 py-1 rounded-full text-xs font-bold transition {{ $isComparing ? 'bg-white text-slate-950 shadow-sm' : 'bg-slate-800 text-slate-300 hover:bg-slate-700 hover:text-white border border-slate-700' }}">
                                {{ $op['name'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <button type="button" id="btn-toggle-all-series" onclick="toggleAllProgressionSeries()"
                    class="text-xs font-semibold text-slate-300 hover:text-white bg-slate-800/80 hover:bg-slate-700 border border-slate-700 px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                    Abrir todas las series
                </button>
            </div>
        </div>

        <!-- Tabla Matriz -->
        @if(empty($progression['rows']) || empty($progression['columns']))
            <div class="p-8 text-center text-sm text-slate-400">
                No hay series registradas para los filtros seleccionados.
            </div>
        @else
            <div class="overflow-auto max-h-[65vh] relative">
                <table class="w-full border-separate" style="border-spacing: 6px 6px;">
                    <thead>
                        <tr>
                            <th class="text-left text-xs font-semibold text-slate-400 px-3 py-2.5 sticky top-0 left-0 z-30 min-w-[200px] border-b border-slate-800" style="background-color: #14161a;">
                                Ejercicio
                            </th>
                            @foreach($progression['columns'] as $col)
                                <th class="text-center px-2 py-2.5 sticky top-0 z-20 min-w-[104px] border-b border-slate-800" style="background-color: #14161a;">
                                    <a href="{{ route('admin.workouts.show', $col['session_id']) }}"
                                        class="block group" title="Ver sesión completa ({{ $col['date_full'] }})">
                                        <div class="text-xs font-bold {{ $col['is_comparison'] ? 'text-slate-400' : 'text-white group-hover:text-indigo-400' }} transition">
                                            {{ $col['code'] }}
                                        </div>
                                        <div class="text-[11px] font-medium {{ $col['is_comparison'] ? 'text-slate-500' : 'text-slate-400' }} truncate max-w-[104px]">
                                            {{ $col['subtitle'] }}
                                        </div>
                                    </a>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($progression['rows'] as $row)
                            <tr>
                                <td class="px-3 py-2 align-middle sticky left-0 z-10 rounded-lg" style="background-color: #14161a;">
                                    <div class="text-sm font-bold text-slate-100 leading-snug max-w-[210px] truncate" title="{{ $row['name'] }}">
                                        {{ $row['name'] }}
                                    </div>
                                    @if($row['note'])
                                        <div class="text-[11px] font-semibold text-amber-400 truncate max-w-[210px]" title="{{ $row['note'] }}">
                                            {{ $row['note'] }}
                                        </div>
                                    @elseif($row['muscle_group'])
                                        <div class="text-[11px] text-slate-400 truncate max-w-[210px]">
                                            {{ $row['muscle_group'] }}
                                        </div>
                                    @endif
                                </td>

                                @foreach($progression['columns'] as $colIdx => $col)
                                    @php
                                        $cell = $row['cells'][$colIdx] ?? null;
                                        $tileStyle = 'background-color: #1b1d23; border: 1px solid #262933;';
                                        if ($cell) {
                                            $tileStyle = match ($cell['status']) {
                                                'strong_up' => 'background-color: #15803d; border: 1px solid rgba(74, 222, 128, 0.35);',
                                                'up' => 'background-color: #14532d; border: 1px solid rgba(34, 197, 94, 0.3);',
                                                'same' => 'background-color: #5c4d19; border: 1px solid rgba(234, 179, 8, 0.3);',
                                                'down' => 'background-color: #9f1239; border: 1px solid rgba(251, 113, 133, 0.4);',
                                                default => 'background-color: #252830; border: 1px solid #343846;',
                                            };
                                        }
                                    @endphp
                                    <td class="p-0 align-top">
                                        @if($cell)
                                            <div onclick="toggleCellSeries(this)"
                                                class="progression-cell relative rounded-xl px-2.5 py-2.5 text-center cursor-pointer transition hover:brightness-110 select-none min-h-[62px] flex flex-col justify-center"
                                                style="{{ $tileStyle }}"
                                                title="Clic para ver todas las series ({{ $cell['sets_count'] }} series)">

                                                {{-- Badge amarillo de cambio de orden --}}
                                                @if($cell['order_changed'])
                                                    <span class="absolute top-1 left-1 px-1.5 py-0.5 rounded text-[10px] font-extrabold leading-none"
                                                        style="background-color: #facc15; color: #0f172a;"
                                                        title="Cambió de orden en la sesión (posición {{ $cell['position'] }}°)">
                                                        {{ $cell['position'] }}°
                                                    </span>
                                                @endif

                                                {{-- Punto verde de Récord Personal --}}
                                                @if($cell['is_pr'])
                                                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full"
                                                        style="background-color: #4ade80; box-shadow: 0 0 6px #4ade80;"
                                                        title="¡Nuevo Récord Personal!"></span>
                                                @endif

                                                <div class="text-sm font-extrabold text-white tracking-tight leading-tight">
                                                    {{ $cell['top_label'] }}
                                                </div>
                                                <div class="text-[11px] font-semibold mt-0.5 {{ $cell['status'] === 'baseline' ? 'text-slate-300' : 'text-white/80' }}">
                                                    {{ $cell['sub_label'] }}
                                                </div>

                                                {{-- Desglose desplegable de todas las series --}}
                                                <div class="cell-sets-drawer hidden mt-2 pt-2 border-t border-white/15 text-left space-y-1">
                                                    @foreach($cell['sets'] as $st)
                                                        <div class="flex items-center justify-between text-[10px] text-white/90 gap-1">
                                                            <span class="text-white/60 font-semibold">S{{ $st['set_number'] }}</span>
                                                            <span class="font-bold">{{ fmod($st['weight'], 1) == 0 ? (int) $st['weight'] : $st['weight'] }}×{{ $st['reps'] }}</span>
                                                            @if($st['rir'] !== null)
                                                                <span class="text-white/70">RIR {{ fmod($st['rir'], 1) == 0 ? (int) $st['rir'] : $st['rir'] }}</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <div class="rounded-xl min-h-[62px] flex items-center justify-center text-slate-700 text-xs"
                                                style="{{ $tileStyle }}">
                                                —
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Leyenda inferior -->
            <div class="px-5 py-3.5 border-t border-slate-800/90 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-300">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-xs inline-block" style="background-color: #15803d;"></span>
                    <span>Subió claro</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-xs inline-block" style="background-color: #14532d;"></span>
                    <span>Subió</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-xs inline-block" style="background-color: #5c4d19;"></span>
                    <span>Igual</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-xs inline-block" style="background-color: #9f1239;"></span>
                    <span>Bajó</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold leading-none" style="background-color: #facc15; color: #0f172a;">2°</span>
                    <span>Cambió de lugar</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full inline-block" style="background-color: #4ade80; box-shadow: 0 0 6px #4ade80;"></span>
                    <span>Récord</span>
                </span>
            </div>
        @endif
    </div>
    @endif

    <!-- Historial de Sesiones (Tabla existente) -->
    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
        <div class="px-4 py-5 sm:px-6 flex justify-between items-center">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Historial de Entrenamientos</h3>
            <a href="{{ route('admin.users.index') }}" class="text-gray-500 hover:text-gray-800 text-sm font-medium">&larr; Volver a Usuarios</a>
        </div>

        @if($sessions->isEmpty())
            <div class="px-6 py-8 text-center text-gray-500">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="mt-4 text-lg">Este usuario aún no tiene entrenamientos registrados.</p>
            </div>
        @else
            <div class="border-t border-gray-200 overflow-x-auto p-4">
                <table id="workouts-table" class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha / Hora</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plan / Día</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duración</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Comentarios Adicionales</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($sessions as $session)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900 font-medium">{{ \Carbon\Carbon::parse($session->start_time)->format('d/m/Y') }}</div>
                                <div class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($session->start_time)->format('H:i') }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($session->trainingDay)
                                    <div class="text-sm text-gray-900">{{ $session->trainingDay->monthlyPlan->name ?? 'Plan Mensual' }}</div>
                                    <div class="text-xs text-gray-500">{{ $session->trainingDay->label }} (Día {{ $session->trainingDay->day_number }})</div>
                                @else
                                    <div class="text-sm text-gray-500 italic">Día Libre / No Asignado</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                @if($session->duration)
                                    {{ $session->duration }} min
                                @elseif($session->end_time)
                                    {{ \Carbon\Carbon::parse($session->start_time)->diffInMinutes(\Carbon\Carbon::parse($session->end_time)) }} min
                                @else
                                    En progreso
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700 max-w-xs">
                                @if(!empty($session->comments))
                                    <div class="bg-amber-50 border border-amber-200/80 text-amber-950 rounded-lg px-3 py-1.5 text-xs whitespace-pre-line break-words">
                                        {{ $session->comments }}
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400 italic">Sin comentarios</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <a href="{{ route('admin.workouts.show', $session) }}" class="inline-flex items-center text-indigo-600 hover:text-indigo-900 font-bold" title="Ver Detalles">
                                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    Ver
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    let allSeriesExpanded = false;

    function toggleCellSeries(cellEl) {
        const drawer = cellEl.querySelector('.cell-sets-drawer');
        if (drawer) {
            drawer.classList.toggle('hidden');
        }
    }

    function toggleAllProgressionSeries() {
        allSeriesExpanded = !allSeriesExpanded;
        document.querySelectorAll('.cell-sets-drawer').forEach(el => {
            el.classList.toggle('hidden', !allSeriesExpanded);
        });
        const btn = document.getElementById('btn-toggle-all-series');
        if (btn) {
            btn.textContent = allSeriesExpanded ? 'Cerrar todas las series' : 'Abrir todas las series';
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (document.getElementById('workouts-table')) {
            new DataTable('#workouts-table', {
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
                }
            });
        }
    });
</script>
@endpush
