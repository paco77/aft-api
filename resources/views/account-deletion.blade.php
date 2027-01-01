<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Solicitud de Eliminación de Cuenta — AF-Training</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen antialiased" style="font-family: 'Instrument Sans', system-ui, -apple-system, sans-serif;">

    <!-- Top Navbar -->
    <header class="sticky top-0 z-30 bg-slate-950/90 backdrop-blur-md border-b border-white/10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-4">
            <a href="{{ route('landing.home') }}" class="flex items-center gap-3 group">
                <img src="{{ asset('images/logo.png') }}" alt="AF-Training" class="h-9 w-auto object-contain">
                <span class="text-base sm:text-lg font-extrabold tracking-tight text-white group-hover:text-indigo-400 transition">
                    AF-Training
                </span>
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('privacy') }}"
                    class="text-xs sm:text-sm font-semibold text-slate-300 hover:text-white px-3 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 transition">
                    Privacidad
                </a>
                <a href="{{ route('landing.home') }}"
                    class="text-xs sm:text-sm font-semibold text-slate-300 hover:text-white px-3 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 transition">
                    Inicio
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-3xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-6">
        <div class="bg-slate-900/85 border border-white/10 rounded-3xl shadow-2xl overflow-hidden">

            <!-- Hero -->
            <div class="px-6 sm:px-9 py-8 bg-gradient-to-br from-rose-950/60 via-slate-900 to-slate-900 border-b border-white/10 space-y-2.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-rose-500/20 text-rose-300 border border-rose-400/30">
                    Eliminación de Cuenta y Datos
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                    Solicitud de Eliminación de Cuenta — AF-Training
                </h1>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Si utilizas <strong class="text-white">AF-Training</strong> (skecomponent.mx) y deseas eliminar de forma permanente tu cuenta y todos los datos personales asociados, puedes completar el siguiente formulario o hacerlo directamente desde la aplicación móvil.
                </p>
            </div>

            <div class="px-6 sm:px-9 py-8 space-y-7">

                @if(session('deletion_success'))
                    @php $ok = session('deletion_success'); @endphp
                    <div class="rounded-2xl bg-emerald-500/15 border border-emerald-400/40 p-5 space-y-2 text-emerald-100">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-emerald-500 text-slate-950 font-black text-xs flex items-center justify-center">&#10003;</span>
                            <h2 class="text-base font-extrabold text-white">Solicitud registrada correctamente</h2>
                        </div>
                        <p class="text-sm text-emerald-100/90">
                            Hemos recibido tu solicitud de eliminación para el correo <strong class="text-white">{{ $ok['email'] }}</strong> con el folio <strong class="text-emerald-300">{{ $ok['folio'] }}</strong>.
                        </p>
                        <p class="text-xs text-emerald-200/80">
                            Procesaremos y eliminaremos permanentemente tu cuenta y los datos asociados en un plazo máximo de <strong>30 días naturales</strong>. Si necesitas seguimiento adicional, escríbenos a <a href="mailto:eduardocodgo@gmail.com" class="underline font-bold text-white">eduardocodgo@gmail.com</a>.
                        </p>
                    </div>
                @endif

                @if($errors->any())
                    <div class="rounded-2xl bg-rose-500/15 border border-rose-400/40 p-4 text-xs text-rose-200 space-y-1">
                        <p class="font-bold text-rose-100">Por favor revisa los siguientes campos:</p>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Información clara sobre qué se elimina y plazos -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm">
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-4 space-y-2">
                        <h3 class="font-bold text-white text-sm">Datos que se eliminarán</h3>
                        <ul class="space-y-1 text-slate-300 list-disc pl-4 marker:text-rose-400">
                            <li>Cuenta, nombre, correo y credenciales de acceso.</li>
                            <li>Datos físicos, biométricos y objetivos.</li>
                            <li>Historial de entrenamientos, planes y cuestionarios.</li>
                            <li>Fotografías de progreso corporal almacenadas.</li>
                        </ul>
                    </div>

                    <div class="bg-white/5 border border-white/10 rounded-2xl p-4 space-y-2">
                        <h3 class="font-bold text-white text-sm">Plazo y alternativa en la app</h3>
                        <p class="text-slate-300 leading-relaxed">
                            Las solicitudes enviadas por web se procesan y eliminan en un plazo máximo de <strong class="text-white">30 días</strong>.
                        </p>
                        <p class="text-slate-400 text-xs pt-1">
                            También puedes eliminar tu cuenta al instante desde la app móvil en: <strong class="text-slate-200">Perfil &rarr; Configuración &rarr; Eliminar cuenta</strong>.
                        </p>
                    </div>
                </div>

                <!-- Formulario de Solicitud -->
                <form action="{{ route('account-deletion.store') }}" method="POST" class="space-y-5 pt-2 border-t border-white/10">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                            Correo electrónico de tu cuenta <span class="text-rose-400">*</span>
                        </label>
                        <input type="email" id="email" name="email" required value="{{ old('email') }}"
                            placeholder="ejemplo@correo.com"
                            class="w-full rounded-xl bg-slate-950/80 border border-white/15 text-white placeholder-slate-500 text-sm py-3 px-4 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/30 outline-none transition">
                    </div>

                    <div>
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                            Nombre completo o usuario (Opcional)
                        </label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}"
                            placeholder="Tu nombre registrado en AF-Training"
                            class="w-full rounded-xl bg-slate-950/80 border border-white/15 text-white placeholder-slate-500 text-sm py-3 px-4 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 outline-none transition">
                    </div>

                    <div>
                        <label for="reason" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                            Motivo de la solicitud (Opcional)
                        </label>
                        <textarea id="reason" name="reason" rows="3"
                            placeholder="Cuéntanos brevemente si deseas compartir el motivo..."
                            class="w-full rounded-xl bg-slate-950/80 border border-white/15 text-white placeholder-slate-500 text-sm py-3 px-4 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 outline-none transition resize-none">{{ old('reason') }}</textarea>
                    </div>

                    <label class="flex items-start gap-3 p-4 rounded-2xl bg-rose-500/10 border border-rose-400/25 cursor-pointer select-none">
                        <input type="checkbox" name="confirm_deletion" value="1" required {{ old('confirm_deletion') ? 'checked' : '' }}
                            class="mt-0.5 rounded border-rose-400/50 bg-slate-950 text-rose-500 focus:ring-rose-500 w-4 h-4 shrink-0">
                        <span class="text-xs sm:text-sm text-rose-100 leading-relaxed">
                            Confirmo que soy el titular de la cuenta y comprendo que la eliminación de mi cuenta y de todos mis datos en <strong>AF-Training</strong> es <strong>permanente e irreversible</strong>.
                        </span>
                    </label>

                    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                        <p class="text-xs text-slate-400">
                            ¿Dudas? Escríbenos a <a href="mailto:eduardocodgo@gmail.com" class="text-indigo-300 hover:underline font-semibold">eduardocodgo@gmail.com</a>
                        </p>
                        <button type="submit"
                            class="w-full sm:w-auto px-6 py-3 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-sm font-extrabold shadow-lg shadow-rose-600/25 transition cursor-pointer">
                            Enviar Solicitud de Eliminación
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <footer class="text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} AF-Training · skecomponent.mx ·
            <a href="{{ route('privacy') }}" class="text-slate-400 hover:text-white underline">Política de Privacidad</a>
        </footer>
    </main>
</body>
</html>
