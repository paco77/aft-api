@extends('layouts.admin')

@section('header', 'Planes de Alimentación')

@section('content')
<style>
    #nutrition-plans-table {
        width: 100% !important;
        font-size: 0.925rem !important;
    }
    #nutrition-plans-table thead th {
        padding: 0.9rem 0.75rem !important;
        font-size: 0.8rem !important;
        font-weight: 700 !important;
        white-space: nowrap;
    }
    #nutrition-plans-table tbody td {
        padding: 0.95rem 0.75rem !important;
        vertical-align: middle !important;
    }
</style>

<div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 min-h-[70vh] flex flex-col">
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6 pb-4 border-b border-gray-100">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Listado de Planes de Alimentación</h2>
            <p class="text-sm text-gray-500 mt-0.5">Consulta, edita, duplica o administra sustituciones y versiones de cada plan.</p>
        </div>
        <a href="{{ route('admin.nutrition-plans.create') }}"
            class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-5 rounded-xl flex items-center justify-center gap-2 transition-colors text-sm shadow-xs shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Nuevo Plan
        </a>
    </div>

    <div class="overflow-x-auto flex-1">
        <table id="nutrition-plans-table" class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                    <th class="text-gray-600 uppercase tracking-wider">ID</th>
                    <th class="text-gray-600 uppercase tracking-wider">Nombre del Plan</th>
                    <th class="text-gray-600 uppercase tracking-wider">Cliente</th>
                    <th class="text-gray-600 uppercase tracking-wider">Coach</th>
                    <th class="text-gray-600 uppercase tracking-wider">Calorías Totales</th>
                    <th class="text-gray-600 uppercase tracking-wider">Objetivo</th>
                    <th class="text-gray-600 uppercase tracking-wider">Fecha</th>
                    <th class="text-gray-600 uppercase tracking-wider text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($plans as $plan)
                    @php
                        $modLabels = ['grams' => 'Por Gramos', 'equivalents' => 'Por Equivalentes', 'combined' => 'Combinado'];
                        $modColors = ['grams' => 'bg-indigo-50 text-indigo-700', 'equivalents' => 'bg-emerald-50 text-emerald-700', 'combined' => 'bg-violet-50 text-violet-700'];
                        $modKey = $plan->modality ?: 'grams';
                    @endphp
                    <tr class="hover:bg-gray-50/90 transition-colors">
                        <td class="text-gray-700 font-semibold">#{{ $plan->id }}</td>
                        <td class="text-gray-900 font-semibold">
                            <div>{{ $plan->name ?: 'Plan de Alimentación' }}</div>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs font-semibold {{ $modColors[$modKey] ?? 'bg-indigo-50 text-indigo-700' }}">
                                {{ $modLabels[$modKey] ?? 'Por Gramos' }}
                            </span>
                        </td>
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold text-sm shrink-0">
                                    {{ substr($plan->client->name ?? 'C', 0, 1) }}
                                </div>
                                <span class="font-medium text-gray-800">{{ $plan->client->name ?? 'N/A' }}</span>
                            </div>
                        </td>
                        <td class="text-gray-600">
                            {{ $plan->coach->name ?? 'N/A' }}
                        </td>
                        <td>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-green-100 text-green-800 whitespace-nowrap">
                                {{ $plan->total_calories ?? $plan->target_calories }} kcal
                            </span>
                        </td>
                        <td class="text-gray-700">
                            {{ ucfirst(str_replace('_', ' ', $plan->objective)) }}
                        </td>
                        <td class="whitespace-nowrap text-gray-600" data-order="{{ $plan->created_at?->timestamp ?? 0 }}">
                            {{ $plan->created_at ? $plan->created_at->format('d/m/Y') : 'N/A' }}
                        </td>
                        <td class="text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                <a href="{{ route('admin.nutrition-plans.show', $plan) }}" class="inline-flex items-center px-2.5 py-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200 hover:text-slate-900 rounded-lg text-xs font-semibold transition-colors" title="Ver Detalles">
                                    <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    Ver
                                </a>
                                <a href="{{ route('admin.nutrition-plans.edit', $plan) }}" class="inline-flex items-center px-2.5 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 hover:text-blue-900 rounded-lg text-xs font-semibold transition-colors" title="Editar Plan">
                                    <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    Editar
                                </a>
                                <button type="button"
                                    onclick="openDuplicateNutritionModal({{ $plan->id }}, '{{ addslashes($plan->name ?: 'Plan de Alimentación') }}', {{ $plan->client_id ?? 'null' }})"
                                    class="inline-flex items-center px-2.5 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 hover:text-emerald-900 rounded-lg text-xs font-semibold transition-colors"
                                    title="Duplicar y Asignar Plan">
                                    <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                    Duplicar
                                </button>
                                <form action="{{ route('admin.nutrition-plans.destroy', $plan) }}" method="POST" class="inline-block" onsubmit="return confirm('¿Estás seguro de eliminar este plan?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-2.5 py-1.5 bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 rounded-lg text-xs font-semibold transition-colors" title="Eliminar Plan">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@include('admin.nutrition-plans._duplicate_modal')
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        new DataTable('#nutrition-plans-table', {
            pageLength: 25,
            stateSave: true,
            stateDuration: 300,
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
            },
            order: [[6, 'desc']]
        });
    });
</script>
@endpush
