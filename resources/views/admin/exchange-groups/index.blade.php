@extends('layouts.admin')

@section('header', 'Grupos y Subgrupos Alimenticios')

@section('content')
<div class="space-y-6">
    <!-- Header Card -->
    <div class="bg-white shadow-xs border border-gray-200 rounded-xl p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-bold text-gray-900">Grupos Alimenticios</h2>
                <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-indigo-100 text-indigo-800">
                    {{ $groups->count() }} grupos
                </span>
            </div>
            <p class="text-sm text-gray-500 mt-0.5">
                Aporte nutricional de referencia por 1 equivalente y subgrupos clasificados en el catálogo.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($canManage)
            <a href="{{ route('admin.foods.index') }}"
                class="inline-flex items-center gap-1.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 font-semibold py-2 px-3.5 rounded-lg text-sm transition">
                <span>Catálogo de Alimentos</span>
            </a>
            @endif
            <a href="{{ route('admin.exchanges.index') }}"
                class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg text-sm shadow-xs transition">
                <span>Administrar Equivalentes</span>
            </a>
        </div>
    </div>

    <!-- Groups Table -->
    <div class="bg-white shadow-xs border border-gray-200 overflow-hidden rounded-xl">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Grupo Alimenticio</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Alimentos</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Kcal / Eq</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Prot (g)</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Carbs (g)</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Grasa (g)</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Fibra (g)</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Subgrupos</th>
                        @if($canManage)
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Editar</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($groups as $group)
                    <tr class="hover:bg-gray-50/70">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $group->color ?: '#4f46e5' }}"></span>
                                <div>
                                    <div class="font-semibold text-gray-900">{{ $group->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $group->short_name }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center">
                            <a href="{{ route('admin.exchanges.index', ['exchange_group_id' => $group->id]) }}"
                                class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-indigo-50 text-indigo-700 hover:bg-indigo-100">
                                {{ $group->foods_count }}
                            </a>
                        </td>
                        <td class="px-3 py-3 text-center font-bold text-orange-600">{{ number_format($group->calories_per_eq, 1) }}</td>
                        <td class="px-3 py-3 text-center font-semibold text-blue-600">{{ number_format($group->protein_per_eq, 1) }}</td>
                        <td class="px-3 py-3 text-center font-semibold text-emerald-600">{{ number_format($group->carbs_per_eq, 1) }}</td>
                        <td class="px-3 py-3 text-center font-semibold text-amber-600">{{ number_format($group->fat_per_eq, 1) }}</td>
                        <td class="px-3 py-3 text-center font-medium text-lime-700">{{ number_format($group->fiber_per_eq, 1) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1.5 items-center">
                                @forelse($group->subgroups as $sub)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs bg-gray-100 text-gray-700 border border-gray-200">
                                        <span>{{ $sub->name }} ({{ $sub->foods_count }})</span>
                                        @if($canManage && $sub->foods_count === 0)
                                        <form action="{{ route('admin.exchange-subgroups.destroy', $sub) }}" method="POST" class="inline"
                                            onsubmit="return confirm('¿Eliminar este subgrupo?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-500 hover:text-red-700 font-bold leading-none">&times;</button>
                                        </form>
                                        @endif
                                    </span>
                                @empty
                                    <span class="text-xs text-gray-400">Sin subgrupos</span>
                                @endforelse
                            </div>
                            @if($canManage)
                            <form action="{{ route('admin.exchange-groups.subgroups.store', $group) }}" method="POST" class="mt-2 flex items-center gap-1.5">
                                @csrf
                                <input type="text" name="name" required placeholder="Nuevo subgrupo..."
                                    class="w-40 rounded-md border border-gray-300 px-2 py-1 text-xs focus:border-indigo-500 focus:outline-none">
                                <button type="submit" class="px-2 py-1 text-xs font-semibold rounded-md bg-gray-100 hover:bg-indigo-50 text-indigo-700 border border-gray-200">
                                    + Agregar
                                </button>
                            </form>
                            @endif
                        </td>
                        @if($canManage)
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <button type="button"
                                onclick='openGroupEditModal(@json($group))'
                                class="text-indigo-600 hover:text-indigo-900 font-semibold text-xs">
                                Configurar
                            </button>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canManage)
<!-- Edit Group Modal -->
<div id="edit-group-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="bg-white rounded-xl shadow-xl border border-gray-200 max-w-lg w-full p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 class="text-base font-bold text-gray-900">Configurar Aporte por Equivalente</h3>
            <button type="button" onclick="closeGroupEditModal()" class="text-gray-400 hover:text-gray-700 text-xl leading-none">&times;</button>
        </div>

        <form id="edit-group-form" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nombre del Grupo</label>
                    <input type="text" name="name" id="modal_name" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Etiqueta Corta</label>
                    <input type="text" name="short_name" id="modal_short_name"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-orange-700 mb-1">Kcal</label>
                    <input type="number" step="0.1" min="0" name="calories_per_eq" id="modal_kcal" required
                        class="w-full rounded-lg border border-orange-300 px-2.5 py-2 text-sm font-bold">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-blue-700 mb-1">Prot (g)</label>
                    <input type="number" step="0.1" min="0" name="protein_per_eq" id="modal_prot" required
                        class="w-full rounded-lg border border-blue-300 px-2.5 py-2 text-sm font-bold">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-emerald-700 mb-1">Carbs (g)</label>
                    <input type="number" step="0.1" min="0" name="carbs_per_eq" id="modal_carbs" required
                        class="w-full rounded-lg border border-emerald-300 px-2.5 py-2 text-sm font-bold">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-amber-700 mb-1">Grasa (g)</label>
                    <input type="number" step="0.1" min="0" name="fat_per_eq" id="modal_fat" required
                        class="w-full rounded-lg border border-amber-300 px-2.5 py-2 text-sm font-bold">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-lime-700 mb-1">Fibra (g)</label>
                    <input type="number" step="0.1" min="0" name="fiber_per_eq" id="modal_fiber"
                        class="w-full rounded-lg border border-lime-300 px-2.5 py-2 text-sm font-bold">
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <div class="flex items-center gap-2">
                    <label class="text-xs font-semibold text-gray-700">Color:</label>
                    <input type="color" name="color" id="modal_color" class="h-8 w-12 rounded border border-gray-300 cursor-pointer">
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeGroupEditModal()"
                        class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2 px-4 rounded-lg text-sm">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg text-sm">
                        Guardar Cambios
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    function openGroupEditModal(group) {
        const modal = document.getElementById('edit-group-modal');
        const form = document.getElementById('edit-group-form');
        form.action = '/admin/exchange-groups/' + group.id;
        document.getElementById('modal_name').value = group.name || '';
        document.getElementById('modal_short_name').value = group.short_name || '';
        document.getElementById('modal_kcal').value = group.calories_per_eq ?? 0;
        document.getElementById('modal_prot').value = group.protein_per_eq ?? 0;
        document.getElementById('modal_carbs').value = group.carbs_per_eq ?? 0;
        document.getElementById('modal_fat').value = group.fat_per_eq ?? 0;
        document.getElementById('modal_fiber').value = group.fiber_per_eq ?? 0;
        document.getElementById('modal_color').value = group.color || '#4f46e5';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeGroupEditModal() {
        const modal = document.getElementById('edit-group-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endpush
