@extends('layouts.admin')

@section('header', 'Administración de Equivalentes')

@section('content')
<div class="space-y-6">
    <!-- Top Summary & Converter -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white shadow-xs border border-gray-200 rounded-xl p-5 flex flex-col justify-between gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-bold text-gray-900">Equivalencias por Alimento</h2>
                        <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">
                            {{ $foods->count() }} alimentos activos
                        </span>
                    </div>
                    <p class="text-sm text-gray-500 mt-0.5">
                        Configura los gramos correspondientes a 1 equivalente. Cada cambio genera una nueva versión sin alterar planes ya publicados.
                    </p>
                </div>

                <a href="{{ route('admin.exchange-groups.index') }}"
                    class="inline-flex items-center gap-1.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 font-semibold py-2 px-3.5 rounded-lg text-sm transition shrink-0">
                    <span>Ver Grupos Alimenticios</span>
                </a>
            </div>

            <form method="GET" action="{{ route('admin.exchanges.index') }}" class="flex flex-wrap items-center gap-3 pt-3 border-t border-gray-100">
                <select name="exchange_group_id" onchange="this.form.submit()"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none">
                    <option value="">Todos los grupos alimenticios</option>
                    @foreach($groups as $grp)
                        <option value="{{ $grp->id }}" {{ (string) request('exchange_group_id') === (string) $grp->id ? 'selected' : '' }}>
                            {{ $grp->name }} ({{ $grp->foods_count }})
                        </option>
                    @endforeach
                </select>
                @if(request()->filled('exchange_group_id'))
                    <a href="{{ route('admin.exchanges.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Limpiar filtro</a>
                @endif
            </form>
        </div>

        <!-- Conversor Rápido Gramos <-> Equivalentes -->
        <div class="bg-white shadow-xs border border-indigo-200 rounded-xl p-5 space-y-3">
            <h3 class="text-sm font-bold text-indigo-700 uppercase tracking-wider">Conversor Rápido (Gramos ↔ Equivalentes)</h3>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">g por 1 eq</label>
                    <input type="number" step="0.5" min="0.5" id="conv_gpe" value="50" oninput="runQuickConverter('eq')"
                        class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm font-bold text-gray-900">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Equivalentes</label>
                    <input type="number" step="0.25" min="0" id="conv_eq" value="1.5" oninput="runQuickConverter('eq')"
                        class="w-full rounded-lg border border-indigo-300 bg-indigo-50/40 px-2.5 py-1.5 text-sm font-bold text-indigo-800">
                </div>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach([0.25, 0.5, 0.75, 1, 1.5, 2] as $frac)
                    <button type="button" onclick="setQuickEq({{ $frac }})"
                        class="px-2 py-0.5 text-xs font-semibold rounded bg-gray-100 hover:bg-indigo-100 text-gray-700 hover:text-indigo-700 transition">
                        {{ $frac }} eq
                    </button>
                @endforeach
            </div>
            <div class="pt-2 border-t border-gray-100 flex items-center justify-between">
                <span class="text-xs text-gray-500">Cantidad en gramos:</span>
                <div class="flex items-center gap-1.5">
                    <input type="number" step="0.5" min="0" id="conv_grams" value="75" oninput="runQuickConverter('grams')"
                        class="w-24 rounded-lg border border-emerald-300 bg-emerald-50/40 px-2 py-1 text-sm font-bold text-emerald-800 text-right">
                    <span class="text-xs font-bold text-emerald-700">g</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Equivalents Table -->
    <div class="bg-white shadow-xs border border-gray-200 overflow-hidden rounded-xl">
        <div class="overflow-x-auto p-4">
            <table id="exchanges-table" class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Alimento</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Grupo Alimenticio</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">0.5 Eq</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">1 Eq (g)</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">1.5 Eq</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">2 Eq</th>
                        <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Versión</th>
                        @if($canManage)
                        <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Actualizar</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($foods as $food)
                    @php
                        $gpe = (float) ($food->currentExchangeDefinition?->grams_per_equivalent ?? $food->grams_per_equivalent ?? 0);
                        $ver = $food->currentExchangeDefinition?->version ?? 1;
                    @endphp
                    <tr class="hover:bg-gray-50/80">
                        <td class="px-3 py-3">
                            <div class="font-semibold text-gray-900">{{ $food->name }}</div>
                            <div class="text-xs text-gray-500">
                                {{ $food->state ?: 'Listo para consumo' }} · {{ $food->portion_type }}
                            </div>
                        </td>
                        <td class="px-3 py-3">
                            @if($food->exchangeGroup)
                                <span class="px-2 py-0.5 text-xs font-semibold rounded-full text-white"
                                    style="background-color: {{ $food->exchangeGroup->color ?: '#4f46e5' }}">
                                    {{ $food->exchangeGroup->short_name ?: $food->exchangeGroup->name }}
                                </span>
                            @else
                                <span class="text-xs text-gray-400">Sin grupo</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-center text-xs text-gray-600">
                            {{ $gpe > 0 ? number_format($gpe * 0.5, 1) . ' g' : '—' }}
                        </td>
                        <td class="px-3 py-3 text-center font-bold text-indigo-700 cursor-pointer"
                            title="Cargar en conversor rápido"
                            onclick="loadIntoConverter({{ $gpe }})">
                            {{ $gpe > 0 ? number_format($gpe, 1) . ' g' : '—' }}
                        </td>
                        <td class="px-3 py-3 text-center text-xs text-gray-600">
                            {{ $gpe > 0 ? number_format($gpe * 1.5, 1) . ' g' : '—' }}
                        </td>
                        <td class="px-3 py-3 text-center text-xs text-gray-600">
                            {{ $gpe > 0 ? number_format($gpe * 2, 1) . ' g' : '—' }}
                        </td>
                        <td class="px-3 py-3 text-center">
                            <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-gray-100 text-gray-700">v{{ $ver }}</span>
                        </td>
                        @if($canManage)
                        <td class="px-3 py-3 text-right whitespace-nowrap">
                            <form action="{{ route('admin.exchanges.update-definition', $food) }}" method="POST" class="inline-flex items-center gap-1.5">
                                @csrf
                                <input type="hidden" name="food_exchange_group_id" value="{{ $food->food_exchange_group_id }}">
                                <input type="number" step="0.5" min="0.5" name="grams_per_equivalent" value="{{ $gpe > 0 ? $gpe : '' }}" required
                                    placeholder="g/eq"
                                    class="w-20 rounded-md border border-gray-300 px-2 py-1 text-xs font-semibold text-right focus:border-indigo-500 focus:outline-none">
                                <button type="submit"
                                    class="px-2.5 py-1 text-xs font-semibold rounded-md bg-indigo-600 hover:bg-indigo-700 text-white transition">
                                    Guardar
                                </button>
                            </form>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function runQuickConverter(source) {
        const gpe = parseFloat(document.getElementById('conv_gpe').value) || 0;
        if (gpe <= 0) return;

        if (source === 'eq') {
            const eq = parseFloat(document.getElementById('conv_eq').value) || 0;
            document.getElementById('conv_grams').value = (eq * gpe).toFixed(1);
        } else {
            const grams = parseFloat(document.getElementById('conv_grams').value) || 0;
            document.getElementById('conv_eq').value = (grams / gpe).toFixed(2);
        }
    }

    function setQuickEq(val) {
        document.getElementById('conv_eq').value = val;
        runQuickConverter('eq');
    }

    function loadIntoConverter(gpe) {
        if (!gpe || gpe <= 0) return;
        document.getElementById('conv_gpe').value = gpe;
        runQuickConverter('eq');
    }

    document.addEventListener('DOMContentLoaded', function() {
        new DataTable('#exchanges-table', {
            pageLength: 25,
            stateSave: true,
            stateDuration: 300,
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
            }
        });
    });
</script>
@endpush
