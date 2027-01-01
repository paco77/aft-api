<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Política de Privacidad — AF-Training</title>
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
            <a href="{{ route('landing.home') }}"
                class="text-xs sm:text-sm font-semibold text-slate-300 hover:text-white px-3.5 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 transition">
                &larr; Volver al inicio
            </a>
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
                    Política de Privacidad de AF-Training
                </h1>
                <p class="text-sm text-slate-400 font-medium">
                    Última actualización: <strong class="text-slate-200">1 de enero de 2027</strong>
                </p>
                <p class="text-sm sm:text-base text-slate-300 leading-relaxed pt-2">
                    En <strong class="text-white">AF-Training</strong> (operada bajo el dominio <strong class="text-indigo-300">skecomponent.mx</strong>), valoramos y protegemos la privacidad de nuestros usuarios. Esta Política de Privacidad describe qué datos recopilamos, cómo los utilizamos, con qué terceros los compartimos y cómo puedes solicitar su eliminación al utilizar nuestra aplicación móvil AF-Training.
                </p>
            </div>

            <!-- Sections -->
            <div class="px-6 sm:px-10 py-8 sm:py-10 space-y-8 text-sm sm:text-base text-slate-300 leading-relaxed">

                <!-- 1 -->
                <section class="space-y-3">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">1</span>
                        <span>Información que recopilamos</span>
                    </h2>
                    <p>Para generar planes de entrenamiento y nutrición personalizados, la aplicación puede recopilar y procesar los siguientes datos:</p>
                    <ul class="space-y-2 pl-4 list-disc marker:text-indigo-400">
                        <li><strong class="text-white">Datos de cuenta y contacto:</strong> Nombre, correo electrónico y contraseña (almacenada de forma cifrada).</li>
                        <li><strong class="text-white">Datos físicos y biométricos:</strong> Edad, peso, estatura, nivel de actividad física, objetivos y registros de progreso corporal.</li>
                        <li><strong class="text-white">Imágenes y fotografías:</strong> Fotografías que decides subir o capturar dentro de la app para el análisis físico o de seguimiento de progreso.</li>
                        <li><strong class="text-white">Datos técnicos del dispositivo:</strong> Información básica de diagnóstico y fallos para mejorar la estabilidad de la aplicación.</li>
                    </ul>
                </section>

                <!-- 2 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">2</span>
                        <span>Uso de la información</span>
                    </h2>
                    <p>Utilizamos los datos recopilados únicamente para:</p>
                    <ul class="space-y-2 pl-4 list-disc marker:text-indigo-400">
                        <li>Crear y ajustar tus rutinas de entrenamiento y planes de alimentación personalizados.</li>
                        <li>Mostrar tu historial de evolución y métricas de progreso dentro de la aplicación.</li>
                        <li>Administrar tu cuenta, brindarte soporte técnico y garantizar la seguridad del servicio.</li>
                        <li><strong class="text-emerald-300">No vendemos ni comercializamos tus datos personales con terceros con fines publicitarios.</strong></li>
                    </ul>
                </section>

                <!-- 3 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">3</span>
                        <span>Compartición de datos con terceros</span>
                    </h2>
                    <p>Para el funcionamiento técnico de AF-Training, ciertos datos pueden procesarse a través de proveedores de servicios que cumplen con estándares de seguridad y confidencialidad:</p>
                    <ul class="space-y-2 pl-4 list-disc marker:text-indigo-400">
                        <li><strong class="text-white">Servicios de Inteligencia Artificial (Google Gemini API):</strong> Los datos físicos y las imágenes que envías para análisis se procesan de manera segura con el único fin de generar tus recomendaciones de entrenamiento y nutrición.</li>
                        <li><strong class="text-white">Almacenamiento e infraestructura en la nube:</strong> Servicios de servidores y bases de datos utilizados para alojar de forma segura tu cuenta y archivos.</li>
                    </ul>
                </section>

                <!-- 4 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">4</span>
                        <span>Retención y eliminación de cuenta y datos</span>
                    </h2>
                    <p>Conservamos tus datos mientras tu cuenta permanezca activa. Puedes solicitar la eliminación permanente de tu cuenta y de toda tu información personal en cualquier momento mediante dos vías:</p>
                    <ul class="space-y-2 pl-4 list-disc marker:text-indigo-400">
                        <li><strong class="text-white">Dentro de la app:</strong> Desde la sección de configuración de tu perfil (opción <em>Eliminar cuenta</em>).</li>
                        <li><strong class="text-white">Vía web / correo electrónico:</strong> Completando el <a href="{{ route('account-deletion.show') }}" class="text-indigo-300 hover:text-indigo-200 underline font-semibold">formulario de solicitud de eliminación de cuenta</a> o enviando una solicitud a <a href="mailto:eduardocodgo@gmail.com" class="text-indigo-300 hover:text-indigo-200 underline font-semibold">eduardocodgo@gmail.com</a> indicando el correo asociado a tu cuenta. Tu solicitud será procesada y tus datos serán eliminados en un plazo máximo de <strong class="text-white">30 días</strong>.</li>
                    </ul>
                </section>

                <!-- 5 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">5</span>
                        <span>Seguridad</span>
                    </h2>
                    <p>Implementamos medidas técnicas de seguridad, incluyendo transmisión cifrada mediante protocolo HTTPS/SSL, para proteger tu información contra accesos no autorizados, pérdida o alteración.</p>
                </section>

                <!-- 6 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">6</span>
                        <span>Privacidad de menores</span>
                    </h2>
                    <p>AF-Training no está dirigida a menores de 13 años y no recopilamos intencionalmente información personal de menores de dicha edad.</p>
                </section>

                <!-- 7 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">7</span>
                        <span>Cambios en esta política</span>
                    </h2>
                    <p>Podemos actualizar esta Política de Privacidad ocasionalmente. Cualquier modificación será publicada en esta misma URL indicando la fecha de última actualización.</p>
                </section>

                <!-- 8 -->
                <section class="space-y-3 pt-6 border-t border-white/10">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600/25 text-indigo-300 border border-indigo-500/30 text-xs font-black flex items-center justify-center shrink-0">8</span>
                        <span>Contacto</span>
                    </h2>
                    <p>Si tienes dudas sobre esta Política de Privacidad o el tratamiento de tus datos, puedes contactarnos en:</p>
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-4 sm:p-5 space-y-2 text-sm">
                        <p>
                            <span class="text-slate-400">Correo electrónico:</span>
                            <a href="mailto:eduardocodgo@gmail.com" class="text-indigo-300 hover:text-indigo-200 font-bold underline ml-1">eduardocodgo@gmail.com</a>
                        </p>
                        <p>
                            <span class="text-slate-400">Sitio web:</span>
                            <a href="https://aftraining.skecomponent.mx" target="_blank" rel="noopener noreferrer" class="text-indigo-300 hover:text-indigo-200 font-bold underline ml-1">https://aftraining.skecomponent.mx</a>
                        </p>
                    </div>
                </section>
            </div>
        </article>

        <footer class="text-center text-xs text-slate-500 mt-8">
            &copy; {{ date('Y') }} AF-Training · skecomponent.mx. Todos los derechos reservados.
        </footer>
    </main>
</body>
</html>
