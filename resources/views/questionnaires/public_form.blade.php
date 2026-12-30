<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $questionnaire->title }} | AFTraining</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .slide-enter {
            animation: slideFadeIn 0.25s ease-out;
        }
        @keyframes slideFadeIn {
            from { opacity: 0; transform: translateX(18px); }
            to { opacity: 1; transform: translateX(0); }
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-between py-6 px-4">
    @php
        $totalQuestions = $questionnaire->questions->count();
    @endphp

    <div class="max-w-2xl w-full mx-auto space-y-5 flex-1 flex flex-col justify-center">
        <!-- Cabecera compacta + Barra de Progreso -->
        <div class="bg-slate-900/90 border border-white/10 rounded-2xl p-5 shadow-xl space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider {{ $questionnaire->type === 'review' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-indigo-500/20 text-indigo-200 border border-indigo-400/30' }}">
                        {{ $questionnaire->type_label }}
                    </span>
                    @if(isset($period))
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-white/10 text-white border border-white/15">
                            Periodo: {{ $period['label'] }}
                        </span>
                    @endif
                </div>
                @if($questionnaire->coach)
                    <span class="text-xs text-slate-400">Coach: <strong class="text-slate-200">{{ $questionnaire->coach->name }}</strong></span>
                @endif
            </div>

            <div>
                <h1 class="text-lg sm:text-xl font-extrabold text-white tracking-tight">{{ $questionnaire->title }}</h1>
                <p class="text-xs text-slate-400 mt-0.5">
                    Hola <strong class="text-indigo-300">{{ $client->name }}</strong>, responde a tu ritmo. Puedes avanzar o regresar cuando quieras.
                </p>
            </div>

            @if(session('error'))
                <div class="bg-rose-500/15 border border-rose-400/40 text-rose-200 rounded-xl p-3 text-xs font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            @if(!empty($isClosed))
                <div class="bg-amber-500/15 border border-amber-400/40 text-amber-200 rounded-xl p-4 text-xs space-y-1">
                    <p class="font-extrabold text-sm text-amber-100">Evaluación de {{ $period['label'] ?? 'este periodo' }} cerrada</p>
                    <p>Tu coach ya cerró este periodo de evaluación, por lo que tus respuestas quedaron guardadas en tu historial y ya no admiten modificaciones.</p>
                </div>
            @elseif(!empty($existingResponse))
                <div class="bg-emerald-500/15 border border-emerald-400/35 text-emerald-200 rounded-xl p-3 text-xs">
                    <strong>Modo edición ({{ $period['label'] ?? 'periodo actual' }}):</strong> Ya enviaste tus respuestas para este periodo. Puedes actualizarlas mientras tu coach no cierre la evaluación.
                </div>
            @endif

            <!-- Progreso -->
            <div class="space-y-1.5 pt-1">
                <div class="flex items-center justify-between text-xs font-semibold">
                    <span class="text-indigo-300">Pregunta <span id="progress_current">1</span> de {{ $totalQuestions }}</span>
                    <span id="progress_percent" class="text-slate-400">{{ $totalQuestions > 0 ? round(100 / $totalQuestions) : 0 }}%</span>
                </div>
                <div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden">
                    <div id="progress_bar" class="h-full bg-gradient-to-r from-indigo-500 to-emerald-400 rounded-full transition-all duration-300"
                        style="width: {{ $totalQuestions > 0 ? round(100 / $totalQuestions) : 0 }}%"></div>
                </div>
            </div>
        </div>

        <!-- Formulario Slider -->
        @if(empty($isClosed))
        <form id="public_questionnaire_form" action="{{ $submitUrl }}" method="POST" class="space-y-5">
            @csrf
            <input type="hidden" name="period_key" value="{{ $period['period_key'] ?? now()->format('Y-m') }}">

            <div id="slides_wrapper" class="relative">
                @foreach($questionnaire->questions as $idx => $q)
                    @php
                        $rawText = $q->question_text;
                        $sectionLabel = null;
                        $cleanQuestion = $rawText;
                        if (preg_match('/^\[([^\]]+)\]\s*(.+)$/u', $rawText, $m)) {
                            $sectionLabel = trim($m[1]);
                            $cleanQuestion = trim($m[2]);
                        }
                        $prevAns = ($existingAnswersByQuestion ?? [])[$q->id] ?? null;
                        $prevSelected = is_array($prevAns['selected_options'] ?? null) ? $prevAns['selected_options'] : [];
                        $prevText = (string) ($prevAns['answer_text'] ?? '');
                    @endphp
                    <div class="question-slide {{ $idx === 0 ? 'block slide-enter' : 'hidden' }} bg-white text-slate-900 rounded-3xl shadow-2xl border border-slate-200 p-6 sm:p-8 space-y-5 min-h-[280px] flex flex-col justify-between"
                        data-slide-idx="{{ $idx }}">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-xs font-black">
                                    #{{ $idx + 1 }}
                                </span>
                                @if($sectionLabel)
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-xs font-bold">
                                        {{ $sectionLabel }}
                                    </span>
                                @endif
                                @if($q->is_required)
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        * Obligatoria
                                    </span>
                                @endif
                                <span class="ml-auto text-[11px] font-semibold {{ $q->question_type === 'checkbox' ? 'text-purple-600 bg-purple-50 border border-purple-200' : 'text-blue-600 bg-blue-50 border border-blue-200' }} px-2.5 py-0.5 rounded-full">
                                    {{ $q->question_type === 'checkbox' ? 'Selecciona una o más' : 'Respuesta abierta' }}
                                </span>
                            </div>

                            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 leading-snug">
                                {{ $cleanQuestion }}
                            </h2>

                            @if($q->question_type === 'checkbox')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                                    @foreach(($q->options ?? []) as $opt)
                                        @php $isChecked = in_array($opt, $prevSelected, true); @endphp
                                        <label class="option-card flex items-center gap-3 p-3.5 rounded-2xl border-2 {{ $isChecked ? 'border-indigo-500 bg-indigo-50/70' : 'border-slate-200' }} hover:border-indigo-400 hover:bg-indigo-50/40 cursor-pointer transition text-sm font-medium text-slate-800 select-none">
                                            <input type="checkbox" name="answers[{{ $q->id }}][]" value="{{ $opt }}"
                                                {{ $isChecked ? 'checked' : '' }}
                                                class="option-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-5 h-5 shrink-0">
                                            <span>{{ $opt }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <div class="pt-1">
                                    <textarea name="answers[{{ $q->id }}]" rows="4"
                                        placeholder="Escribe tu respuesta aquí..."
                                        class="w-full rounded-2xl border-2 border-slate-200 text-sm sm:text-base py-3 px-4 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 outline-none transition resize-none">{{ $prevText }}</textarea>
                                </div>
                            @endif
                        </div>

                        <p class="text-[11px] text-slate-400 pt-2 border-t border-slate-100">
                            Desliza o usa los botones inferiores para cambiar de pregunta.
                        </p>
                    </div>
                @endforeach
            </div>

            <!-- Barra de Navegación del Slider -->
            <div class="flex items-center justify-between gap-3 pt-1">
                <button type="button" id="btn_prev_slide"
                    class="px-5 py-3 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-bold border border-white/10 transition cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed">
                    &larr; Anterior
                </button>

                <div class="flex items-center gap-2">
                    <button type="button" id="btn_next_slide"
                        class="px-7 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                        Siguiente &rarr;
                    </button>

                    <button type="submit" id="btn_submit_public"
                        class="hidden px-7 py-3 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-sm font-extrabold shadow-lg shadow-emerald-500/30 transition cursor-pointer inline-flex items-center justify-center gap-2">
                        <span>{{ !empty($existingResponse) ? 'Actualizar Respuestas' : 'Enviar Respuestas a mi Coach' }}</span>
                    </button>
                </div>
            </div>
        </form>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const slides = Array.from(document.querySelectorAll('.question-slide'));
            const total = slides.length;
            let current = 0;

            const progressCurrent = document.getElementById('progress_current');
            const progressPercent = document.getElementById('progress_percent');
            const progressBar = document.getElementById('progress_bar');
            const btnPrev = document.getElementById('btn_prev_slide');
            const btnNext = document.getElementById('btn_next_slide');
            const btnSubmit = document.getElementById('btn_submit_public');
            const wrapper = document.getElementById('slides_wrapper');

            function showSlide(index) {
                if (total === 0) return;
                current = Math.max(0, Math.min(total - 1, index));

                slides.forEach((slide, idx) => {
                    if (idx === current) {
                        slide.classList.remove('hidden');
                        slide.classList.add('block', 'slide-enter');
                    } else {
                        slide.classList.add('hidden');
                        slide.classList.remove('block', 'slide-enter');
                    }
                });

                const pct = Math.round(((current + 1) / total) * 100);
                if (progressCurrent) progressCurrent.textContent = String(current + 1);
                if (progressPercent) progressPercent.textContent = `${pct}%`;
                if (progressBar) progressBar.style.width = `${pct}%`;

                if (btnPrev) btnPrev.disabled = current === 0;

                const isLast = current === total - 1;
                if (btnNext) btnNext.classList.toggle('hidden', isLast);
                if (btnSubmit) btnSubmit.classList.toggle('hidden', !isLast);

                // Enfocar textarea si la pregunta es abierta
                const activeTextarea = slides[current].querySelector('textarea');
                if (activeTextarea) {
                    setTimeout(() => activeTextarea.focus({ preventScroll: true }), 120);
                }
            }

            if (btnPrev) btnPrev.addEventListener('click', () => showSlide(current - 1));
            if (btnNext) btnNext.addEventListener('click', () => showSlide(current + 1));

            // Resaltar tarjeta de opción cuando se marca el check
            document.querySelectorAll('.option-checkbox').forEach(cb => {
                cb.addEventListener('change', function () {
                    const card = this.closest('.option-card');
                    if (!card) return;
                    if (this.checked) {
                        card.classList.add('border-indigo-600', 'bg-indigo-50', 'text-indigo-950');
                        card.classList.remove('border-slate-200');
                    } else {
                        card.classList.remove('border-indigo-600', 'bg-indigo-50', 'text-indigo-950');
                        card.classList.add('border-slate-200');
                    }
                });
            });

            // Soporte de swipe táctil en celular
            let touchStartX = 0;
            if (wrapper) {
                wrapper.addEventListener('touchstart', (e) => {
                    touchStartX = e.changedTouches[0].screenX;
                }, { passive: true });

                wrapper.addEventListener('touchend', (e) => {
                    const diffX = e.changedTouches[0].screenX - touchStartX;
                    if (Math.abs(diffX) > 60) {
                        if (diffX < 0 && current < total - 1) showSlide(current + 1);
                        if (diffX > 0 && current > 0) showSlide(current - 1);
                    }
                }, { passive: true });
            }

            // Navegación con flechas del teclado cuando no se escribe en un textarea
            document.addEventListener('keydown', function (e) {
                if (document.activeElement && document.activeElement.tagName === 'TEXTAREA') return;
                if (e.key === 'ArrowRight' && current < total - 1) showSlide(current + 1);
                if (e.key === 'ArrowLeft' && current > 0) showSlide(current - 1);
            });

            document.getElementById('public_questionnaire_form').addEventListener('submit', function () {
                if (btnSubmit) {
                    btnSubmit.disabled = true;
                    btnSubmit.classList.add('opacity-60', 'cursor-not-allowed');
                    btnSubmit.innerHTML = '<svg class="animate-spin h-4 w-4 text-slate-950" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><span>Enviando respuestas...</span>';
                }
            });

            showSlide(0);
        });
    </script>
</body>
</html>
