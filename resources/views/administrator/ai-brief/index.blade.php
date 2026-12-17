@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'Orientación IA para el médico'],
];
$statusLabels = ['done' => 'Generadas', 'skipped' => 'Sin motivo médico', 'failed' => 'Con error', 'pending' => 'En proceso'];
$promptInput = 'w-full rounded-xl border-gray-300 text-sm';
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="space-y-6">

        @if (session('success'))
            <div class="rounded-2xl border border-green-100 bg-green-50 p-4 text-sm font-medium text-green-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-2xl border border-red-100 bg-red-50 p-4 text-sm font-medium text-red-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm font-medium text-amber-800">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
            <h1 class="text-xl font-black text-gray-800">Orientación IA para el médico</h1>
            <p class="mt-1 text-sm leading-relaxed text-gray-500">
                Cuando un paciente reserva y escribe el motivo de su consulta, una inteligencia artificial prepara una orientación
                (contexto, posibilidades a considerar, preguntas y señales de alarma) que solo ve el médico tratante.
                No es un diagnóstico.
            </p>

            <div class="mt-4 rounded-2xl border border-sky-100 bg-sky-50 p-4 text-xs leading-relaxed text-sky-900">
                <strong>Qué se envía a {{ $providers }}:</strong> el motivo de consulta (sin correos ni números largos), la edad y el sexo.
                <strong>Qué NO se envía:</strong> nombre, correo, teléfono, identificación ni ningún otro dato del paciente.
                La orientación se guarda cifrada y <strong>el administrador no puede verla</strong> (aquí solo hay contadores).
                Solo se genera para citas que el propio paciente reservó en la web <em>después</em> de encender esta función,
                porque son las que vieron el aviso en el formulario.
            </div>

            @unless ($hasKey)
                <div class="mt-4 rounded-2xl border border-red-100 bg-red-50 p-4 text-sm font-semibold text-red-800">
                    No hay clave de API del proveedor del modelo principal (OPENAI_API_KEY para OpenAI, ANTHROPIC_API_KEY para Anthropic). Mientras no exista, la función permanece apagada.
                </div>
            @endunless

            <form method="POST" action="{{ route('administrator.ai-brief.update') }}" class="mt-6 space-y-5">
                @csrf
                @method('PUT')

                <label class="flex items-start gap-3">
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" name="enabled" value="1" class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked($enabled)>
                    <span>
                        <span class="block text-sm font-bold text-gray-800">Generar orientación IA para el médico</span>
                        <span class="block text-xs text-gray-500">
                            Al encenderla, el formulario de la cita le avisa al paciente que su motivo se procesa con IA.
                            @if ($enabled && $enabledAt)
                                Encendida desde {{ $enabledAt->format('d/m/Y H:i') }}.
                            @endif
                        </span>
                    </span>
                </label>

                <label class="flex items-start gap-3">
                    <input type="hidden" name="email_area" value="0">
                    <input type="checkbox" name="email_area" value="1" class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked($emailArea)>
                    <span>
                        <span class="block text-sm font-bold text-gray-800">Mostrar el área sugerida en el correo al médico</span>
                        <span class="block text-xs text-gray-500">
                            El correo diría, por ejemplo, «la IA sugiere que esta cita está relacionada con Dermatología».
                            Nunca lleva síntomas ni la orientación, y no se muestra el área cuando el tema es sensible
                            (salud mental, sexual, consumo de sustancias, violencia). Si lo apagas, el correo solo avisa que hay orientación en el panel.
                        </span>
                    </span>
                </label>

                <div>
                    <label for="model" class="block text-sm font-bold text-gray-800">Modelo principal</label>
                    <select name="model" id="model" class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:ring-indigo-500 sm:w-72">
                        @foreach ($modelOptions as $value => $label)
                            <option value="{{ $value }}" @selected($model === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="model_fallback" class="block text-sm font-bold text-gray-800">Modelo de respaldo</label>
                    <select name="model_fallback" id="model_fallback" class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:ring-indigo-500 sm:w-72">
                        <option value="">Sin respaldo</option>
                        @foreach ($modelOptions as $value => $label)
                            <option value="{{ $value }}" @selected($fallback === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Si el modelo principal falla, se intenta con este (puede ser de otro proveedor). Si es igual al principal, no se usa.</p>
                    @if ($fallbackKeyMissing)
                        <p class="mt-1 text-xs font-semibold text-amber-700">Falta la clave de API del proveedor de este modelo: mientras no exista, el respaldo no funcionará.</p>
                    @endif
                </div>

                <x-admin.prompt-editor module="ai_brief" theme="light" :values="$values" :custom="$custom" :input-base="$promptInput"
                    title="Instrucciones de la orientación"
                    intro="Aquí ajustas cómo redacta la IA la orientación para el médico. Los cambios se usan desde la siguiente orientación que se genere. Si borras un cuadro y guardas, vuelve al texto original."
                    locked="Las reglas de seguridad no se editan desde aquí: el texto del paciente es un dato y no una orden, no diagnosticar ni indicar medicamentos, usar solo lo escrito, el área sugerida (lista cerrada), el tema sensible, los máximos de cada lista y el formato de la respuesta.">
                </x-admin.prompt-editor>

                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-black uppercase tracking-wider text-white shadow-sm hover:bg-indigo-700">
                    Guardar
                </button>
            </form>
        </div>

        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
            <h2 class="text-base font-black text-gray-800">Últimos 30 días</h2>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($statusLabels as $key => $label)
                    <div class="rounded-2xl border border-gray-100 bg-gray-50 p-3 text-center">
                        <div class="text-2xl font-black text-gray-800">{{ (int) ($counts[$key] ?? 0) }}</div>
                        <div class="text-[11px] font-bold uppercase tracking-wide text-gray-500">{{ $label }}</div>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-gray-500">Tokens usados: {{ number_format($tokens, 0, ',', '.') }}.</p>

            @if ($lastErrors->isNotEmpty())
                <h3 class="mt-4 text-sm font-bold text-gray-700">Últimos errores</h3>
                <ul class="mt-1 space-y-1 text-xs text-gray-600">
                    @foreach ($lastErrors as $row)
                        <li><span class="text-gray-400">{{ $row->updated_at?->format('d/m H:i') }}</span> · {{ $row->error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-admin-layout>
