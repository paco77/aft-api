@extends('layouts.admin')

@section('header', 'Gestión de Usuarios')

@section('content')
<div class="bg-white shadow overflow-hidden sm:rounded-lg">
    <div class="px-4 py-5 sm:px-6 flex justify-between items-center">
        <h3 class="text-lg leading-6 font-medium text-gray-900">Lista de Usuarios</h3>
        <a href="{{ route('admin.users.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-sm">
            Nuevo Usuario
        </a>
    </div>
    <div class="border-t border-gray-200 overflow-x-auto p-4">
        <table id="users-table" class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 !text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre / Username</th>
                    <th class="px-6 py-3 !text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-3 !text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Rol</th>
                    <th class="px-6 py-3 !text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Estatus</th>
                    <th class="px-6 py-3 !text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($users as $user)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <div class="text-sm font-medium text-gray-900">{{ $user->name }}</div>
                        <div class="text-sm text-gray-500">{{ $user->username }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <div class="text-sm text-gray-900">{{ $user->email }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <div class="flex flex-col gap-1 items-center">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                @if($user->role == 'admin') bg-red-100 text-red-800 
                                @elseif($user->role == 'coach') bg-green-100 text-green-800 
                                @elseif($user->role == 'client') bg-blue-100 text-blue-800 
                                @elseif($user->role == 'independiente') bg-purple-100 text-purple-800 
                                @elseif($user->role == 'gimnasio') bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300
                                @else bg-gray-100 text-gray-800 @endif">
                                {{ ucfirst($user->role) }}
                            </span>
                            @if($user->role === 'client')
                                @if($user->coach)
                                    <span class="text-xs text-slate-500">Coach: <span class="font-medium text-slate-700">{{ $user->coach->name }}</span></span>
                                @else
                                    <span class="text-xs text-amber-600 font-medium italic">Sin Coach</span>
                                @endif
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        @php
                            $canToggleStatus = auth()->user()->isSuperAdmin()
                                || (auth()->user()->role === 'coach' && $user->role === 'client' && (int) $user->coach_id === (int) auth()->id());
                        @endphp
                        @if($canToggleStatus)
                            @if($user->id === auth()->id())
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800" title="Tu cuenta (siempre activa)">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                    Activo (Tú)
                                </span>
                            @else
                                <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="inline toggle-status-form">
                                    @csrf
                                    @method('PATCH')
                                    <button type="button" 
                                        data-user-name="{{ $user->name }}" 
                                        data-is-active="{{ $user->is_active ? '1' : '0' }}"
                                        data-user-role="{{ $user->role }}"
                                        data-clients-count="{{ ($user->role === 'coach' || $user->clients->count() > 0) ? $user->clients->count() : 0 }}"
                                        class="toggle-status-btn group inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold rounded-full transition-all duration-200 cursor-pointer shadow-sm border
                                        {{ $user->is_active 
                                            ? 'bg-green-50 text-green-700 border-green-200 hover:bg-red-50 hover:text-red-700 hover:border-red-300' 
                                            : 'bg-red-50 text-red-700 border-red-200 hover:bg-green-50 hover:text-green-700 hover:border-green-300' }}"
                                        title="Clic para {{ $user->is_active ? 'desactivar' : 'activar' }} usuario">
                                        <span class="w-2 h-2 rounded-full {{ $user->is_active ? 'bg-green-500 group-hover:bg-red-500' : 'bg-red-500 group-hover:bg-green-500' }} transition-colors"></span>
                                        <span>{{ $user->is_active ? 'Activo' : 'Inactivo' }}</span>
                                        <svg class="w-3.5 h-3.5 opacity-60 group-hover:opacity-100 transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                        </svg>
                                    </button>
                                </form>
                            @endif
                        @else
                            @if($user->is_active)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                    Activo
                                </span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                    Inactivo
                                </span>
                            @endif
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                        @if($user->role === 'client' || $user->role === 'independiente' || ($user->role === 'coach' && $user->id === auth()->id()))
                            <a href="{{ route('admin.users.plans', $user) }}" class="inline-flex items-center px-2.5 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-md text-xs font-medium mr-2" title="Ver Planes de Entrenamiento">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                                Planes
                            </a>
                            <a href="{{ route('admin.users.workouts', $user) }}" class="inline-flex items-center px-2.5 py-1.5 bg-green-50 text-green-700 hover:bg-green-100 rounded-md text-xs font-medium mr-2" title="Ver Entrenamientos">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                Ejercicios
                            </a>
                            <a href="{{ route('admin.users.progress', $user) }}" class="inline-flex items-center px-2.5 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-md text-xs font-medium mr-2" title="Ver Progreso">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                                Progreso
                            </a>
                            <a href="{{ route('admin.users.nutrition-plans', $user) }}" class="inline-flex items-center px-2.5 py-1.5 bg-orange-50 text-orange-700 hover:bg-orange-100 rounded-md text-xs font-medium mr-2" title="Ver Planes Alimentación">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                Alimentación
                            </a>
                            @if(isset($questionnaireShareLinks[$user->id]))
                                <button type="button" onclick="openSendQuestionnaireModal({{ $user->id }})"
                                    class="inline-flex items-center px-2.5 py-1.5 bg-purple-50 text-purple-700 hover:bg-purple-100 rounded-md text-xs font-medium mr-2 cursor-pointer"
                                    title="Enviar cuestionario al cliente por enlace web o WhatsApp">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    Cuestionario
                                </button>
                            @endif
                        @endif
                        @if($canToggleStatus && $user->id !== auth()->id())
                            <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="inline toggle-status-form mr-3">
                                @csrf
                                @method('PATCH')
                                <button type="button" 
                                    data-user-name="{{ $user->name }}" 
                                    data-is-active="{{ $user->is_active ? '1' : '0' }}"
                                    class="toggle-status-btn inline-flex items-center {{ $user->is_active ? 'text-amber-600 hover:text-amber-800' : 'text-emerald-600 hover:text-emerald-800' }}" 
                                    title="{{ $user->is_active ? 'Desactivar Usuario' : 'Activar Usuario' }}">
                                    @if($user->is_active)
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                        </svg>
                                    @else
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    @endif
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('admin.users.show', $user) }}" class="inline-flex items-center text-blue-600 hover:text-blue-900 mr-3" title="Ver Perfil">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        </a>
                        <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center text-indigo-600 hover:text-indigo-900 mr-3" title="Editar">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        </a>
                        @if($user->id !== auth()->id())
                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline delete-form">
                            @csrf
                            @method('DELETE')
                            <button type="button" class="inline-flex items-center text-red-600 hover:text-red-900 delete-btn" title="Eliminar">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Enviar Cuestionario al Cliente -->
<div id="sendQuestionnaireModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 bg-gradient-to-r from-purple-600 to-indigo-600 text-white flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold">Enviar Cuestionario al Cliente</h3>
                <p id="sqClientSubtitle" class="text-xs text-purple-100 mt-0.5">—</p>
            </div>
            <button type="button" onclick="closeSendQuestionnaireModal()" class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/15 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="p-5 space-y-4">
            <div>
                <label for="sqSelect" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Selecciona el cuestionario
                </label>
                <select id="sqSelect" class="w-full rounded-xl border-slate-300 text-sm font-semibold text-slate-800 py-2 px-3 focus:border-indigo-500"></select>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2.5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Opciones de envío (Periodo {{ $currentPeriodKey ?? now()->format('Y-m') }})</p>
                <button type="button" id="sqBtnAppAlert"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-extrabold shadow-xs transition cursor-pointer flex items-center justify-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span>Enviar alerta a la App</span>
                </button>
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="sqBtnCopy"
                        class="flex-1 px-3.5 py-2.5 rounded-xl bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold transition cursor-pointer">
                        Copiar enlace web
                    </button>
                    <a href="#" id="sqBtnWhatsapp" target="_blank"
                        class="flex-1 text-center px-3.5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                        Enviar por WhatsApp
                    </a>
                </div>
                <p id="sqCopyFeedback" class="hidden text-xs font-bold text-emerald-700 text-center">
                    ✓ ¡Enlace copiado al portapapeles!
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const USER_QUESTIONNAIRE_LINKS = @json($questionnaireShareLinks ?? []);
    const SEND_ALERT_URL_TPL = @json(route('admin.users.send-questionnaire-alert', ['user' => '__ID__']));
    const USERS_CSRF_TOKEN = @json(csrf_token());
    let currentQuestionnaireClientId = null;

    function updateSendQuestionnaireActions() {
        const sel = document.getElementById('sqSelect');
        const waBtn = document.getElementById('sqBtnWhatsapp');
        const feedback = document.getElementById('sqCopyFeedback');
        if (!sel || !sel.selectedOptions[0]) return;
        const opt = sel.selectedOptions[0];
        if (waBtn) waBtn.href = opt.dataset.wa || '#';
        if (feedback) feedback.classList.add('hidden');
    }

    function openSendQuestionnaireModal(userId) {
        const data = USER_QUESTIONNAIRE_LINKS[userId];
        if (!data || !data.items || !data.items.length) return;

        currentQuestionnaireClientId = userId;
        const modal = document.getElementById('sendQuestionnaireModal');
        const subtitle = document.getElementById('sqClientSubtitle');
        const sel = document.getElementById('sqSelect');

        subtitle.textContent = 'Cliente: ' + data.client_name;
        sel.innerHTML = data.items.map(item =>
            `<option value="${item.id}" data-url="${item.url}" data-wa="${item.whatsapp_url}">${item.title} (${item.type_label})</option>`
        ).join('');

        updateSendQuestionnaireActions();
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeSendQuestionnaireModal() {
        const modal = document.getElementById('sendQuestionnaireModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        currentQuestionnaireClientId = null;
    }

    document.addEventListener('DOMContentLoaded', function() {
        const sqSelect = document.getElementById('sqSelect');
        const sqBtnCopy = document.getElementById('sqBtnCopy');
        const sqBtnAppAlert = document.getElementById('sqBtnAppAlert');
        const sqModal = document.getElementById('sendQuestionnaireModal');

        if (sqSelect) sqSelect.addEventListener('change', updateSendQuestionnaireActions);
        if (sqModal) {
            sqModal.addEventListener('click', function(e) {
                if (e.target === sqModal) closeSendQuestionnaireModal();
            });
        }
        if (sqBtnAppAlert) {
            sqBtnAppAlert.addEventListener('click', async function() {
                if (!currentQuestionnaireClientId || !sqSelect?.value) return;
                const prevHtml = this.innerHTML;
                this.disabled = true;
                this.textContent = 'Enviando alerta a la app...';

                try {
                    const url = SEND_ALERT_URL_TPL.replace('__ID__', currentQuestionnaireClientId);
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': USERS_CSRF_TOKEN,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ questionnaire_id: parseInt(sqSelect.value, 10) }),
                    });
                    const json = await res.json();
                    if (!res.ok) throw new Error(json.message || 'No se pudo enviar la alerta.');

                    const feedback = document.getElementById('sqCopyFeedback');
                    if (feedback) {
                        feedback.textContent = '✓ ' + json.message;
                        feedback.classList.remove('hidden');
                    }
                } catch (err) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Error', text: err.message });
                    } else {
                        alert(err.message);
                    }
                } finally {
                    this.disabled = false;
                    this.innerHTML = prevHtml;
                }
            });
        }
        if (sqBtnCopy) {
            sqBtnCopy.addEventListener('click', async function() {
                const opt = sqSelect?.selectedOptions[0];
                if (!opt || !opt.dataset.url) return;
                const feedback = document.getElementById('sqCopyFeedback');
                try {
                    await navigator.clipboard.writeText(opt.dataset.url);
                    if (feedback) {
                        feedback.textContent = '✓ ¡Enlace copiado al portapapeles!';
                        feedback.classList.remove('hidden');
                    }
                } catch (e) {
                    prompt('Copia este enlace para enviarlo al cliente:', opt.dataset.url);
                }
            });
        }
        new DataTable('#users-table', {
            columnDefs: [
                { className: 'dt-head-center dt-body-center', targets: '_all' }
            ],
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
            }
        });

        // SweetAlert2 for Toggle Status Confirmation
        document.addEventListener('click', function(e) {
            const toggleBtn = e.target.closest('.toggle-status-btn');
            if (toggleBtn) {
                e.preventDefault();
                const form = toggleBtn.closest('form');
                const userName = toggleBtn.getAttribute('data-user-name');
                const isActive = toggleBtn.getAttribute('data-is-active') === '1';
                const userRole = toggleBtn.getAttribute('data-user-role');
                const clientsCount = parseInt(toggleBtn.getAttribute('data-clients-count') || '0', 10);

                let title = isActive ? '¿Desactivar usuario?' : '¿Activar usuario?';
                let text = '';
                if (isActive) {
                    if ((userRole === 'coach' || clientsCount > 0) && clientsCount > 0) {
                        title = '¿Desactivar coach y sus clientes?';
                        text = `Al desactivar a "${userName}", también se desactivarán automáticamente sus ${clientsCount} cliente(s) asociados. Ninguno podrá acceder a la app ni al sistema.`;
                    } else {
                        text = `El usuario "${userName}" no podrá iniciar sesión en la app ni en el sistema.`;
                    }
                } else {
                    text = `El usuario "${userName}" tendrá acceso nuevamente al sistema.`;
                }

                const confirmText = isActive ? 'Sí, desactivar' : 'Sí, activar';
                const confirmColor = isActive ? '#ef4444' : '#10b981';

                Swal.fire({
                    title: title,
                    text: text,
                    icon: isActive ? 'warning' : 'question',
                    showCancelButton: true,
                    confirmButtonColor: confirmColor,
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Cancelar',
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-lg',
                        cancelButton: 'rounded-lg'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            }
        });

        // SweetAlert2 for Delete Confirmation
        document.addEventListener('click', function(e) {
            const deleteBtn = e.target.closest('.delete-btn');
            if (deleteBtn) {
                e.preventDefault();
                const form = deleteBtn.closest('form');
                
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "Se eliminará este usuario y todos sus progresos, fotografías y planes. ¡Esta acción no se puede deshacer!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-lg',
                        cancelButton: 'rounded-lg'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            }
        });
    });
</script>
@endpush
