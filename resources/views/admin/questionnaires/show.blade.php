@extends('layouts.admin')

@section('header', $questionnaire->title)

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.questionnaires.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
            &larr; Volver a Cuestionarios
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.questionnaires.edit', $questionnaire) }}"
                class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition">
                Editar Preguntas
            </a>
            <form action="{{ route('admin.questionnaires.toggle-active', $questionnaire) }}" method="POST" class="inline">
                @csrf
                @method('PATCH')
                <button type="submit"
                    class="px-4 py-2 rounded-xl {{ $questionnaire->is_active ? 'bg-amber-100 text-amber-800 hover:bg-amber-200' : 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' }} text-xs font-bold transition cursor-pointer">
                    {{ $questionnaire->is_active ? 'Pausar' : 'Activar' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Cabecera -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-1 rounded-lg text-xs font-bold {{ $questionnaire->type === 'review' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                {{ $questionnaire->type_label }}
            </span>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $questionnaire->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                {{ $questionnaire->is_active ? 'Activo' : 'Pausado' }}
            </span>
            <span class="text-xs text-slate-500 font-semibold">
                &bull; {{ $questionnaire->questions->count() }} preguntas &bull; {{ $questionnaire->responses->count() }} respuestas recibidas
            </span>
        </div>
        <h2 class="text-xl font-bold text-slate-900">{{ $questionnaire->title }}</h2>
        @if($questionnaire->description)
            <p class="text-sm text-slate-600">{{ $questionnaire->description }}</p>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Columna Izquierda: Vista Previa / Captura Manual en Consulta -->
        <div class="lg:col-span-5 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Registrar Respuesta para Cliente</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Vista previa interactiva: puedes llenar este cuestionario en consulta o dejar que el cliente lo responda desde la app.</p>
                </div>

                @if($errors->any())
                    <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-3 text-xs">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.questionnaires.responses.store', $questionnaire) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="client_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Cliente <span class="text-rose-500">*</span>
                        </label>
                        <select id="client_id" name="client_id" required
                            class="w-full rounded-xl border-slate-300 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Selecciona un cliente...</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}" {{ old('client_id') == $client->id ? 'selected' : '' }}>
                                    {{ $client->name }} ({{ $client->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Enviar enlace web directo al cliente seleccionado -->
                    @if($questionnaire->is_active && !empty($clientShareLinks))
                        <div id="share_link_box" class="hidden rounded-xl bg-indigo-50/80 border border-indigo-200 p-3 space-y-2">
                            <p class="text-[11px] font-bold text-indigo-900 uppercase tracking-wider">
                                Enviar cuestionario al cliente (Web)
                            </p>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" id="btn_copy_client_link"
                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold transition cursor-pointer">
                                    Copiar enlace web
                                </button>
                                <a href="#" id="btn_whatsapp_client_link" target="_blank"
                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                                    Enviar por WhatsApp
                                </a>
                            </div>
                            <p id="copy_link_feedback" class="hidden text-[11px] text-emerald-700 font-semibold">
                                ¡Enlace copiado al portapapeles!
                            </p>
                        </div>
                    @endif

                    <div class="space-y-4 pt-2 border-t border-slate-100">
                        @foreach($questionnaire->questions as $idx => $q)
                            <div class="space-y-2">
                                <label class="block text-sm font-semibold text-slate-800">
                                    {{ $idx + 1 }}. {{ $q->question_text }}
                                    @if($q->is_required)
                                        <span class="text-rose-500">*</span>
                                    @endif
                                </label>

                                @if($q->question_type === 'checkbox')
                                    <div class="space-y-1.5 pl-1">
                                        @foreach(($q->options ?? []) as $opt)
                                            @php
                                                $oldSelected = (array) old("answers.{$q->id}", []);
                                            @endphp
                                            <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer hover:text-indigo-700">
                                                <input type="checkbox"
                                                    name="answers[{{ $q->id }}][]"
                                                    value="{{ $opt }}"
                                                    {{ in_array($opt, $oldSelected) ? 'checked' : '' }}
                                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                <span>{{ $opt }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @else
                                    <textarea name="answers[{{ $q->id }}]" rows="2"
                                        {{ $q->is_required ? 'required' : '' }}
                                        placeholder="Respuesta del cliente..."
                                        class="w-full rounded-xl border-slate-300 text-sm py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500">{{ old("answers.{$q->id}") }}</textarea>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                        Guardar Respuesta del Cliente
                    </button>
                </form>
            </div>
        </div>

        <!-- Columna Derecha: Respuestas Recibidas -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">Respuestas de Clientes ({{ $questionnaire->responses->count() }})</h3>
                </div>

                @if($questionnaire->responses->isEmpty())
                    <div class="py-10 text-center border-2 border-dashed border-slate-200 rounded-xl">
                        <p class="text-sm font-semibold text-slate-600">Aún no hay respuestas registradas.</p>
                        <p class="text-xs text-slate-400 mt-1">Las respuestas que envíen tus clientes desde la app o que captures en consulta aparecerán aquí.</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($questionnaire->responses as $resp)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                                <div class="flex items-center justify-between flex-wrap gap-2 pb-2 border-b border-slate-200/80">
                                    <div>
                                        <p class="text-sm font-bold text-slate-900">{{ $resp->client->name ?? 'Cliente eliminado' }}</p>
                                        <p class="text-xs text-slate-500">{{ $resp->client->email ?? '' }}</p>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-500 bg-white px-2.5 py-1 rounded-lg border border-slate-200">
                                        {{ ($resp->submitted_at ?? $resp->created_at)->format('d/m/Y h:i A') }}
                                    </span>
                                </div>

                                <div class="space-y-2.5">
                                    @foreach(($resp->answers ?? []) as $ans)
                                        <div class="bg-white rounded-lg p-3 border border-slate-200/70">
                                            <p class="text-xs font-bold text-slate-700">{{ $ans['question_text'] ?? 'Pregunta' }}</p>
                                            @if(($ans['question_type'] ?? 'open') === 'checkbox')
                                                <div class="flex flex-wrap gap-1.5 mt-1.5">
                                                    @forelse(($ans['selected_options'] ?? []) as $opt)
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-800 border border-purple-200">
                                                            &#10003; {{ $opt }}
                                                        </span>
                                                    @empty
                                                        <span class="text-xs text-slate-400 italic">Sin opciones seleccionadas</span>
                                                    @endforelse
                                                </div>
                                            @else
                                                <p class="text-sm text-slate-800 mt-1 whitespace-pre-line">
                                                    {{ !empty($ans['answer_text']) ? $ans['answer_text'] : 'Sin respuesta' }}
                                                </p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const shareLinks = @json($clientShareLinks ?? []);
    const clientSelect = document.getElementById('client_id');
    const shareBox = document.getElementById('share_link_box');
    const btnCopy = document.getElementById('btn_copy_client_link');
    const btnWa = document.getElementById('btn_whatsapp_client_link');
    const feedback = document.getElementById('copy_link_feedback');

    function updateShareBox() {
        if (!clientSelect || !shareBox) return;
        const selectedId = clientSelect.value;
        const info = shareLinks[selectedId];
        if (info) {
            shareBox.classList.remove('hidden');
            if (btnWa) btnWa.href = info.whatsapp_url;
            if (feedback) feedback.classList.add('hidden');
        } else {
            shareBox.classList.add('hidden');
        }
    }

    if (clientSelect) {
        clientSelect.addEventListener('change', updateShareBox);
        updateShareBox();
    }

    if (btnCopy) {
        btnCopy.addEventListener('click', async function () {
            const info = shareLinks[clientSelect.value];
            if (!info) return;
            try {
                await navigator.clipboard.writeText(info.url);
                if (feedback) feedback.classList.remove('hidden');
            } catch (e) {
                prompt('Copia este enlace para enviarlo al cliente:', info.url);
            }
        });
    }
});
</script>
@endpush
