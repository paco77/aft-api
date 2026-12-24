@extends('layouts.admin')

@section('header', 'Historial de Versiones y Seguimiento Nutricional')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <!-- Top Header + Explicit Publish Action -->
    <div class="bg-white shadow-xs border border-gray-200 rounded-xl p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <h2 class="text-lg font-bold text-gray-900">Versiones de: {{ $nutritionPlan->name ?: 'Plan Nutricional' }}</h2>
                <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-indigo-100 text-indigo-800">
                    Versión actual: v{{ $nutritionPlan->current_version ?? 1 }}
                </span>
                <span class="px-2.5 py-0.5 text-xs font-bold rounded-full {{ $nutritionPlan->status === 'published' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                    {{ $nutritionPlan->status === 'published' ? 'Publicado' : 'Borrador' }}
                </span>
            </div>
            <p class="text-sm text-gray-500 mt-0.5">
                Cada publicación guarda una instantánea inmutable de nutrientes, equivalencias y sustituciones autorizadas.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.nutrition-plans.substitutions', $nutritionPlan) }}"
                class="bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 font-semibold py-2 px-3.5 rounded-lg text-sm transition">
                Sustituciones
            </a>
            <a href="{{ route('admin.nutrition-plans.patient-preview', $nutritionPlan) }}"
                class="bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-semibold py-2 px-3.5 rounded-lg text-sm transition">
                Vista Previa Paciente
            </a>
            <a href="{{ route('admin.nutrition-plans.show', $nutritionPlan) }}"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2 px-3.5 rounded-lg text-sm transition">
                Volver al Plan
            </a>
        </div>
    </div>

    <!-- Publicar Nueva Versión Explícitamente -->
    <div class="bg-white shadow-xs border border-indigo-200 rounded-xl p-5">
        <form action="{{ route('admin.nutrition-plans.publish', $nutritionPlan) }}" method="POST" class="flex flex-col sm:flex-row items-end gap-3">
            @csrf
            <div class="flex-1 w-full">
                <label class="block text-xs font-bold uppercase text-indigo-700 mb-1">Publicar Nueva Versión (Aprobación Explícita del Nutriólogo)</label>
                <input type="text" name="change_notes" placeholder="Notas del cambio (ej. Ajuste de 1 eq de cereal en comida)..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            </div>
            <button type="submit"
                class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-5 rounded-lg text-sm shadow-xs transition shrink-0">
                Publicar Instantánea
            </button>
        </form>
        @error('publish')
            <p class="mt-2 text-xs font-semibold text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <!-- Lista de Versiones Inmutables -->
    <div class="space-y-4">
        @forelse($nutritionPlan->versions as $version)
            @php
                $snap = $version->snapshot ?? [];
                $calcTotals = $snap['calculated']['totals'] ?? [];
                $dailyEx = $snap['daily_exchanges'] ?? [];
                $mealsSnap = $snap['meals'] ?? [];
            @endphp
            <div class="bg-white shadow-xs border border-gray-200 rounded-xl p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100">
                    <div class="flex items-center gap-2.5">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-indigo-600 text-white">v{{ $version->version_number }}</span>
                        <div>
                            <div class="text-sm font-bold text-gray-900">
                                Publicado el {{ $version->published_at?->format('d/m/Y H:i') }}
                                <span class="text-xs font-normal text-gray-500">por {{ $version->publisher?->name ?? 'Sistema' }}</span>
                            </div>
                            @if($version->change_notes)
                                <div class="text-xs text-gray-600 mt-0.5">{{ $version->change_notes }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-700 font-semibold uppercase">{{ $version->modality }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-700 font-bold">{{ $calcTotals['calories'] ?? 0 }} kcal</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold">P: {{ $calcTotals['protein'] ?? 0 }}g</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">C: {{ $calcTotals['carbs'] ?? 0 }}g</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">G: {{ $calcTotals['fat'] ?? 0 }}g</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-lime-50 text-lime-700 font-semibold">Fibra: {{ $calcTotals['fiber'] ?? 0 }}g</span>
                    </div>
                </div>

                @if(!empty($dailyEx))
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($dailyEx as $de)
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">
                                {{ $de['group_name'] ?? 'Grupo' }}: {{ $de['daily_equivalents'] }} eq
                            </span>
                        @endforeach
                    </div>
                @endif

                <div class="text-xs text-gray-500">
                    Comidas en esta instantánea: <strong>{{ count($mealsSnap) }}</strong> ·
                    Sustituciones autorizadas: <strong>{{ count($snap['substitution_groups'] ?? []) }}</strong> ·
                    Definiciones de equivalencia congeladas: <strong>{{ count($snap['exchange_definitions'] ?? []) }}</strong>
                </div>
            </div>
        @empty
            <div class="bg-white border border-gray-200 rounded-xl p-8 text-center text-sm text-gray-500">
                Este plan aún no tiene versiones publicadas en el historial. Haz clic en <strong>Publicar Instantánea</strong> para registrar la versión v1.
            </div>
        @endforelse
    </div>
</div>
@endsection
