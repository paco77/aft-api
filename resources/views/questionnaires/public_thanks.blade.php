<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Respuestas Enviadas | AFTraining</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-200 p-8 text-center space-y-4">
        <div class="w-16 h-16 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
            <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
            </svg>
        </div>
        <h1 class="text-2xl font-extrabold text-slate-900">¡Respuestas enviadas!</h1>
        <p class="text-sm text-slate-600">
            Gracias <strong>{{ $client->name }}</strong>. Tu cuestionario <strong>"{{ $questionnaire->title }}"</strong> fue guardado correctamente y ya está disponible para tu coach
            @if($questionnaire->coach)
                <strong>{{ $questionnaire->coach->name }}</strong>
            @endif.
        </p>
        <p class="text-xs text-slate-400 pt-2">Ya puedes cerrar esta ventana.</p>
    </div>
</body>
</html>
