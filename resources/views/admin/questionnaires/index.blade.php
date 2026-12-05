@extends('layouts.admin')

@section('header', 'Cuestionarios de Clientes')

@section('content')
<div class="max-w-7xl mx-auto space-y-8">
    <!-- Encabezado y Acciones -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-2xl p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold tracking-tight">Cuestionarios Base y de Revisión</h2>
            <p class="text-slate-300 text-sm mt-1">
                Diseña preguntas abiertas y de opción múltiple (check) para tus <strong>nuevos clientes</strong> y para <strong>cada revisión</strong> periódica.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="document.getElementById('modal_import_pdf').classList.remove('hidden'); document.getElementById('modal_import_pdf').classList.add('flex');"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-bold shadow transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                <span>Importar desde PDF</span>
            </button>
            <a href="{{ route('admin.questionnaires.create', ['type' => 'onboarding']) }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white text-sm font-bold shadow transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Nuevo para Clientes Nuevos</span>
            </a>
            <a href="{{ route('admin.questionnaires.create', ['type' => 'review']) }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-sm font-bold shadow transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Nuevo para Revisión</span>
            </a>
        </div>
    </div>

    @if($errors->has('pdf_file'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 text-sm font-medium">
            {{ $errors->first('pdf_file') }}
        </div>
    @endif

    <!-- Sección 1: Cuestionarios para Nuevos Clientes -->
    <section class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                </span>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Cuestionario Base — Nuevos Clientes</h3>
                    <p class="text-xs text-slate-500">Preguntas iniciales de valoración al incorporar un nuevo cliente.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                {{ $onboardingQuestionnaires->count() }} {{ $onboardingQuestionnaires->count() === 1 ? 'cuestionario' : 'cuestionarios' }}
            </span>
        </div>

        @if($onboardingQuestionnaires->isEmpty())
            <div class="bg-white border-2 border-dashed border-slate-200 rounded-2xl p-8 text-center">
                <p class="text-sm font-semibold text-slate-700">Aún no tienes un cuestionario base para nuevos clientes.</p>
                <p class="text-xs text-slate-500 mt-1">Crea preguntas abiertas o con opciones de check para conocer objetivos, historial y hábitos.</p>
                <a href="{{ route('admin.questionnaires.create', ['type' => 'onboarding']) }}"
                    class="inline-flex items-center gap-1.5 mt-4 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                    + Crear Cuestionario para Nuevos Clientes
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($onboardingQuestionnaires as $q)
                    @php
                        $openCount = $q->questions->where('question_type', 'open')->count();
                        $checkCount = $q->questions->where('question_type', 'checkbox')->count();
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs hover:shadow-md transition p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                    Nuevos Clientes
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $q->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                                    {{ $q->is_active ? 'Activo' : 'Pausado' }}
                                </span>
                            </div>

                            <div>
                                <h4 class="text-base font-bold text-slate-900">{{ $q->title }}</h4>
                                @if($q->description)
                                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $q->description }}</p>
                                @endif
                                @if(auth()->user()->role !== 'coach' && $q->coach)
                                    <p class="text-[11px] text-indigo-600 font-semibold mt-1">Coach: {{ $q->coach->name }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                                <span class="px-2 py-1 rounded-lg bg-slate-100 text-slate-700">{{ $q->questions_count }} preguntas</span>
                                <span class="px-2 py-1 rounded-lg bg-blue-50 text-blue-700">{{ $openCount }} abiertas</span>
                                <span class="px-2 py-1 rounded-lg bg-purple-50 text-purple-700">{{ $checkCount }} con check</span>
                                <span class="px-2 py-1 rounded-lg bg-amber-50 text-amber-700">{{ $q->responses_count }} resp.</span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap">
                            <a href="{{ route('admin.questionnaires.show', $q) }}"
                                class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                                Ver / Respuestas &rarr;
                            </a>
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('admin.questionnaires.edit', $q) }}"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                                    Editar
                                </a>
                                <form action="{{ route('admin.questionnaires.toggle-active', $q) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="px-2.5 py-1.5 rounded-lg {{ $q->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700' }} text-xs font-semibold transition cursor-pointer">
                                        {{ $q->is_active ? 'Pausar' : 'Activar' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.questionnaires.destroy', $q) }}" method="POST" class="inline"
                                    onsubmit="return confirm('¿Eliminar este cuestionario y sus respuestas asociadas?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition cursor-pointer">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Sección 2: Cuestionarios para Cada Revisión -->
    <section class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                </span>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Cuestionario de Seguimiento — Cada Revisión</h3>
                    <p class="text-xs text-slate-500">Preguntas periódicas que tus clientes responderán en cada revisión o check-in.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                {{ $reviewQuestionnaires->count() }} {{ $reviewQuestionnaires->count() === 1 ? 'cuestionario' : 'cuestionarios' }}
            </span>
        </div>

        @if($reviewQuestionnaires->isEmpty())
            <div class="bg-white border-2 border-dashed border-slate-200 rounded-2xl p-8 text-center">
                <p class="text-sm font-semibold text-slate-700">Aún no tienes un cuestionario para cada revisión.</p>
                <p class="text-xs text-slate-500 mt-1">Configura preguntas de adherencia, energía, sueño, molestias o cumplimiento.</p>
                <a href="{{ route('admin.questionnaires.create', ['type' => 'review']) }}"
                    class="inline-flex items-center gap-1.5 mt-4 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                    + Crear Cuestionario de Revisión
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($reviewQuestionnaires as $q)
                    @php
                        $openCount = $q->questions->where('question_type', 'open')->count();
                        $checkCount = $q->questions->where('question_type', 'checkbox')->count();
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs hover:shadow-md transition p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                    Cada Revisión
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $q->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                                    {{ $q->is_active ? 'Activo' : 'Pausado' }}
                                </span>
                            </div>

                            <div>
                                <h4 class="text-base font-bold text-slate-900">{{ $q->title }}</h4>
                                @if($q->description)
                                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $q->description }}</p>
                                @endif
                                @if(auth()->user()->role !== 'coach' && $q->coach)
                                    <p class="text-[11px] text-emerald-600 font-semibold mt-1">Coach: {{ $q->coach->name }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                                <span class="px-2 py-1 rounded-lg bg-slate-100 text-slate-700">{{ $q->questions_count }} preguntas</span>
                                <span class="px-2 py-1 rounded-lg bg-blue-50 text-blue-700">{{ $openCount }} abiertas</span>
                                <span class="px-2 py-1 rounded-lg bg-purple-50 text-purple-700">{{ $checkCount }} con check</span>
                                <span class="px-2 py-1 rounded-lg bg-amber-50 text-amber-700">{{ $q->responses_count }} resp.</span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap">
                            <a href="{{ route('admin.questionnaires.show', $q) }}"
                                class="text-xs font-bold text-emerald-600 hover:text-emerald-800">
                                Ver / Respuestas &rarr;
                            </a>
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('admin.questionnaires.edit', $q) }}"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                                    Editar
                                </a>
                                <form action="{{ route('admin.questionnaires.toggle-active', $q) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="px-2.5 py-1.5 rounded-lg {{ $q->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700' }} text-xs font-semibold transition cursor-pointer">
                                        {{ $q->is_active ? 'Pausar' : 'Activar' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.questionnaires.destroy', $q) }}" method="POST" class="inline"
                                    onsubmit="return confirm('¿Eliminar este cuestionario y sus respuestas asociadas?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition cursor-pointer">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>

<!-- Modal: Importar Cuestionario desde PDF -->
<div id="modal_import_pdf" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden border border-slate-200">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                <h3 class="text-base font-bold">Importar Cuestionario desde PDF</h3>
            </div>
            <button type="button" onclick="document.getElementById('modal_import_pdf').classList.add('hidden'); document.getElementById('modal_import_pdf').classList.remove('flex');"
                class="text-slate-400 hover:text-white text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <form id="form_import_pdf_modal" action="{{ route('admin.questionnaires.import-pdf') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="create_directly" value="1">

            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs leading-relaxed">
                Sube el archivo PDF con tu cuestionario ya elaborado. El sistema detectará automáticamente las <strong>preguntas abiertas</strong> y las <strong>opciones con check</strong>, creará tu cuestionario y <strong>eliminará el PDF inmediatamente</strong>.
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Asignar a</label>
                <div class="grid grid-cols-2 gap-2.5">
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="onboarding" checked class="peer sr-only">
                        <div class="p-2.5 rounded-xl border-2 border-slate-200 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 text-center text-xs font-bold text-slate-800">
                            Nuevos Clientes
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="review" class="peer sr-only">
                        <div class="p-2.5 rounded-xl border-2 border-slate-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 text-center text-xs font-bold text-slate-800">
                            Cada Revisión
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label for="modal_pdf_title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                    Título (Opcional)
                </label>
                <input type="text" id="modal_pdf_title" name="title"
                    placeholder="Si lo dejas vacío, se usará el nombre del PDF"
                    class="w-full rounded-xl border-slate-300 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label for="modal_pdf_file" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                    Archivo PDF <span class="text-rose-500">*</span>
                </label>
                <input type="file" id="modal_pdf_file" name="pdf_file" accept="application/pdf,.pdf" required
                    class="block w-full text-sm text-slate-700 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-300 rounded-xl p-1.5">
                <p class="text-[11px] text-slate-400 mt-1">Formato PDF con texto seleccionable. Máximo 10 MB.</p>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="document.getElementById('modal_import_pdf').classList.add('hidden'); document.getElementById('modal_import_pdf').classList.remove('flex');"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                    Cancelar
                </button>
                <button type="submit" id="btn_submit_pdf_modal"
                    class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow cursor-pointer inline-flex items-center gap-2">
                    <span>Procesar PDF y Crear Cuestionario</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pdfModalForm = document.getElementById('form_import_pdf_modal');
    const btnSubmitModal = document.getElementById('btn_submit_pdf_modal');

    if (pdfModalForm) {
        pdfModalForm.addEventListener('submit', function () {
            if (btnSubmitModal) {
                btnSubmitModal.disabled = true;
                btnSubmitModal.classList.add('opacity-60', 'cursor-not-allowed');
                btnSubmitModal.innerHTML = '<svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><span>Creando cuestionario...</span>';
            }

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Creando cuestionario...',
                    text: 'Leyendo preguntas del PDF y configurando tu cuestionario. Por favor espera un momento.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }
        });
    }
});
</script>
@endpush
