@php
    $isEdit = isset($questionnaire);
    $selectedType = old('type', $isEdit ? $questionnaire->type : ($defaultType ?? 'onboarding'));
    $isActive = old('is_active', $isEdit ? ($questionnaire->is_active ? 1 : 0) : 1);

    $initialQuestions = old('questions');
    if (is_string($initialQuestions)) {
        $initialQuestions = json_decode($initialQuestions, true);
    }
    if (!is_array($initialQuestions)) {
        if ($isEdit && $questionnaire->questions->isNotEmpty()) {
            $initialQuestions = $questionnaire->questions->map(fn ($q) => [
                'id' => $q->id,
                'question_text' => $q->question_text,
                'question_type' => $q->question_type,
                'is_required' => (bool) $q->is_required,
                'options' => is_array($q->options) ? $q->options : [],
            ])->values()->toArray();
        } else {
            $initialQuestions = [
                [
                    'id' => null,
                    'question_text' => '',
                    'question_type' => 'open',
                    'is_required' => false,
                    'options' => [],
                ],
            ];
        }
    }
@endphp

@if($errors->any())
    <div class="mb-5 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 text-sm">
        <p class="font-bold mb-1">Revisa los siguientes campos:</p>
        <ul class="list-disc pl-5 space-y-0.5 text-xs">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-6">
    <!-- Importador Rápido desde PDF -->
    <div class="bg-gradient-to-r from-amber-50 via-white to-indigo-50 rounded-2xl border border-amber-200/90 shadow-xs p-5 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-amber-100 text-amber-700 text-xs font-black">PDF</span>
                    <span>¿Ya tienes tu cuestionario en PDF? Cárgalo aquí</span>
                </h3>
                <p class="text-xs text-slate-600 mt-0.5">
                    Extraemos automáticamente tus preguntas abiertas y opciones con check para cargarlas en el editor. <strong>El archivo PDF se elimina inmediatamente después de leerlo.</strong>
                </p>
            </div>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <input type="file" id="pdf_import_input" accept="application/pdf,.pdf"
                class="flex-1 text-xs text-slate-700 bg-white file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-100 file:text-amber-900 hover:file:bg-amber-200 border border-slate-300 rounded-xl p-1">
            <button type="button" id="btn_import_pdf"
                class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-xs transition cursor-pointer shrink-0">
                Leer PDF y Cargar Preguntas
            </button>
        </div>
        <div id="pdf_import_status" class="hidden text-xs font-semibold rounded-xl px-3.5 py-2"></div>
    </div>

    <!-- Configuración General -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5">
        <h3 class="text-base font-bold text-slate-900">1. Datos y Asignación del Cuestionario</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="cursor-pointer">
                <input type="radio" name="type" value="onboarding" class="peer sr-only" {{ $selectedType === 'onboarding' ? 'checked' : '' }}>
                <div class="p-4 rounded-xl border-2 border-slate-200 peer-checked:border-indigo-600 peer-checked:bg-indigo-50/60 transition">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-sm text-slate-900">Nuevos Clientes (Base Inicial)</span>
                        <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700">Onboarding</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Se asigna a los nuevos clientes para su valoración inicial.</p>
                </div>
            </label>

            <label class="cursor-pointer">
                <input type="radio" name="type" value="review" class="peer sr-only" {{ $selectedType === 'review' ? 'checked' : '' }}>
                <div class="p-4 rounded-xl border-2 border-slate-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/60 transition">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-sm text-slate-900">Cada Revisión (Check-in)</span>
                        <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Revisión</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Preguntas que se realizan en cada revisión periódica de progreso.</p>
                </div>
            </label>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label for="title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                    Título del Cuestionario <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="title" name="title" required
                    value="{{ old('title', $isEdit ? $questionnaire->title : '') }}"
                    placeholder="Ej. Cuestionario de Valoración Inicial / Check-in Quincenal"
                    class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2.5 px-3">
            </div>

            <div class="flex items-end pb-2">
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" {{ $isActive ? 'checked' : '' }}
                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4">
                    <span class="text-sm font-semibold text-slate-700">Cuestionario activo</span>
                </label>
            </div>
        </div>

        <div>
            <label for="description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                Instrucciones / Descripción (Opcional)
            </label>
            <textarea id="description" name="description" rows="2"
                placeholder="Indicaciones breves para tus clientes antes de responder..."
                class="w-full rounded-xl border-slate-300 shadow-xs focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2 px-3">{{ old('description', $isEdit ? $questionnaire->description : '') }}</textarea>
        </div>
    </div>

    <!-- Constructor de Preguntas -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">2. Preguntas del Cuestionario</h3>
                <p class="text-xs text-slate-500">Combina preguntas abiertas y preguntas con opciones seleccionables (check).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btn_add_open_q"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    + Pregunta Abierta
                </button>
                <button type="button" id="btn_add_check_q"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    + Pregunta con Opciones (Check)
                </button>
            </div>
        </div>

        <div id="questions_container" class="grid grid-cols-1 xl:grid-cols-2 gap-4"></div>

        <input type="hidden" name="questions" id="questions_payload">
    </div>

    <!-- Barra de Guardado -->
    <div class="flex items-center justify-between gap-3 pt-2">
        <a href="{{ route('admin.questionnaires.index') }}"
            class="px-5 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-sm font-bold transition">
            Cancelar
        </a>
        <button type="submit" id="btn_submit_questionnaire"
            class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-md transition cursor-pointer inline-flex items-center gap-2">
            <span>{{ $isEdit ? 'Guardar Cambios' : 'Crear Cuestionario' }}</span>
        </button>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    let questions = @json($initialQuestions);
    const container = document.getElementById('questions_container');
    const payloadInput = document.getElementById('questions_payload');
    const form = payloadInput.closest('form');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function syncPayload() {
        payloadInput.value = JSON.stringify(questions);
    }

    function renderQuestions() {
        container.innerHTML = '';

        if (!questions.length) {
            container.innerHTML = `
                <div class="xl:col-span-2 text-center py-8 border-2 border-dashed border-slate-200 rounded-xl text-xs text-slate-500">
                    Agrega al menos una pregunta usando los botones superiores.
                </div>`;
            syncPayload();
            return;
        }

        questions.forEach((q, idx) => {
            if (!Array.isArray(q.options)) q.options = [];
            const isCheck = q.question_type === 'checkbox';

            let optionsHtml = '';
            if (isCheck) {
                const items = q.options.map((opt, oIdx) => `
                    <div class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded border border-purple-400 bg-white inline-block shrink-0"></span>
                        <input type="text" value="${escapeHtml(opt)}"
                            data-q-idx="${idx}" data-o-idx="${oIdx}"
                            placeholder="Texto de la opción ${oIdx + 1}"
                            class="opt-input flex-1 rounded-lg border-slate-300 text-xs py-1.5 px-2.5 focus:border-purple-500 focus:ring-purple-500">
                        <button type="button" data-q-idx="${idx}" data-o-idx="${oIdx}"
                            class="btn-remove-opt text-slate-400 hover:text-rose-600 p-1 rounded cursor-pointer" title="Quitar opción">
                            &times;
                        </button>
                    </div>
                `).join('');

                optionsHtml = `
                    <div class="mt-3 p-3.5 rounded-xl bg-purple-50/70 border border-purple-200/70 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-purple-800">Opciones seleccionables (Check)</span>
                            <button type="button" data-q-idx="${idx}"
                                class="btn-add-opt text-xs font-bold text-purple-700 hover:text-purple-900 bg-white px-2.5 py-1 rounded-lg border border-purple-200 cursor-pointer">
                                + Agregar opción
                            </button>
                        </div>
                        <div class="${q.options.length >= 4 ? 'grid grid-cols-1 sm:grid-cols-2 gap-2' : 'space-y-2'}">${items}</div>
                    </div>`;
            } else {
                optionsHtml = `
                    <div class="mt-3 p-3 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-xs text-slate-400 italic">
                        Respuesta abierta: el cliente escribirá su respuesta libremente.
                    </div>`;
            }

            const card = document.createElement('div');
            card.className = 'rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs space-y-3';
            card.innerHTML = `
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="w-6 h-6 rounded-lg ${isCheck ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'} text-xs font-black flex items-center justify-center">
                            ${idx + 1}
                        </span>
                        <select data-q-idx="${idx}" class="q-type-select rounded-lg border-slate-300 text-xs font-semibold py-1 px-2.5">
                            <option value="open" ${!isCheck ? 'selected' : ''}>Pregunta Abierta</option>
                            <option value="checkbox" ${isCheck ? 'selected' : ''}>Opciones con Check</option>
                        </select>
                        <label class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border ${q.is_required ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-slate-50 border-slate-200 text-slate-600'} text-[11px] font-bold cursor-pointer select-none transition">
                            <input type="checkbox" data-q-idx="${idx}" class="q-required-toggle rounded border-slate-300 text-rose-600 focus:ring-rose-500 w-3.5 h-3.5" ${q.is_required ? 'checked' : ''}>
                            <span>Obligatoria</span>
                        </label>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" data-q-idx="${idx}" class="btn-move-up px-2 py-1 text-xs rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 cursor-pointer" ${idx === 0 ? 'disabled style="opacity:.4"' : ''} title="Subir">&uarr;</button>
                        <button type="button" data-q-idx="${idx}" class="btn-move-down px-2 py-1 text-xs rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 cursor-pointer" ${idx === questions.length - 1 ? 'disabled style="opacity:.4"' : ''} title="Bajar">&darr;</button>
                        <button type="button" data-q-idx="${idx}" class="btn-remove-q px-2 py-1 text-xs rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer" title="Eliminar pregunta">Eliminar</button>
                    </div>
                </div>
                <div>
                    <input type="text" value="${escapeHtml(q.question_text)}" data-q-idx="${idx}"
                        placeholder="Escribe la pregunta..."
                        class="q-text-input w-full rounded-xl border-slate-300 text-sm font-medium py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                ${optionsHtml}
            `;
            container.appendChild(card);
        });

        bindEvents();
        syncPayload();
    }

    function bindEvents() {
        container.querySelectorAll('.q-text-input').forEach(el => {
            el.addEventListener('input', function () {
                questions[parseInt(this.dataset.qIdx)].question_text = this.value;
                syncPayload();
            });
        });

        container.querySelectorAll('.q-type-select').forEach(el => {
            el.addEventListener('change', function () {
                const i = parseInt(this.dataset.qIdx);
                questions[i].question_type = this.value;
                if (this.value === 'checkbox' && (!questions[i].options || questions[i].options.length === 0)) {
                    questions[i].options = ['Opción 1', 'Opción 2'];
                }
                renderQuestions();
            });
        });

        container.querySelectorAll('.q-required-toggle').forEach(el => {
            el.addEventListener('change', function () {
                const i = parseInt(this.dataset.qIdx);
                questions[i].is_required = this.checked;
                renderQuestions();
            });
        });

        container.querySelectorAll('.opt-input').forEach(el => {
            el.addEventListener('input', function () {
                const qIdx = parseInt(this.dataset.qIdx);
                const oIdx = parseInt(this.dataset.oIdx);
                questions[qIdx].options[oIdx] = this.value;
                syncPayload();
            });
        });

        container.querySelectorAll('.btn-add-opt').forEach(btn => {
            btn.addEventListener('click', function () {
                const qIdx = parseInt(this.dataset.qIdx);
                questions[qIdx].options.push('');
                renderQuestions();
            });
        });

        container.querySelectorAll('.btn-remove-opt').forEach(btn => {
            btn.addEventListener('click', function () {
                const qIdx = parseInt(this.dataset.qIdx);
                const oIdx = parseInt(this.dataset.oIdx);
                questions[qIdx].options.splice(oIdx, 1);
                renderQuestions();
            });
        });

        container.querySelectorAll('.btn-remove-q').forEach(btn => {
            btn.addEventListener('click', function () {
                questions.splice(parseInt(this.dataset.qIdx), 1);
                renderQuestions();
            });
        });

        container.querySelectorAll('.btn-move-up').forEach(btn => {
            btn.addEventListener('click', function () {
                const i = parseInt(this.dataset.qIdx);
                if (i > 0) {
                    [questions[i - 1], questions[i]] = [questions[i], questions[i - 1]];
                    renderQuestions();
                }
            });
        });

        container.querySelectorAll('.btn-move-down').forEach(btn => {
            btn.addEventListener('click', function () {
                const i = parseInt(this.dataset.qIdx);
                if (i < questions.length - 1) {
                    [questions[i + 1], questions[i]] = [questions[i], questions[i + 1]];
                    renderQuestions();
                }
            });
        });
    }

    document.getElementById('btn_add_open_q').addEventListener('click', function () {
        questions.push({ id: null, question_text: '', question_type: 'open', is_required: false, options: [] });
        renderQuestions();
    });

    document.getElementById('btn_add_check_q').addEventListener('click', function () {
        questions.push({ id: null, question_text: '', question_type: 'checkbox', is_required: false, options: ['Opción 1', 'Opción 2'] });
        renderQuestions();
    });

    // Importación AJAX desde PDF (el PDF se elimina inmediatamente en el servidor)
    const pdfInput = document.getElementById('pdf_import_input');
    const btnImportPdf = document.getElementById('btn_import_pdf');
    const pdfStatus = document.getElementById('pdf_import_status');
    const titleInput = document.getElementById('title');

    if (btnImportPdf && pdfInput) {
        btnImportPdf.addEventListener('click', async function () {
            if (!pdfInput.files || !pdfInput.files[0]) {
                alert('Selecciona primero un archivo PDF.');
                return;
            }

            const formData = new FormData();
            formData.append('pdf_file', pdfInput.files[0]);
            formData.append('_token', '{{ csrf_token() }}');

            btnImportPdf.disabled = true;
            btnImportPdf.textContent = 'Creando cuestionario...';
            pdfStatus.className = 'text-xs font-semibold rounded-xl px-3.5 py-2 bg-indigo-50 text-indigo-800 border border-indigo-200';
            pdfStatus.textContent = 'Leyendo preguntas del PDF y limpiando archivo temporal...';

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Creando cuestionario...',
                    text: 'Leyendo preguntas del PDF y limpiando el archivo temporal. Por favor espera un momento.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }

            try {
                const res = await fetch('{{ route("admin.questionnaires.import-pdf") }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' },
                    body: formData
                });
                const data = await res.json();

                if (typeof Swal !== 'undefined') {
                    Swal.close();
                }

                if (!res.ok) {
                    throw new Error(data.message || 'No se pudo procesar el PDF.');
                }

                if (titleInput && !titleInput.value.trim() && data.title_suggestion) {
                    titleInput.value = data.title_suggestion;
                }

                // Si solo hay una pregunta vacía inicial, reemplazarla; si ya hay preguntas escritas, preguntar o agregar
                const hasRealQuestions = questions.some(q => q.question_text && q.question_text.trim() !== '');
                if (!hasRealQuestions) {
                    questions = data.questions;
                } else if (confirm(`Se detectaron ${data.total_count} preguntas en el PDF.\n\nAceptar = Reemplazar las preguntas actuales.\nCancelar = Agregarlas al final.`)) {
                    questions = data.questions;
                } else {
                    questions = questions.concat(data.questions);
                }

                renderQuestions();
                pdfInput.value = '';

                pdfStatus.className = 'text-xs font-semibold rounded-xl px-3.5 py-2 bg-emerald-50 text-emerald-800 border border-emerald-200';
                pdfStatus.textContent = `Listo: se cargaron ${data.total_count} preguntas (${data.open_count} abiertas y ${data.checkbox_count} con check). El archivo PDF fue eliminado automáticamente.`;
            } catch (err) {
                if (typeof Swal !== 'undefined') {
                    Swal.close();
                }
                pdfStatus.className = 'text-xs font-semibold rounded-xl px-3.5 py-2 bg-rose-50 text-rose-800 border border-rose-200';
                pdfStatus.textContent = err.message || 'Error al procesar el archivo PDF.';
            } finally {
                btnImportPdf.disabled = false;
                btnImportPdf.textContent = 'Leer PDF y Cargar Preguntas';
            }
        });
    }

    form.addEventListener('submit', function (e) {
        syncPayload();
        if (!questions.length) {
            e.preventDefault();
            alert('Debes agregar al menos una pregunta.');
            return;
        }
        for (let i = 0; i < questions.length; i++) {
            if (!questions[i].question_text || !questions[i].question_text.trim()) {
                e.preventDefault();
                alert(`La pregunta #${i + 1} no puede estar vacía.`);
                return;
            }
            if (questions[i].question_type === 'checkbox') {
                const validOpts = (questions[i].options || []).filter(o => String(o).trim() !== '');
                if (validOpts.length === 0) {
                    e.preventDefault();
                    alert(`La pregunta #${i + 1} (con opciones check) debe tener al menos una opción.`);
                    return;
                }
            }
        }

        const btnSubmitQ = document.getElementById('btn_submit_questionnaire');
        if (btnSubmitQ) {
            btnSubmitQ.disabled = true;
            btnSubmitQ.classList.add('opacity-60', 'cursor-not-allowed');
            btnSubmitQ.innerHTML = '<svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><span>{{ $isEdit ? "Guardando cuestionario..." : "Creando cuestionario..." }}</span>';
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '{{ $isEdit ? "Guardando cuestionario..." : "Creando cuestionario..." }}',
                text: 'Guardando preguntas y configuración. Por favor espera un momento.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }
    });

    renderQuestions();
});
</script>
@endpush
