    <!-- Modal Amplio (2 Columnas) para añadir alimento desde Catálogo / Manual -->
    <div id="modal_add_food"
        class="fixed inset-0 bg-slate-900/65 backdrop-blur-xs hidden z-[60] items-center justify-center p-3 sm:p-6">
        <div
            class="bg-white rounded-3xl shadow-2xl w-full max-w-6xl max-h-[92vh] flex flex-col overflow-hidden border border-slate-200/80 animate-in fade-in zoom-in-95 duration-200">

            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between gap-4 bg-gradient-to-r from-slate-50 via-white to-indigo-50/40 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="p-2.5 rounded-2xl bg-indigo-600 text-white shadow-sm shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="font-extrabold text-slate-900 text-lg leading-tight" id="modal_food_title">Añadir Alimento</h4>
                            <span id="modal_meal_name_badge" class="px-3 py-0.5 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">Tiempo de comida</span>
                            <span id="modal_option_badge" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700 border border-indigo-200">Opción 1</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            <span class="font-semibold text-emerald-700">1.</span> Elige alimentos a la izquierda
                            <span class="mx-1.5 text-slate-300">→</span>
                            <span class="font-semibold text-indigo-700">2.</span> Ajusta porción y añade sin cerrar hasta terminar este tiempo
                        </p>
                    </div>
                </div>
                <button type="button" id="btn_close_modal"
                    class="text-slate-400 hover:text-slate-700 p-2 rounded-xl hover:bg-slate-100 transition-colors shrink-0 cursor-pointer"
                    title="Cerrar">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Hidden Context Inputs -->
            <input type="hidden" id="modal_meal_index">
            <input type="hidden" id="modal_food_index">
            <input type="hidden" id="modal_option_index" value="1">
            <input type="hidden" id="modal_fatsecret_id">

            <!-- Modal 2-Column Body -->
            <div class="flex-1 overflow-y-auto lg:overflow-hidden grid grid-cols-1 lg:grid-cols-12">

                <!-- COLUMNA IZQUIERDA: PASO 1 — CATÁLOGO DE ALIMENTOS -->
                <div class="lg:col-span-7 p-5 sm:p-6 flex flex-col gap-4 lg:border-r border-slate-200 bg-white lg:overflow-hidden">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-extrabold flex items-center justify-center shadow-xs">1</span>
                            <h5 class="text-sm font-extrabold text-slate-900">Catálogo de Alimentos</h5>
                        </div>
                        <div class="flex items-center gap-2">
                            <span id="db_results_count"
                                class="text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                                {{ count($catalogFoods ?? []) }} alimentos disponibles
                            </span>
                            @if(in_array(auth()->user()->role, ['admin', 'super_admin']))
                                <a href="{{ route('admin.foods.create') }}" target="_blank"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 px-3 py-1 rounded-full shadow-2xs transition">
                                    <span>+ Nuevo Alimento</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Buscador + Filtro de Categoría -->
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 bg-slate-50 p-3.5 rounded-2xl border border-slate-200/80">
                        <div class="sm:col-span-7">
                            <label for="db_search_input" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Buscar por nombre
                            </label>
                            <div class="relative">
                                <input type="text" id="db_search_input"
                                    placeholder="Ej. Pechuga de pollo, Arroz, Huevo, Avena, Papa..."
                                    class="w-full rounded-xl border-slate-300 shadow-xs focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 text-sm py-2.5 pl-9 pr-9 bg-white">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                                <button type="button" id="btn_clear_db_search"
                                    class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="sm:col-span-5">
                            <label for="db_category_select" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Categoría
                            </label>
                            <select id="db_category_select"
                                class="w-full rounded-xl border-slate-300 shadow-xs focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 text-sm py-2.5 px-3 bg-white font-semibold text-slate-700">
                                <option value="">Todas las categorías</option>
                                @foreach($foodCategories ?? [] as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Lista Amplia de Resultados de la Base de Datos -->
                    <div id="db_food_results"
                        class="flex-1 min-h-[260px] lg:max-h-[480px] overflow-y-auto bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100 shadow-inner">
                        <!-- Injected dynamically via JS -->
                    </div>

                    <!-- BÚSQUEDA FATSECRET (Secundaria / Colapsable) -->
                    <div id="fatsecret_search_box"
                        class="hidden bg-indigo-50/70 p-3.5 rounded-2xl border border-indigo-200/80">
                        <label class="block text-xs font-bold text-indigo-900 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            Buscador Nutricional Online
                        </label>
                        <div class="flex gap-2">
                            <input type="text" id="fs_search_input" placeholder="Ej. Producto de marca o alimento externo..."
                                class="flex-1 rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 text-sm py-2 px-3 bg-white">
                            <button type="button" id="btn_fs_search"
                                class="bg-indigo-600 text-white px-4 py-2 rounded-xl hover:bg-indigo-700 font-semibold text-sm transition-all">
                                Buscar
                            </button>
                        </div>
                        <div id="fs_loading" class="hidden mt-2 text-xs font-medium text-indigo-600 flex items-center gap-1.5">
                            <svg class="animate-spin h-3.5 w-3.5" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Consultando...
                        </div>
                        <div id="fs_results"
                            class="mt-2.5 max-h-40 overflow-y-auto hidden bg-white rounded-xl shadow-xs border border-indigo-100 divide-y divide-slate-100">
                        </div>
                    </div>
                </div>

                <!-- COLUMNA DERECHA: PASO 2 — PORCIÓN, MACROS Y LISTA EN VIVO (Compacta) -->
                <div class="lg:col-span-5 p-4 bg-slate-50/80 flex flex-col justify-between gap-2.5 lg:overflow-y-auto">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[11px] font-extrabold flex items-center justify-center shadow-xs">2</span>
                                <h5 class="text-xs font-extrabold text-slate-900 uppercase tracking-wide">Porción y Macronutrientes</h5>
                            </div>
                            <span id="macro_calc_formula_badge"
                                class="text-[10px] font-bold text-indigo-700 bg-indigo-100/80 px-2 py-0.5 rounded-full">
                                Tiempo real
                            </span>
                        </div>

                        <!-- Banner del Alimento Seleccionado desde la BD -->
                        <div id="selected_db_food_banner"
                            class="hidden bg-emerald-50 border border-emerald-200 rounded-xl p-2.5 space-y-1.5 shadow-2xs">
                            <div class="flex items-center justify-between gap-2">
                                <h5 id="selected_db_food_title" class="text-xs font-extrabold text-slate-900 truncate"></h5>
                                <span id="selected_db_food_cat"
                                    class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded shrink-0"></span>
                            </div>
                            <div id="selected_db_food_portions" class="flex flex-wrap gap-1">
                                <!-- Quick portion buttons for the selected food -->
                            </div>
                        </div>

                        <!-- Nombre, Cantidad y Unidad -->
                        <div class="bg-white rounded-xl border border-slate-200 p-3 space-y-2 shadow-2xs">
                            <div>
                                <label for="modal_food_name" class="block text-[11px] font-bold text-slate-700 mb-0.5">
                                    Alimento seleccionado <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" id="modal_food_name"
                                    placeholder="Elige uno de la lista o escribe un alimento..."
                                    class="w-full rounded-lg border-slate-300 shadow-2xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 text-xs py-1.5 px-2.5 font-semibold text-slate-900">
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="modal_food_qty" class="block text-[11px] font-bold text-slate-700 mb-0.5">
                                        Cantidad <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" id="modal_food_qty" value="100" placeholder="100"
                                        class="w-full rounded-lg border-slate-300 shadow-2xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 text-sm py-1.5 px-2.5 font-extrabold text-slate-900">
                                </div>

                                <div>
                                    <label for="modal_food_unit" class="block text-[11px] font-bold text-slate-700 mb-0.5">
                                        Unidad de Medida
                                    </label>
                                    <select id="modal_food_unit"
                                        class="w-full rounded-lg border-slate-300 shadow-2xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 text-xs py-1.5 px-2 bg-white font-semibold text-slate-800">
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
                                </div>
                            </div>

                            <!-- Atajos compactos de Cantidad -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Atajos</span>
                                    <span id="unit_portion_detail_hint" class="text-[10px] text-emerald-700 font-semibold truncate max-w-[200px]"></span>
                                </div>
                                <div id="fraction_quick_buttons" class="flex flex-wrap gap-1">
                                    <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-100 hover:text-indigo-700 border border-slate-200 rounded-md px-2 py-0.5 font-bold text-slate-700 transition cursor-pointer" data-val="1/4">1/4</button>
                                    <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-100 hover:text-indigo-700 border border-slate-200 rounded-md px-2 py-0.5 font-bold text-slate-700 transition cursor-pointer" data-val="1/2">1/2</button>
                                    <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-100 hover:text-indigo-700 border border-slate-200 rounded-md px-2 py-0.5 font-bold text-slate-700 transition cursor-pointer" data-val="3/4">3/4</button>
                                    <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-100 hover:text-indigo-700 border border-slate-200 rounded-md px-2 py-0.5 font-bold text-slate-700 transition cursor-pointer" data-val="1">1</button>
                                    <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-100 hover:text-indigo-700 border border-slate-200 rounded-md px-2 py-0.5 font-bold text-slate-700 transition cursor-pointer" data-val="1 1/2">1½</button>
                                    <button type="button" class="btn-fraction text-[11px] bg-slate-100 hover:bg-indigo-100 hover:text-indigo-700 border border-slate-200 rounded-md px-2 py-0.5 font-bold text-slate-700 transition cursor-pointer" data-val="2">2</button>
                                    <button type="button" class="btn-fraction text-[11px] bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-md px-2 py-0.5 font-bold transition cursor-pointer" data-val="50">50</button>
                                    <button type="button" class="btn-fraction text-[11px] bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-md px-2 py-0.5 font-bold transition cursor-pointer" data-val="100">100</button>
                                    <button type="button" class="btn-fraction text-[11px] bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-md px-2 py-0.5 font-bold transition cursor-pointer" data-val="150">150</button>
                                    <button type="button" class="btn-fraction text-[11px] bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-md px-2 py-0.5 font-bold transition cursor-pointer" data-val="200">200</button>
                                </div>
                            </div>
                        </div>

                        <!-- Tarjetas de Macronutrientes (1 fila de 4 compacta) -->
                        <div id="macro_breakdown_container" class="bg-white border border-slate-200 rounded-xl p-2.5 shadow-2xs">
                            <div class="grid grid-cols-4 gap-1.5">
                                <div class="bg-slate-50 p-1.5 rounded-lg border border-slate-200 text-center">
                                    <label for="modal_food_cals" class="block text-[10px] text-slate-600 font-bold mb-0.5">Kcal</label>
                                    <input type="number" id="modal_food_cals" step="0.1" value="0"
                                        class="w-full text-center text-xs font-black text-slate-900 rounded border-slate-200 bg-white focus:border-indigo-500 py-1 px-1">
                                </div>
                                <div class="bg-blue-50/70 p-1.5 rounded-lg border border-blue-200 text-center">
                                    <label for="modal_food_prot" class="block text-[10px] text-blue-700 font-bold mb-0.5">Prot (g)</label>
                                    <input type="number" id="modal_food_prot" step="0.1" value="0"
                                        class="w-full text-center text-xs font-black text-blue-700 rounded border-blue-200 bg-white focus:border-blue-500 py-1 px-1">
                                </div>
                                <div class="bg-amber-50/70 p-1.5 rounded-lg border border-amber-200 text-center">
                                    <label for="modal_food_carbs" class="block text-[10px] text-amber-700 font-bold mb-0.5">Carbs (g)</label>
                                    <input type="number" id="modal_food_carbs" step="0.1" value="0"
                                        class="w-full text-center text-xs font-black text-amber-700 rounded border-amber-200 bg-white focus:border-amber-500 py-1 px-1">
                                </div>
                                <div class="bg-emerald-50/70 p-1.5 rounded-lg border border-emerald-200 text-center">
                                    <label for="modal_food_fat" class="block text-[10px] text-emerald-700 font-bold mb-0.5">Grasa (g)</label>
                                    <input type="number" id="modal_food_fat" step="0.1" value="0"
                                        class="w-full text-center text-xs font-black text-emerald-700 rounded border-emerald-200 bg-white focus:border-emerald-500 py-1 px-1">
                                </div>
                            </div>
                        </div>

                        <!-- Feedback rápido al añadir sin cerrar -->
                        <div id="modal_added_feedback" class="hidden items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold">
                            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                            </svg>
                            <span id="modal_added_feedback_text" class="truncate">Alimento añadido</span>
                        </div>

                        <!-- Alimentos agregados a este tiempo de comida (edición de cantidad en tiempo real) -->
                        <div id="modal_meal_foods_panel" class="bg-white border border-slate-200 rounded-xl p-2.5 shadow-2xs space-y-1.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                                    <p class="text-[11px] font-extrabold text-slate-800 truncate" id="modal_meal_foods_heading">
                                        Alimentos en este tiempo
                                    </p>
                                </div>
                                <span id="modal_meal_foods_totals" class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded">
                                    0 kcal
                                </span>
                            </div>
                            <div id="modal_meal_foods_list" class="max-h-36 overflow-y-auto divide-y divide-slate-100 text-xs">
                                <p class="py-2.5 text-center text-slate-400 italic text-[11px]">Aún no hay alimentos en este tiempo.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de Acción (Fijos abajo a la derecha) -->
                    <div class="pt-2 border-t border-slate-200 flex items-center justify-between gap-2.5 shrink-0">
                        <button type="button" onclick="document.getElementById('btn_close_modal').click()"
                            class="px-3.5 py-2 text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 rounded-xl transition-colors cursor-pointer">
                            Listo / Cerrar
                        </button>
                        <button type="button" id="btn_save_food"
                            class="flex-1 justify-center bg-indigo-600 text-white px-4 py-2 rounded-xl font-bold hover:bg-indigo-700 transition-colors shadow-md shadow-indigo-500/25 active:scale-95 text-xs flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            <span id="btn_save_food_text">Añadir a la Comida</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
