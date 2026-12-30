<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-gray-100">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Laravel') }} - Admin</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <!-- Styles / Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- DataTables CDN -->
    <link href="https://cdn.datatables.net/v/dt/jq-3.7.0/dt-2.0.8/datatables.min.css" rel="stylesheet">
    <script src="https://cdn.datatables.net/v/dt/jq-3.7.0/dt-2.0.8/datatables.min.js"></script>
    <style>
        /* DataTables 1 & 2 Compact & Modern Styling */
        div.dt-container, .dataTables_wrapper {
            width: 100%;
        }
        div.dt-container div.dt-layout-row:first-child,
        .dataTables_wrapper > div:first-child {
            display: flex !important;
            flex-wrap: wrap !important;
            justify-content: space-between !important;
            align-items: center !important;
            gap: 0.5rem !important;
            margin: 0 0 0.5rem 0 !important;
            padding: 0 0.25rem !important;
        }
        div.dt-container div.dt-layout-cell {
            display: flex !important;
            align-items: center !important;
        }
        div.dt-container div.dt-layout-cell.dt-layout-end {
            justify-content: flex-end !important;
            margin-left: auto !important;
        }
        div.dt-container .dt-length, .dataTables_length,
        div.dt-container .dt-search, .dataTables_filter {
            margin: 0 !important;
            float: none !important;
            font-size: 0.8125rem !important;
            color: #475569 !important;
            font-weight: 500 !important;
        }
        .dataTables_wrapper .dataTables_filter,
        div.dt-container .dt-layout-cell.dt-layout-end {
            margin-left: auto !important;
            text-align: right !important;
        }
        div.dt-container .dt-search input, .dataTables_filter input {
            height: 32px !important;
            padding: 0.25rem 0.65rem !important;
            font-size: 0.8125rem !important;
            border-radius: 0.5rem !important;
            border: 1px solid #cbd5e1 !important;
            background-color: #f8fafc !important;
            margin-left: 0.4rem !important;
            outline: none !important;
            transition: all 0.2s !important;
        }
        div.dt-container .dt-search input:focus, .dataTables_filter input:focus {
            border-color: #3b82f6 !important;
            background-color: #ffffff !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15) !important;
        }
        div.dt-container .dt-length select, .dataTables_length select {
            height: 32px !important;
            padding: 0.2rem 1.75rem 0.2rem 0.5rem !important;
            font-size: 0.8125rem !important;
            border-radius: 0.5rem !important;
            border: 1px solid #cbd5e1 !important;
            background-color: #f8fafc !important;
            margin: 0 0.35rem !important;
            outline: none !important;
        }
        /* Global Scroll & Sticky Headers for ALL Tables (DataTables + Standard Tables) */
        div.dt-container div.dt-layout-row.dt-layout-table {
            display: block !important;
            max-height: 68vh !important;
            overflow: auto !important;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }
        div.dt-container div.dt-layout-row.dt-layout-table > div.dt-layout-cell {
            display: block !important;
            width: 100% !important;
        }
        #admin-main-scroll .overflow-x-auto:has(> table):not([class*="max-h-"]),
        #admin-main-scroll .table-scroll-container {
            max-height: 68vh;
            overflow: auto !important;
        }
        #admin-main-scroll table thead {
            position: sticky !important;
            top: 0 !important;
            z-index: 20 !important;
        }
        #admin-main-scroll table thead th {
            position: sticky !important;
            top: 0 !important;
            z-index: 20 !important;
            box-shadow: 0 1px 0 #e2e8f0, 0 2px 4px -2px rgba(0, 0, 0, 0.05) !important;
        }
        #admin-main-scroll table thead th:not([style*="background-color"]) {
            background-color: #f8fafc !important;
        }
        /* Bottom Pagination & Info Compact */
        div.dt-container div.dt-layout-row:last-child,
        .dataTables_wrapper > div:last-child {
            display: flex !important;
            flex-wrap: wrap !important;
            justify-content: space-between !important;
            align-items: center !important;
            gap: 0.5rem !important;
            margin-top: 0.5rem !important;
            padding: 0.25rem 0.25rem 0 !important;
            font-size: 0.8125rem !important;
            color: #64748b !important;
        }
        div.dt-container .dt-paging .dt-paging-button {
            padding: 0.25rem 0.6rem !important;
            border-radius: 0.375rem !important;
            font-size: 0.8125rem !important;
        }

        /* Fallback utility styles for buttons and headers when Vite bundle is not recompiled on server */
        .from-blue-600.to-indigo-600 {
            background-color: #2563eb !important;
            background-image: linear-gradient(to right, #2563eb, #4f46e5) !important;
            color: #ffffff !important;
        }
        .from-indigo-600.to-blue-600 {
            background-color: #4f46e5 !important;
            background-image: linear-gradient(to right, #4f46e5, #2563eb) !important;
            color: #ffffff !important;
        }
        .from-slate-900.via-indigo-950.to-slate-900,
        .from-slate-900.via-slate-800.to-indigo-950 {
            background-color: #0f172a !important;
            background-image: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #0f172a 100%) !important;
            color: #ffffff !important;
        }
        .px-7 { padding-left: 1.75rem !important; padding-right: 1.75rem !important; }
        .bg-emerald-50 { background-color: #ecfdf5 !important; }
        .text-emerald-700 { color: #047857 !important; }
        .border-emerald-300 { border-color: #6ee7b7 !important; }

        /* Evitar que SweetAlert2 altere h-screen y reinicie el scroll al inicio (mayor especificidad que el CSS inyectado por SweetAlert2) */
        html.swal2-shown,
        html body.swal2-shown,
        html body.swal2-height-auto,
        html.swal2-height-auto {
            height: 100vh !important;
            max-height: 100vh !important;
            overflow: hidden !important;
        }
    </style>
</head>

<body class="h-screen bg-gray-100 font-sans antialiased text-gray-900 overflow-hidden">
    <div class="h-full flex flex-col lg:flex-row w-full">
        
        <!-- Mobile Sidebar Backdrop -->
        <div id="sidebar-backdrop" 
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 hidden transition-opacity duration-300 opacity-0 lg:hidden"
            aria-hidden="true"></div>

        <!-- Sidebar -->
        <aside id="admin-sidebar" 
            class="fixed inset-y-0 left-0 z-50 w-72 sm:w-64 bg-slate-900 text-white flex flex-col justify-between transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 lg:static lg:min-h-screen shadow-2xl lg:shadow-none shrink-0">
            
            <div class="flex flex-col flex-1 overflow-y-auto">
                <!-- Sidebar Header with Logo & Close Button (Mobile) -->
                <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center justify-center w-full lg:justify-center">
                        <img src="{{ asset('images/logo.png') }}" alt="AFTraining Logo" class="h-20 sm:h-28 w-auto max-w-full object-contain">
                    </div>
                    <!-- Close button for mobile -->
                    <button id="sidebar-close-btn" type="button" 
                        class="lg:hidden text-slate-400 hover:text-white p-2 rounded-md hover:bg-slate-800 focus:outline-none transition-colors"
                        aria-label="Cerrar menú">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Navigation Links with Icons -->
                <nav class="mt-4 px-3 space-y-1.5 flex-1">
                    @if(auth()->user()->role !== 'client')
                    <a href="{{ route('admin.dashboard') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span>Dashboard</span>
                    </a>
                    @endif

                    @if(in_array(auth()->user()->role, ['admin', 'coach']))
                    <a href="{{ route('admin.users.index') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.users.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span>Usuarios</span>
                    </a>
                    @endif

                    @if(in_array(auth()->user()->role, ['admin', 'gimnasio']))
                    <div class="pt-2 pb-1">
                        <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Gimnasio & QR</p>
                    </div>

                    <a href="{{ route('admin.gym-routines.index') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.gym-routines.index', 'admin.gym-routines.create', 'admin.gym-routines.edit', 'admin.gym-routines.show') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                        <span>Rutinas de Gimnasio</span>
                    </a>

                    <a href="{{ route('admin.gym-routines.qr') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.gym-routines.qr') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                        </svg>
                        <span>Código QR Gimnasio</span>
                    </a>
                    @endif

                    @if(auth()->user()->role !== 'client')
                    <div class="pt-2 pb-1">
                        <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Catálogo & Planes</p>
                    </div>

                    <a href="{{ route('admin.exercises.index') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.exercises.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        <span>Ejercicios</span>
                    </a>
                    @endif

                    @if(in_array(auth()->user()->role, ['admin', 'super_admin']))
                    <a href="{{ route('admin.foods.index') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.foods.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span>Catálogo de Alimentos</span>
                    </a>
                    @endif

                    @if(in_array(auth()->user()->role, ['admin', 'super_admin', 'coach', 'independiente']))
                    <a href="{{ route('admin.exchange-groups.index') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.exchange-groups.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span>Grupos Alimenticios</span>
                    </a>

                    <a href="{{ route('admin.exchanges.index') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.exchanges.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                        <span>Equivalentes</span>
                    </a>
                    @endif

                    @if(in_array(auth()->user()->role, ['admin', 'coach', 'independiente', 'client']))
                    <a href="{{ route('admin.plans.index') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.plans.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <span>{{ auth()->user()->role === 'client' ? 'Mis Planes de Entrenamiento' : 'Planes de Entrenamiento' }}</span>
                    </a>
                    @endif

                    @if(in_array(auth()->user()->role, ['admin', 'coach', 'independiente']))
                    <a href="{{ route('admin.nutrition-plans.index') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.nutrition-plans.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span>Planes de Alimentación</span>
                    </a>

                    <a href="{{ route('admin.outdoor-activities.index') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.outdoor-activities.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Actividades GPS</span>
                    </a>
                    @endif

                    @if(in_array(auth()->user()->role, ['admin', 'super_admin', 'coach']))
                    @php
                        $coachUnreadResponsesQuery = \App\Models\QuestionnaireResponse::with(['client:id,name', 'questionnaire:id,title,coach_id'])
                            ->whereNull('coach_viewed_at');
                        if (auth()->user()->role === 'coach') {
                            $coachUnreadResponsesQuery->whereHas('questionnaire', fn ($q) => $q->where('coach_id', auth()->id()));
                        }
                        $coachUnreadResponses = $coachUnreadResponsesQuery->latest('submitted_at')->latest('id')->take(5)->get();
                        $coachUnreadCount = (clone $coachUnreadResponsesQuery)->count();
                    @endphp
                    <a href="{{ route('admin.questionnaires.index') }}"
                        class="flex items-center justify-between gap-2 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.questionnaires.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="flex items-center gap-3">
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Cuestionarios</span>
                        </span>
                        @if($coachUnreadCount > 0)
                            <span class="px-2 py-0.5 text-[11px] font-extrabold rounded-full bg-rose-500 text-white shadow-xs">
                                {{ $coachUnreadCount }}
                            </span>
                        @endif
                    </a>
                    @endif

                    @if(auth()->user()->role !== 'client')
                    <a href="{{ route('admin.profile.edit') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.profile.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>Mi Perfil</span>
                    </a>
                    @endif

                    @if(in_array(auth()->user()->role, ['admin', 'super_admin']))
                    <div class="pt-3 pb-1 border-t border-slate-800/80 mt-2">
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-amber-400/90 flex items-center gap-1.5">
                            <span class="inline-block w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                            <span>Super Admin</span>
                        </p>
                    </div>

                    <a href="{{ route('admin.landing.edit') }}"
                        class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('admin.landing.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>Landing Page</span>
                    </a>
                    @endif
                </nav>
            </div>

            <!-- Sidebar Footer & Logout -->
            <div class="p-4 border-t border-slate-800">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-lg text-sm font-medium text-red-300 hover:text-white hover:bg-red-600/80 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Cerrar Sesión</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <!-- Header Bar -->
            <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 sm:px-6 lg:px-8 sticky top-0 z-30 shadow-xs shrink-0">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                    <!-- Hamburger Toggle Button -->
                    <button id="sidebar-open-btn" type="button" 
                        class="lg:hidden p-2 -ml-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-colors"
                        aria-label="Abrir menú">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <h1 class="text-base sm:text-xl font-bold text-gray-800 truncate">
                        @yield('header', 'Panel de Administración')
                    </h1>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="hidden sm:flex flex-col text-right">
                        <span class="text-sm font-semibold text-gray-800 leading-tight">{{ auth()->user()->name }}</span>
                        <span class="text-xs text-gray-500 capitalize">{{ auth()->user()->role }}</span>
                    </div>

                    @if(auth()->user()->profile_photo_url)
                        <img src="{{ auth()->user()->profile_photo_url }}"
                            alt="{{ auth()->user()->name }}"
                            class="w-9 h-9 sm:w-10 sm:h-10 rounded-full object-cover border border-gray-200 shadow-xs"
                            onerror="this.onerror=null; this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                        <div class="hidden w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-800 items-center justify-center text-white text-xs sm:text-sm font-bold shadow-xs">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @else
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-800 flex items-center justify-center text-white text-xs sm:text-sm font-bold shadow-xs">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                </div>
            </header>

            <!-- Page Content Body -->
            <main id="admin-main-scroll" class="flex-1 overflow-y-auto overflow-x-hidden p-4 sm:p-6 lg:p-8">
                <div class="w-full max-w-[1600px] mx-auto space-y-6">
                    @if (session('success'))
                        <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-xs flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-green-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                            </div>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-xs flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-red-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <p class="text-sm font-medium text-red-800">{{ session('error') }}</p>
                            </div>
                        </div>
                    @endif

                    @if (session('whatsapp_url'))
                        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-r-lg shadow-xs flex items-center justify-between mt-4">
                            <div class="flex items-center gap-3">
                                <svg class="w-6 h-6 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                                </svg>
                                <div class="text-sm font-medium text-blue-800">
                                    <p>Intentando abrir WhatsApp para notificar al cliente...</p>
                                    <a href="{!! session('whatsapp_url') !!}" target="_blank" class="font-bold underline text-blue-900">Haz clic aquí para abrir WhatsApp manualmente</a> si el navegador lo ha bloqueado.
                                </div>
                            </div>
                        </div>
                        <script>
                            document.addEventListener('DOMContentLoaded', function() {
                                window.open("{!! session('whatsapp_url') !!}", "_blank");
                            });
                        </script>
                    @endif

                    @if (auth()->check() && in_array(auth()->user()->role, ['admin', 'super_admin', 'coach']) && isset($coachUnreadResponses) && $coachUnreadResponses->isNotEmpty())
                        <div class="bg-gradient-to-r from-indigo-600 via-violet-600 to-indigo-700 text-white rounded-2xl p-4 shadow-lg space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5 text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-sm font-extrabold">
                                            {{ $coachUnreadCount === 1 ? '¡Un cliente contestó un cuestionario!' : "¡Tienes {$coachUnreadCount} cuestionarios recién contestados!" }}
                                        </p>
                                        <p class="text-xs text-indigo-100">Revisa las respuestas nuevas de tus clientes.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                @foreach($coachUnreadResponses as $uResp)
                                    <div class="bg-white/10 border border-white/15 rounded-xl px-3.5 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div class="text-xs">
                                            <strong class="text-white">{{ $uResp->client->name ?? 'Cliente' }}</strong>
                                            <span class="text-indigo-100">contestó</span>
                                            <strong class="text-amber-200">«{{ $uResp->questionnaire->title ?? 'Cuestionario' }}»</strong>
                                            <span class="text-indigo-200">({{ $uResp->period_label }} · {{ ($uResp->submitted_at ?? $uResp->created_at)->diffForHumans() }})</span>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            @if($uResp->questionnaire)
                                                <a href="{{ route('admin.questionnaires.show', ['questionnaire' => $uResp->questionnaire->id, 'trend_client_id' => $uResp->client_id]) }}"
                                                    class="px-3 py-1 rounded-lg bg-white hover:bg-indigo-50 text-indigo-700 text-xs font-extrabold transition">
                                                    Ver respuestas &rarr;
                                                </a>
                                            @endif
                                            <form action="{{ route('admin.questionnaires.responses.mark-viewed', $uResp) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold transition cursor-pointer">
                                                    Descartar
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (auth()->check() && auth()->user()->role === 'client')
                        @php
                            $pendingReviewAlert = \App\Models\ClientProgressLog::with('reviewQuestionnaire')
                                ->where('client_id', auth()->id())
                                ->where('request_review_questionnaire', true)
                                ->whereNull('review_questionnaire_completed_at')
                                ->latest('recorded_at')
                                ->latest('id')
                                ->first();
                        @endphp
                        @if($pendingReviewAlert && $pendingReviewAlert->reviewQuestionnaire && $pendingReviewAlert->reviewQuestionnaire->is_active)
                            @php
                                $pendingReviewUrl = url(\Illuminate\Support\Facades\URL::signedRoute('questionnaires.public.show', [
                                    'questionnaire' => $pendingReviewAlert->reviewQuestionnaire->id,
                                    'client' => auth()->id(),
                                ], absolute: false));
                            @endphp
                            <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-amber-500 text-slate-950 rounded-2xl p-4 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-start sm:items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-slate-950/15 flex items-center justify-center shrink-0">
                                        <svg class="w-6 h-6 text-slate-950" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-extrabold">¡Tienes un cuestionario de seguimiento pendiente!</p>
                                        <p class="text-xs font-medium text-slate-900/90">
                                            Tu coach registró tu evaluación y activó el cuestionario <strong>"{{ $pendingReviewAlert->reviewQuestionnaire->title }}"</strong>.
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ $pendingReviewUrl }}"
                                    class="px-4 py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-white text-xs font-extrabold shadow transition text-center shrink-0">
                                    Llenar cuestionario ahora &rarr;
                                </a>
                            </div>
                        @endif
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Responsive Drawer Javascript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const openBtn = document.getElementById('sidebar-open-btn');
            const closeBtn = document.getElementById('sidebar-close-btn');

            function openSidebar() {
                if (!sidebar || !backdrop) return;
                backdrop.classList.remove('hidden');
                setTimeout(() => {
                    backdrop.classList.remove('opacity-0');
                    backdrop.classList.add('opacity-100');
                    sidebar.classList.remove('-translate-x-full');
                }, 10);
                document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
            }

            function closeSidebar() {
                if (!sidebar || !backdrop) return;
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.remove('opacity-100');
                backdrop.classList.add('opacity-0');
                setTimeout(() => {
                    backdrop.classList.add('hidden');
                }, 300);
                document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
            }

            if (openBtn) openBtn.addEventListener('click', openSidebar);
            if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
            if (backdrop) backdrop.addEventListener('click', closeSidebar);

            // Close on escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !sidebar.classList.contains('-translate-x-full')) {
                    closeSidebar();
                }
            });

            // Garantizar contenedor con scroll vertical/horizontal en cualquier tabla suelta sin wrapper
            setTimeout(function() {
                document.querySelectorAll('#admin-main-scroll table').forEach(function(tbl) {
                    if (tbl.closest('.dt-container, .dataTables_wrapper, .table-scroll-container, .overflow-auto, .overflow-x-auto')) {
                        return;
                    }
                    const wrapper = document.createElement('div');
                    wrapper.className = 'table-scroll-container w-full';
                    tbl.parentNode.insertBefore(wrapper, tbl);
                    wrapper.appendChild(tbl);
                });
            }, 150);

            // Close on window resize if switching to desktop
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 1024) {
                    closeSidebar();
                }
            });

            // Preservar posición de scroll tras enviar formularios o recargar la misma vista
            const mainScroll = document.getElementById('admin-main-scroll');
            const currentRouteKey = window.location.pathname + window.location.search;
            const SCROLL_STORAGE_KEY = 'aft_preserve_scroll';

            function saveScrollPosition() {
                try {
                    sessionStorage.setItem(SCROLL_STORAGE_KEY, JSON.stringify({
                        key: currentRouteKey,
                        mainTop: mainScroll ? mainScroll.scrollTop : 0,
                        winY: window.scrollY || 0,
                        ts: Date.now()
                    }));
                } catch (e) {}
            }

            document.addEventListener('submit', function() {
                saveScrollPosition();
            }, true);

            // Evitar que SweetAlert2 reinicie el scroll al abrir o cerrar alertas
            if (mainScroll) {
                let lastKnownScrollTop = mainScroll.scrollTop || 0;
                let lockedScrollTop = null;

                mainScroll.addEventListener('scroll', () => {
                    if (!document.body.classList.contains('swal2-shown')) {
                        lastKnownScrollTop = mainScroll.scrollTop;
                    }
                }, { passive: true });

                const restoreMainScroll = (pos) => {
                    if (typeof pos !== 'number') return;
                    mainScroll.scrollTop = pos;
                    requestAnimationFrame(() => { mainScroll.scrollTop = pos; });
                    setTimeout(() => { mainScroll.scrollTop = pos; }, 60);
                };

                // Parchear Swal.fire globalmente para forzar heightAuto: false y returnFocus: false
                const patchSwal = () => {
                    if (typeof window.Swal === 'undefined' || window.Swal.__aftScrollPatched) return;
                    const originalFire = window.Swal.fire.bind(window.Swal);
                    window.Swal.fire = function(...args) {
                        const savedTop = lastKnownScrollTop;
                        if (args.length === 1 && args[0] && typeof args[0] === 'object') {
                            args[0] = Object.assign({ heightAuto: false, returnFocus: false }, args[0]);
                        } else if (args.length >= 1 && typeof args[0] === 'string') {
                            const [title, html, icon] = args;
                            args = [{ title, html, icon, heightAuto: false, returnFocus: false }];
                        }
                        const result = originalFire(...args);
                        restoreMainScroll(savedTop);
                        if (result && typeof result.finally === 'function') {
                            result.finally(() => restoreMainScroll(savedTop));
                        }
                        return result;
                    };
                    window.Swal.__aftScrollPatched = true;
                };

                patchSwal();
                window.addEventListener('load', patchSwal);

                const swalObserver = new MutationObserver(() => {
                    const isSwalOpen = document.body.classList.contains('swal2-shown');
                    if (isSwalOpen) {
                        if (lockedScrollTop === null) {
                            lockedScrollTop = lastKnownScrollTop;
                        }
                        restoreMainScroll(lockedScrollTop);
                    } else if (lockedScrollTop !== null) {
                        const targetTop = lockedScrollTop;
                        lockedScrollTop = null;
                        restoreMainScroll(targetTop);
                    }
                });
                swalObserver.observe(document.body, { attributes: true, attributeFilter: ['class'] });
            }

            try {
                const rawSaved = sessionStorage.getItem(SCROLL_STORAGE_KEY);
                if (rawSaved) {
                    const saved = JSON.parse(rawSaved);
                    const isRecent = saved && (Date.now() - (saved.ts || 0)) < 15000;
                    if (isRecent && saved.key === currentRouteKey) {
                        const applyScroll = () => {
                            if (mainScroll && typeof saved.mainTop === 'number') {
                                mainScroll.scrollTop = saved.mainTop;
                            }
                            if (typeof saved.winY === 'number' && saved.winY > 0) {
                                window.scrollTo(0, saved.winY);
                            }
                        };
                        applyScroll();
                        requestAnimationFrame(applyScroll);
                        setTimeout(applyScroll, 120);
                        setTimeout(applyScroll, 350);
                    }
                    sessionStorage.removeItem(SCROLL_STORAGE_KEY);
                }
            } catch (e) {}
        });

        // Global Toast Notification Helper
        window.showToast = function(message, type = 'success', title = null) {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const isSuccess = (type === 'success');
            const defaultTitle = isSuccess ? '¡Actualizado con éxito!' : 'Atención';
            const finalTitle = title || defaultTitle;
            const borderColor = isSuccess ? 'border-emerald-500/40' : 'border-rose-500/40';
            const iconBg = isSuccess ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30' : 'bg-rose-500/20 text-rose-400 border-rose-500/30';
            const titleColor = isSuccess ? 'text-emerald-400' : 'text-rose-400';
            const iconSvg = isSuccess 
                ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />'
                : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />';

            const toast = document.createElement('div');
            toast.className = `toast-item pointer-events-auto transform transition-all duration-300 ease-out translate-y-3 opacity-0 flex items-center gap-3 p-4 bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border ${borderColor}`;
            toast.innerHTML = `
                <div class="w-9 h-9 rounded-xl ${iconBg} flex items-center justify-center shrink-0 border">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        ${iconSvg}
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold ${titleColor} uppercase tracking-wider">${finalTitle}</p>
                    <p class="text-xs sm:text-sm font-semibold text-slate-100">${message}</p>
                </div>
                <button type="button" class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            `;

            toast.querySelector('button').addEventListener('click', () => {
                toast.classList.add('opacity-0', 'translate-y-3');
                setTimeout(() => toast.remove(), 300);
            });

            container.appendChild(toast);

            // Animate entrance
            requestAnimationFrame(() => {
                toast.classList.remove('opacity-0', 'translate-y-3');
            });

            // Auto dismiss after 4.5 seconds
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.classList.add('opacity-0', 'translate-y-3');
                    setTimeout(() => toast.remove(), 300);
                }
            }, 4500);
        };

        // Auto-dismiss initial session toasts
        document.querySelectorAll('.toast-item').forEach(toast => {
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.classList.add('opacity-0', 'translate-y-3');
                    setTimeout(() => toast.remove(), 300);
                }
            }, 4500);
        });
    </script>

    <!-- Global Floating Toast Notification Container -->
    <div id="toast-container" class="fixed top-5 right-5 z-50 flex flex-col gap-3 pointer-events-none max-w-sm w-full px-4 sm:px-0">
        @if (session('success'))
            <div class="toast-item pointer-events-auto transform transition-all duration-300 ease-out flex items-center gap-3 p-4 bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-emerald-500/40">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/30">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold text-emerald-400 uppercase tracking-wider">¡Actualizado con éxito!</p>
                    <p class="text-xs sm:text-sm font-semibold text-slate-100">{{ session('success') }}</p>
                </div>
                <button type="button" onclick="this.closest('.toast-item').remove()" class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div class="toast-item pointer-events-auto transform transition-all duration-300 ease-out flex items-center gap-3 p-4 bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-rose-500/40">
                <div class="w-9 h-9 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center shrink-0 border border-rose-500/30">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold text-rose-400 uppercase tracking-wider">Atención</p>
                    <p class="text-xs sm:text-sm font-semibold text-slate-100">{{ session('error') }}</p>
                </div>
                <button type="button" onclick="this.closest('.toast-item').remove()" class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif
    </div>
    @stack('scripts')
</body>

</html>
