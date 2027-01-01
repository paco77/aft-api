<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Condiciones del Servicio — AF-Training</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen antialiased" style="font-family: 'Instrument Sans', system-ui, -apple-system, sans-serif;">

    <!-- Top Navbar -->
    <header class="sticky top-0 z-30 bg-slate-950/90 backdrop-blur-md border-b border-white/10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-4">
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
                    &larr; Inicio
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <article class="bg-slate-900/80 border border-white/10 rounded-3xl shadow-2xl overflow-hidden">

            <!-- Hero Header -->
            <div class="px-6 sm:px-10 py-8 sm:py-10 bg-gradient-to-br from-indigo-950/80 via-slate-900 to-slate-900 border-b border-white/10 space-y-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                    Documento Legal
                </span>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight">
                    Condiciones del Servicio — AF-Training
                </h1>
                <p class="text-sm text-slate-400 font-medium">
                    Última actualización: <strong class="text-slate-200">1 de enero de 2027</strong>
                </p>
                <p class="text-sm sm:text-base text-slate-300 leading-relaxed pt-2">
                    Al acceder y utilizar la aplicación <strong class="text-white">AF-Training</strong> (operada bajo el dominio <strong class="text-indigo-300">skecomponent.mx</strong>), aceptas los siguientes términos:
                </p>
            </div>

            <!-- Sections -->
            <div class="px-6 sm:px-10 py-8 sm:py-10 space-y-8 text-sm sm:text-base text-slate-300 leading-relaxed">

                <!-- 1 -->
                <section class="space-y-3">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">1</span>
                        <span>Uso del servicio</span>
                    </h2>
                    <p>
                        AF-Training ofrece herramientas de seguimiento físico y generación de recomendaciones de entrenamiento y nutrición personalizadas basadas en los datos que proporcionas. Te comprometes a utilizar la aplicación de forma lícita y a mantener la confidencialidad de tus credenciales de acceso.
                    </p>
                </section>

                <!-- 2 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-amber-500/20 text-amber-300 border border-amber-400/30 text-xs font-black flex items-center justify-center shrink-0">2</span>
                        <span>Aviso de salud y descargo de responsabilidad</span>
                    </h2>
                    <div class="rounded-2xl bg-amber-500/10 border border-amber-400/25 p-4 text-amber-100/95">
                        El contenido, rutinas y planes alimenticios generados por AF-Training (incluyendo los asistidos por inteligencia artificial) tienen fines exclusivamente informativos y de acondicionamiento físico. <strong>No constituyen diagnóstico, tratamiento ni asesoría médica profesional.</strong> Consulta a un médico o profesional de la salud antes de iniciar cualquier programa de ejercicio o dieta.
                    </div>
                </section>

                <!-- 3 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">3</span>
                        <span>Cuentas y eliminación</span>
                    </h2>
                    <p>
                        Eres responsable de la exactitud de los datos ingresados en tu cuenta. Puedes eliminar tu cuenta en cualquier momento desde la aplicación o en
                        <a href="{{ route('account-deletion.show') }}" class="text-indigo-300 hover:text-indigo-200 underline font-semibold">https://aftraining.skecomponent.mx/eliminar-cuenta</a>.
                    </p>
                </section>

                <!-- 4 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">4</span>
                        <span>Propiedad intelectual y modificaciones</span>
                    </h2>
                    <p>
                        El diseño, software y marca AF-Training pertenecen a sus operadores. Nos reservamos el derecho de actualizar estos términos o modificar las funciones de la aplicación cuando sea necesario.
                    </p>
                </section>

                <!-- 5 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">5</span>
                        <span>Contacto</span>
                    </h2>
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-4 sm:p-5 text-sm">
                        Para cualquier duda o soporte técnico, escríbenos a
                        <a href="mailto:eduardocodgo@gmail.com" class="text-indigo-300 hover:text-indigo-200 font-bold underline">eduardocodgo@gmail.com</a>.
                    </div>
                </section>
            </div>
        </article>

        <footer class="text-center text-xs text-slate-500 mt-8 space-x-2">
            <span>&copy; {{ date('Y') }} AF-Training · skecomponent.mx</span>
            <span>·</span>
            <a href="{{ route('privacy') }}" class="text-slate-400 hover:text-white underline">Privacidad</a>
            <span>·</span>
            <a href="{{ route('account-deletion.show') }}" class="text-slate-400 hover:text-white underline">Eliminar cuenta</a>
        </footer>
    </main>
</body>
</html>
