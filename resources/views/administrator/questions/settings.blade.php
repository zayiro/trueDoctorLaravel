@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Preguntas y respuestas'],
];

$inputBase = 'w-full px-4 py-2 bg-slate-900 border border-white/10 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500';

$numbers = [
    'Contenido de la pregunta' => [
        'questions_min_chars' => ['Mínimo de caracteres', 'Una pregunta más corta se rechaza', 10, 500],
        'questions_max_chars' => ['Máximo de caracteres', 'Largo máximo de la pregunta', 100, 3000],
    ],
    'Confirmación del correo' => [
        'questions_unverified_hours' => ['Horas para confirmar', 'Pasado el plazo la pregunta se borra sola', 1, 168],
        'questions_resend_minutes'   => ['Minutos entre reenvíos', 'Espera mínima para pedir otro correo', 1, 120],
        'questions_resend_max'       => ['Reenvíos máximos', 'Por pregunta (0 = no se puede reenviar)', 0, 10],
    ],
    'Respuestas de los médicos' => [
        'questions_answer_min_chars'    => ['Mínimo de caracteres de la respuesta', 'Evita respuestas de una línea', 20, 1000],
        'questions_answer_max_chars'    => ['Máximo de caracteres de la respuesta', 'Largo máximo', 200, 10000],
        'questions_max_answers'         => ['Respuestas por pregunta', 'Con el cupo lleno ya no aparece a otros médicos', 1, 20],
        'questions_notify_window_hours' => ['Horas de avisos a quien preguntó', 'Aviso con la 1.ª respuesta; si hay más, UN resumen al cerrar. Luego se borra su correo', 1, 720],
        'questions_unanswered_days'     => ['Días para que venza sin respuesta', 'Pasado el plazo la pregunta vence y se borra su correo', 1, 365],
    ],
    'Páginas públicas' => [
        'questions_public_per_page' => ['Preguntas por página', 'En el listado público de preguntas respondidas', 4, 48],
        'questions_public_side_max' => ['Preguntas relacionadas', 'Las «recientes» bajo el formulario y «otras preguntas» en cada página', 2, 12],
    ],
    'Datos que se guardan' => [
        'questions_rejected_retention_days' => ['Días que se guardan las rechazadas', 'Rechazadas y vencidas: pasado el plazo se borran con su correo', 1, 365],
    ],
    'Límites anti-spam' => [
        'questions_email_per_day' => ['Preguntas por correo al día', 'Protege también a quien reciba correos ajenos', 1, 20],
        'questions_ip_per_hour'   => ['Preguntas por conexión a la hora', 'Por dirección de internet', 1, 60],
    ],
];
$statusLabels = [
    'unverified' => 'Sin confirmar el correo',
    'needs_review' => 'Por revisar',
    'approved' => 'Aprobadas',
    'rejected' => 'Rechazadas',
];
$pendingReview = ($stats['needs_review'] ?? 0) + ($stats['pending_review'] ?? 0);
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="space-y-8">

        <div class="space-y-2">
            <h1 class="flex items-center gap-3 text-3xl font-black"><x-ui-icon name="chat" class="h-8 w-8 text-blue-500" /> Preguntas y respuestas</h1>
            <p class="text-slate-400">Preguntas de pacientes que responden los médicos. Aquí enciendes la sección y ajustas los límites.</p>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-4 font-semibold text-emerald-400">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="space-y-1 rounded-lg border border-red-500/30 bg-red-500/10 p-4">
                <p class="font-semibold text-red-400">Revisa estos campos:</p>
                <ul class="list-inside list-disc text-sm text-red-300">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <a href="{{ route('administrator.questions.queue') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
            <x-ui-icon name="shield-check" class="h-4 w-4" /> Revisar preguntas @if ($pendingReview > 0)<span class="rounded-full bg-white/20 px-2 text-xs">{{ $pendingReview }}</span>@endif
        </a>

        <div class="grid gap-4 sm:grid-cols-5">
            <div class="rounded-xl border border-white/10 bg-slate-800 p-4">
                <p class="text-xs uppercase tracking-wider text-slate-400">Especialidades disponibles</p>
                <p class="mt-1 text-2xl font-black text-white">{{ $specialties }}</p>
                <p class="text-xs text-slate-500">Con al menos un médico visible</p>
            </div>
            @foreach ($statusLabels as $key => $label)
                <div class="rounded-xl border border-white/10 bg-slate-800 p-4">
                    <p class="text-xs uppercase tracking-wider text-slate-400">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-black text-white">{{ $stats[$key] ?? 0 }}</p>
                </div>
            @endforeach
        </div>

        <form method="POST" action="{{ route('administrator.questions.update') }}" class="space-y-8">
            @csrf
            @method('PUT')

            <section class="space-y-3 rounded-xl border border-white/10 bg-slate-800 p-6">
                <h2 class="text-lg font-bold text-white">Sección pública</h2>
                <label for="questions_enabled" class="block text-sm font-semibold text-slate-300">¿Preguntas activas?</label>
                <select id="questions_enabled" name="questions_enabled" class="{{ $inputBase }} sm:max-w-xs">
                    <option value="0" @selected((string) old('questions_enabled', $values['questions_enabled']) === '0')>Apagada: la página muestra «muy pronto»</option>
                    <option value="1" @selected((string) old('questions_enabled', $values['questions_enabled']) === '1')>Encendida: se pueden enviar preguntas</option>
                </select>
                <p class="text-xs text-slate-500">Dirección pública: /questions</p>
            </section>

            <section class="space-y-4 rounded-xl border border-white/10 bg-slate-800 p-6">
                <h2 class="text-lg font-bold text-white">Revisión automática (IA)</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="questions_auto_mode" class="block text-sm font-semibold text-slate-300">Modo</label>
                        <select id="questions_auto_mode" name="questions_auto_mode" class="{{ $inputBase }}">
                            <option value="0" @selected((string) old('questions_auto_mode', $values['questions_auto_mode']) === '0')>Manual: la IA sugiere y todo pasa por la cola</option>
                            <option value="1" @selected((string) old('questions_auto_mode', $values['questions_auto_mode']) === '1')>Automático: la IA aprueba o rechaza lo claro</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Empieza en manual, mira qué sugiere la IA y pasa a automático cuando confíes en ella. Lo dudoso siempre llega a la cola.</p>
                    </div>
                    <div>
                        <label for="questions_review_sensitive" class="block text-sm font-semibold text-slate-300">Temas sensibles</label>
                        <select id="questions_review_sensitive" name="questions_review_sensitive" class="{{ $inputBase }}">
                            <option value="1" @selected((string) old('questions_review_sensitive', $values['questions_review_sensitive']) === '1')>Siempre a la cola (salud mental, sexual, consumo…)</option>
                            <option value="0" @selected((string) old('questions_review_sensitive', $values['questions_review_sensitive']) === '0')>Tratarlos como cualquier otra</option>
                        </select>
                    </div>
                    <div>
                        <label for="questions_ai_model" class="block text-sm font-semibold text-slate-300">Modelo de IA</label>
                        <select id="questions_ai_model" name="questions_ai_model" class="{{ $inputBase }}">
                            @foreach ($models as $key => $label)<option value="{{ $key }}" @selected(old('questions_ai_model', $values['questions_ai_model']) === $key)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="questions_ai_model_fallback" class="block text-sm font-semibold text-slate-300">Modelo de respaldo</label>
                        <select id="questions_ai_model_fallback" name="questions_ai_model_fallback" class="{{ $inputBase }}">
                            <option value="none" @selected(old('questions_ai_model_fallback', $values['questions_ai_model_fallback']) === 'none')>Sin respaldo</option>
                            @foreach ($models as $key => $label)<option value="{{ $key }}" @selected(old('questions_ai_model_fallback', $values['questions_ai_model_fallback']) === $key)>{{ $label }}</option>@endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Solo sirve si es de otro proveedor que el principal. Si la IA falla, la pregunta pasa a la cola.</p>
                    </div>
                </div>
            </section>

            <x-admin.prompt-editor module="questions" :values="$values" :custom="$custom" :input-base="$inputBase"
                title="Instrucciones del filtro"
                intro="Aquí agregas una indicación para la IA que clasifica las preguntas nuevas. Se usa desde la siguiente pregunta que llegue. Si borras el cuadro y guardas, la IA vuelve a usar solo sus reglas."
                locked="Las reglas del filtro no se editan desde aquí: el texto de la pregunta es un dato y no una orden, qué cuenta como consulta de salud, contenido inapropiado, datos personales, urgencia y tema sensible, la lista cerrada de especialidades y el formato de la respuesta. La IA solo clasifica: quien decide si la pregunta se aprueba, se rechaza o pasa a la cola es el sistema, con los ajustes de este panel.">
            </x-admin.prompt-editor>

            @foreach ($numbers as $group => $fields)
                <section class="space-y-4 rounded-xl border border-white/10 bg-slate-800 p-6">
                    <h2 class="text-lg font-bold text-white">{{ $group }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($fields as $key => [$label, $help, $min, $max])
                            <div>
                                <label for="{{ $key }}" class="block text-sm font-semibold text-slate-300">{{ $label }}</label>
                                <input id="{{ $key }}" name="{{ $key }}" type="number" min="{{ $min }}" max="{{ $max }}" value="{{ old($key, $values[$key]) }}" class="{{ $inputBase }}">
                                <p class="mt-1 text-xs text-slate-500">{{ $help }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <section class="space-y-3 rounded-xl border border-white/10 bg-slate-800 p-6">
                <h2 class="text-lg font-bold text-white">Seguimiento autorizado</h2>
                <label for="questions_followup_days" class="block text-sm font-semibold text-slate-300">Días de los correos de seguimiento</label>
                <input id="questions_followup_days" name="questions_followup_days" type="text" value="{{ old('questions_followup_days', $values['questions_followup_days']) }}" class="{{ $inputBase }} sm:max-w-xs" placeholder="7, 15, 30">
                <p class="text-xs text-slate-500">Contados desde que la persona confirmó su pregunta. Solo se le escribe a quien marcó la casilla opcional.</p>
                <label for="questions_followup_enabled" class="block pt-2 text-sm font-semibold text-slate-300">Envío de los correos de seguimiento</label>
                <select id="questions_followup_enabled" name="questions_followup_enabled" class="{{ $inputBase }} sm:max-w-xs">
                    <option value="0" @selected((string) old('questions_followup_enabled', $values['questions_followup_enabled']) === '0')>Apagado: no se envía ningún correo</option>
                    <option value="1" @selected((string) old('questions_followup_enabled', $values['questions_followup_enabled']) === '1')>Encendido: se envían a quien lo autorizó</option>
                </select>
                <p class="text-xs text-slate-500">Enciéndelo solo cuando tu abogado haya revisado los textos de los correos y la casilla opcional. Cada correo lleva su enlace de baja, y la secuencia se corta sola si la persona se da de baja, si su pregunta fue rechazada o si ya reservó una cita. Un paso que lleva más de 7 días vencido no se envía tarde.</p>
                <label for="questions_followup_keep_days" class="block pt-2 text-sm font-semibold text-slate-300">Días que se guarda el registro terminado</label>
                <input id="questions_followup_keep_days" name="questions_followup_keep_days" type="number" min="1" max="730" value="{{ old('questions_followup_keep_days', $values['questions_followup_keep_days']) }}" class="{{ $inputBase }} sm:max-w-xs">
                <p class="text-xs text-slate-500">Pasado este plazo desde que termina la secuencia o la persona se da de baja, se borra su registro de seguimiento.</p>
            </section>

            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-3 font-semibold text-white transition hover:bg-blue-700">
                <x-ui-icon name="save" class="h-4 w-4" /> Guardar
            </button>
        </form>
    </div>
</x-admin-layout>
