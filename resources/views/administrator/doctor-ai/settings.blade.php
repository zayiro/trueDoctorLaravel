@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Chat IA médicos'],
];

$inputBase = 'w-full px-3 py-2 bg-slate-800 border border-white/10 rounded text-white text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500';

$limits = [
    'doctor_ai_max_messages_free' => ['Preguntas por cita — plan gratuito', 'Cada cita arranca en cero', 1, 100],
    'doctor_ai_max_messages_paid' => ['Preguntas por cita — plan de pago', 'Plan del médico o de su clínica', 1, 300],
    'doctor_ai_max_chars' => ['Caracteres por pregunta', 'Largo máximo de cada pregunta', 100, 2000],
    'doctor_ai_max_reply_words' => ['Palabras por respuesta', 'Largo aproximado de cada respuesta', 50, 600],
    'doctor_ai_offtopic_limit' => ['Preguntas fuera de tema', 'Cuántas antes del aviso firme', 1, 10],
    'doctor_ai_daily_cap' => ['Tope diario por médico', 'Freno contra abuso. 0 = sin tope', 0, 5000],
    'doctor_ai_purge_minutes' => ['Minutos para borrar el chat', 'Después de la hora de fin de la cita', 0, 240],
];

$modelRoles = [
    'doctor_ai_model' => ['Modelo principal', 'Responde al médico durante la cita'],
    'doctor_ai_model_fallback' => ['Modelo de respaldo', 'Si el primero falla; conviene que sea de otro proveedor'],
];

$statLabels = [
    'chats' => 'Citas con chat (30 días)',
    'questions' => 'Preguntas (30 días)',
    'offtopic' => 'Fuera de tema (30 días)',
    'today' => 'Preguntas hoy',
    'free' => 'Citas plan gratuito',
    'paid' => 'Citas plan de pago',
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="space-y-8">

        <div class="space-y-2">
            <h1 class="text-3xl font-black">🩺 Chat IA médicos</h1>
            <p class="text-slate-400">Asistente clínico que el médico puede abrir durante su cita (entre la hora de inicio y la de fin). Es independiente del Chat de Salud del paciente.</p>
        </div>

        @if ($errors->any())
            <div class="bg-red-500/10 border border-red-500/30 rounded-lg p-4 space-y-2">
                <p class="text-red-400 font-semibold">❌ Errores en la validación:</p>
                <ul class="text-red-300 text-sm space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>• {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('success'))
            <div class="bg-green-500/10 border border-green-500/30 rounded-lg p-4">
                <p class="text-green-400 font-semibold">{{ session('success') }}</p>
            </div>
        @endif

        <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
            @foreach ($statLabels as $key => $label)
                <div class="bg-slate-950 border border-white/10 rounded-xl p-4">
                    <p class="text-2xl font-black text-white">{{ number_format((int) ($stats[$key] ?? 0), 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-400">{{ $label }}</p>
                </div>
            @endforeach
        </div>
        <p class="text-xs text-slate-500">Tokens (30 días): {{ number_format((int) $stats['tokens_in'], 0, ',', '.') }} de entrada · {{ number_format((int) $stats['tokens_out'], 0, ',', '.') }} de salida. Por privacidad aquí nunca se muestra el contenido de las preguntas ni de las respuestas.</p>

        <form action="{{ route('administrator.doctor-ai.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="bg-slate-950 border border-white/10 rounded-2xl p-6 space-y-4">
                <h2 class="text-xl font-bold text-white">Encendido</h2>
                <p class="text-slate-400 text-sm">Apagado: ningún médico ve el asistente. Encendido: aparece en la cita, solo para el médico de esa cita y solo durante su horario.</p>
                <div class="space-y-2 md:w-1/2">
                    <label for="doctor_ai_enabled" class="text-sm font-bold text-white">Estado</label>
                    <select id="doctor_ai_enabled" name="doctor_ai_enabled" class="{{ $inputBase }}">
                        <option value="0" @selected((string) old('doctor_ai_enabled', $values['doctor_ai_enabled']) === '0')>⏸️ Apagado</option>
                        <option value="1" @selected((string) old('doctor_ai_enabled', $values['doctor_ai_enabled']) === '1')>✅ Encendido</option>
                    </select>
                </div>
                <div class="space-y-2 md:w-1/2">
                    <label for="doctor_ai_send_specialty" class="text-sm font-bold text-white">Enviar la especialidad del médico a la IA</label>
                    <select id="doctor_ai_send_specialty" name="doctor_ai_send_specialty" class="{{ $inputBase }}">
                        <option value="1" @selected((string) old('doctor_ai_send_specialty', $values['doctor_ai_send_specialty']) === '1')>Sí (respuestas más afinadas)</option>
                        <option value="0" @selected((string) old('doctor_ai_send_specialty', $values['doctor_ai_send_specialty']) === '0')>No</option>
                    </select>
                </div>
            </div>

            <div class="bg-slate-950 border border-white/10 rounded-2xl p-6 space-y-4">
                <h2 class="text-xl font-bold text-white">Límites</h2>
                <div class="grid md:grid-cols-2 gap-4">
                    @foreach ($limits as $key => [$label, $hint, $min, $max])
                        <div class="space-y-1">
                            <label for="{{ $key }}" class="text-sm font-bold text-white">{{ $label }}</label>
                            <input id="{{ $key }}" type="number" name="{{ $key }}" min="{{ $min }}" max="{{ $max }}" value="{{ old($key, $values[$key]) }}" class="{{ $inputBase }}">
                            <p class="text-xs text-slate-500">{{ $hint }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-slate-950 border border-white/10 rounded-2xl p-6 space-y-4">
                <h2 class="text-xl font-bold text-white">Modelos de IA</h2>
                <div class="grid md:grid-cols-2 gap-4">
                    @foreach ($modelRoles as $key => [$label, $hint])
                        <div class="space-y-1">
                            <label for="{{ $key }}" class="text-sm font-bold text-white">{{ $label }}</label>
                            <select id="{{ $key }}" name="{{ $key }}" class="{{ $inputBase }}">
                                @foreach ($models as $id => $modelName)
                                    <option value="{{ $id }}" @selected((string) old($key, $values[$key]) === (string) $id)>{{ $modelName }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-slate-500">{{ $hint }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <x-admin.prompt-editor module="doctor_ai" :values="$values" :custom="$custom" :input-base="$inputBase"
                title="Instrucciones del asistente"
                intro="Aquí ajustas cómo responde el asistente clínico al médico. Los cambios se usan desde la siguiente pregunta de cualquier cita. Si borras un cuadro y guardas, el asistente vuelve al texto original."
                locked="Las reglas fijas no se editan desde aquí: solo medicina clínica, no usar datos que identifiquen al paciente, temas fuera de ámbito, contexto regional, especialidad del médico y el formato de la respuesta.">
            </x-admin.prompt-editor>

            <button type="submit" class="px-6 py-3 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold">Guardar</button>
        </form>
    </div>
</x-admin-layout>
