@extends('layouts.admin')

@section('header', 'Catálogo de Alimentos')

@section('content')
<div class="space-y-6">
    <!-- Top Summary & Filter Card -->
    <div class="bg-white shadow-xs border border-gray-200 rounded-xl p-5 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-lg font-bold text-gray-900">Base Maestra de Alimentos y Equivalentes</h2>
                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-indigo-100 text-indigo-800">
                        {{ $foods->count() }} registros
                    </span>
                </div>
                <p class="text-sm text-gray-500 mt-0.5">
                    Administra presentaciones (crudo, cocido, escurrido), macronutrientes, fibra y equivalencias.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.exchange-groups.index') }}"
                    class="inline-flex items-center gap-1.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 font-semibold py-2 px-3.5 rounded-lg text-sm transition">
                    <span>Grupos Alimenticios</span>
                </a>
                <a href="{{ route('admin.exchanges.index') }}"
                    class="inline-flex items-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-semibold py-2 px-3.5 rounded-lg text-sm transition">
                    <span>Equivalentes</span>
                </a>
                <button type="button" onclick="openImportExcelModal()"
                    class="inline-flex items-center gap-1.5 bg-teal-600 hover:bg-teal-700 text-white font-semibold py-2 px-3.5 rounded-lg text-sm shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Importar Excel</span>
                </button>
                <a href="{{ route('admin.foods.create') }}"
                    class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg text-sm shadow-xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Dar de Alta Alimento</span>
                </a>
            </div>
        </div>

        <!-- Filtros -->
        <form method="GET" action="{{ route('admin.foods.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-gray-100">
            <select name="exchange_group_id" onchange="this.form.submit()"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none">
                <option value="">Todos los grupos alimenticios</option>
                @foreach($exchangeGroups as $grp)
                    <option value="{{ $grp->id }}" {{ (string) request('exchange_group_id') === (string) $grp->id ? 'selected' : '' }}>
                        {{ $grp->name }} ({{ $grp->foods_count }})
                    </option>
                @endforeach
            </select>

            <select name="category_id" onchange="this.form.submit()"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none">
                <option value="">Todas las categorías ({{ $categories->sum('foods_count') }})</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }} ({{ $cat->foods_count }})
                    </option>
                @endforeach
            </select>

            <select name="state" onchange="this.form.submit()"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none">
                <option value="">Todos los estados</option>
                @foreach($states as $st)
                    <option value="{{ $st }}" {{ request('state') === $st ? 'selected' : '' }}>
                        {{ $st }}
                    </option>
                @endforeach
            </select>

            <select name="status" onchange="this.form.submit()"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none">
                <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>Activos e inactivos</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Solo activos</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Solo inactivos</option>
            </select>

            <div class="flex items-center">
                @if(request()->anyFilled(['category_id', 'exchange_group_id', 'state']) || request('status', 'all') !== 'all')
                    <a href="{{ route('admin.foods.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-semibold underline">
                        Limpiar filtros
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="bg-white shadow-xs border border-gray-200 overflow-hidden rounded-xl">
        <div class="overflow-x-auto p-4">
            <table id="foods-table" class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Alimento</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Grupo</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Estado</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Porción</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">1 Eq (g)</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Kcal</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">P / C / G</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Fibra</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Estatus</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($foods as $food)
                    <tr class="hover:bg-gray-50/80 {{ !$food->is_active ? 'opacity-60 bg-gray-50' : '' }}">
                        <td class="px-3 py-3">
                            <div class="font-semibold text-gray-900">{{ $food->name }}</div>
                            <div class="text-xs text-gray-500">
                                {{ $food->category?->name ?? 'Sin categoría' }}
                                @if($food->subcategory)
                                    · {{ $food->subcategory }}
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-3">
                            @if($food->exchangeGroup)
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full text-white"
                                    style="background-color: {{ $food->exchangeGroup->color ?: '#4f46e5' }}">
                                    {{ $food->exchangeGroup->short_name ?: $food->exchangeGroup->name }}
                                </span>
                                @if($food->exchangeSubgroup)
                                    <div class="text-[11px] text-gray-500 mt-0.5">{{ $food->exchangeSubgroup->name }}</div>
                                @endif
                            @else
                                <span class="text-xs text-gray-400">Sin asignar</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap text-gray-600 text-xs">
                            {{ $food->state ?? 'Listo para consumo' }}
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="font-medium text-gray-800">{{ $food->portion_type }}</span>
                            @if($food->edible_weight)
                                <div class="text-[11px] text-gray-500">Comestible: {{ number_format($food->edible_weight, 1) }} g</div>
                            @elseif($food->gram_weight)
                                <div class="text-[11px] text-gray-500">{{ number_format($food->gram_weight, 1) }} g</div>
                            @endif
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap text-center">
                            @if($food->grams_per_equivalent)
                                <span class="font-bold text-indigo-700">{{ number_format($food->grams_per_equivalent, 1) }} g</span>
                                @if($food->equivalents_per_portion)
                                    <div class="text-[11px] text-gray-500">{{ number_format($food->equivalents_per_portion, 2) }} eq</div>
                                @endif
                            @else
                                <span class="text-xs text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap text-center font-bold text-orange-600">
                            {{ number_format($food->calories, 1) }}
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap text-center text-xs">
                            <span class="font-semibold text-blue-600">{{ number_format($food->protein, 1) }}</span> /
                            <span class="font-semibold text-emerald-600">{{ number_format($food->carbs, 1) }}</span> /
                            <span class="font-semibold text-amber-600">{{ number_format($food->fat, 1) }}</span>
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap text-center text-xs font-medium text-gray-700">
                            {{ number_format($food->fiber ?? 0, 1) }} g
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap text-center">
                            <form action="{{ route('admin.foods.toggle-active', $food) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="px-2.5 py-0.5 text-xs font-semibold rounded-full border transition {{ $food->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-gray-100 text-gray-600 border-gray-300 hover:bg-gray-200' }}">
                                    {{ $food->is_active ? 'Activo' : 'Inactivo' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap text-right text-sm font-medium">
                            <a href="{{ route('admin.foods.edit', $food) }}"
                                class="inline-flex items-center text-indigo-600 hover:text-indigo-900 font-semibold mr-3"
                                title="Editar">
                                Editar
                            </a>
                            <form action="{{ route('admin.foods.destroy', $food) }}" method="POST" class="inline"
                                onsubmit="return confirm('¿Seguro que deseas eliminar este alimento del catálogo?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center text-red-600 hover:text-red-900 font-semibold">
                                    Eliminar
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Importar Excel (.xlsx) -->
<div id="importExcelModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 bg-gradient-to-r from-teal-600 to-emerald-600 text-white flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold">Importar Catálogo desde Excel (.xlsx)</h3>
                <p class="text-xs text-teal-100 mt-0.5">Actualiza macronutrientes y equivalentes sin borrar planes existentes.</p>
            </div>
            <button type="button" onclick="closeImportExcelModal()" class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/15 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <form id="importExcelForm" action="{{ route('admin.foods.import-excel') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div class="text-xs text-slate-600 bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-1">
                <p class="font-bold text-slate-800">Formato esperado (hoja principal):</p>
                <p>Columnas A–J: Categoría, Subcategoría, Alimento, Estado, Tipo de Porción, Detalle de Porción, Calorías, Proteína, Carbohidratos, Grasas.</p>
                <p class="text-emerald-700 font-medium">✓ Conserva todos los IDs actuales y recalcula 1 eq (g) automáticamente.</p>
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">Archivo Excel (.xlsx)</label>
                <input type="file" name="excel_file" accept=".xlsx" required
                    class="block w-full text-sm text-slate-700 border border-slate-300 rounded-xl p-2 bg-white file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100">
                @error('excel_file')
                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeImportExcelModal()"
                    class="px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                    Cancelar
                </button>
                <button type="submit"
                    class="px-5 py-2 rounded-xl text-sm font-bold bg-teal-600 hover:bg-teal-700 text-white shadow-xs transition cursor-pointer">
                    Subir e Importar
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openImportExcelModal() {
        const modal = document.getElementById('importExcelModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeImportExcelModal() {
        const modal = document.getElementById('importExcelModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('DOMContentLoaded', function() {
        new DataTable('#foods-table', {
            pageLength: 25,
            stateSave: true,
            stateDuration: 300,
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
            }
        });

        const form = document.getElementById('importExcelForm');
        if (form) {
            form.addEventListener('submit', function() {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Importando Excel...',
                        text: 'Actualizando catálogo de alimentos y equivalencias, por favor espera.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => Swal.showLoading()
                    });
                }
            });
        }
    });
</script>
@endpush
