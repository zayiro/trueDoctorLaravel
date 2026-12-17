@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'Perfil clínico del paciente'],
];
$sum = array_sum(array_column($weights, 'value'));
$promptInput = 'w-full rounded-xl border-gray-300 text-sm';
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="max-w-3xl space-y-6">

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
            <h1 class="text-xl font-black text-gray-800">Perfil clínico del paciente</h1>
            <p class="mt-1 text-sm leading-relaxed text-gray-500">
                El puntaje (0-100) mide qué tan completa está la información clínica del paciente. Cada sección vale los puntos que definas aquí;
                el puntaje final es la proporción obtenida sobre la suma de pesos, así que no necesitan sumar 100.
                Una sección con peso 0 se ignora. Cuando el paciente declara «no tengo ninguna», la sección cuenta como completa.
            </p>

            <form method="POST" action="{{ route('administrator.patient-profile.update') }}" class="mt-6 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="threshold" class="block text-sm font-bold text-gray-800">Umbral de perfil suficiente (%)</label>
                    <input type="number" min="1" max="100" name="threshold" id="threshold" value="{{ old('threshold', $threshold) }}" class="mt-1 w-32 rounded-xl border-gray-300 text-sm focus:ring-indigo-500">
                    <p class="mt-1 text-xs text-gray-500">Desde este puntaje se considera que hay información suficiente para el análisis con IA (fase siguiente).</p>
                </div>

                <div>
                    <div class="text-sm font-bold text-gray-800">Peso de cada sección (puntos)</div>
                    <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($weights as $key => $w)
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-gray-50 p-3">
                                <label for="w_{{ $key }}" class="text-sm font-semibold text-gray-700">{{ $w['label'] }}</label>
                                <input type="number" min="0" max="100" name="weights[{{ $key }}]" id="w_{{ $key }}" value="{{ old('weights.' . $key, $w['value']) }}" class="w-20 rounded-xl border-gray-300 text-sm focus:ring-indigo-500">
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-gray-500">Suma actual de pesos: <strong>{{ $sum }}</strong>. De fábrica: 15 / 15 / 10 / 15 / 15 / 10 / 15 / 5.</p>
                </div>


                <div class="rounded-2xl border border-gray-100 p-4">
                    <div class="text-sm font-black text-gray-800">Recordatorios por correo</div>
                    <p class="mt-1 text-xs text-gray-500">
                        Un correo invita al paciente a completar su perfil. Se detiene al llegar a la meta, respeta el enlace de baja y se envía por la cola.
                        Antes de encender: en el servidor corre <code>php artisan patients:profile-reminders --dry-run</code> para ver a cuántos les llegaría.
                    </p>

                    <label class="mt-3 flex items-start gap-3">
                        <input type="hidden" name="reminders_enabled" value="0">
                        <input type="checkbox" name="reminders_enabled" value="1" class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked(old('reminders_enabled', $reminders['enabled']))>
                        <span>
                            <span class="block text-sm font-bold text-gray-800">Enviar recordatorios (todos los días a las 10:00, hora de Bogotá)</span>
                            <span class="block text-xs text-gray-500">Apagado de fábrica. Cuida el límite de correos de tu proveedor: abajo defines cuántos salen por día.</span>
                        </span>
                    </label>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ([
                            ['reminders_per_month', 'Máximo por mes', $reminders['per_month'], 1, 8],
                            ['reminders_min_days', 'Días mínimos entre recordatorios', $reminders['min_days'], 1, 60],
                            ['reminders_first_after', 'Días tras el registro para el primero', $reminders['first_after'], 0, 60],
                            ['reminders_max_total', 'Máximo en total por paciente (0 = sin tope)', $reminders['max_total'], 0, 100],
                            ['reminders_stop', 'Dejar de recordar al llegar a (%)', $reminders['stop'], 50, 100],
                            ['reminders_per_run', 'Máximo de correos por día', $reminders['per_run'], 1, 1000],
                        ] as [$name, $label, $val, $min, $max])
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-gray-50 p-3">
                                <label for="{{ $name }}" class="text-sm font-semibold text-gray-700">{{ $label }}</label>
                                <input type="number" min="{{ $min }}" max="{{ $max }}" name="{{ $name }}" id="{{ $name }}" value="{{ old($name, $val) }}" class="w-24 rounded-xl border-gray-300 text-sm focus:ring-indigo-500">
                            </div>
                        @endforeach
                    </div>

                    <label class="mt-4 flex items-start gap-3">
                        <input type="hidden" name="pre_enabled" value="0">
                        <input type="checkbox" name="pre_enabled" value="1" class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked(old('pre_enabled', $reminders['pre_enabled']))>
                        <span>
                            <span class="block text-sm font-bold text-gray-800">Recordatorio especial antes de la cita</span>
                            <span class="block text-xs text-gray-500">Una sola vez por cita confirmada, si el perfil del paciente no llega a la meta. No cuenta en el máximo por mes.</span>
                        </span>
                    </label>
                    <div class="mt-2 flex items-center gap-3">
                        <label for="pre_hours" class="text-sm font-semibold text-gray-700">Horas antes de la cita</label>
                        <input type="number" min="1" max="168" name="pre_hours" id="pre_hours" value="{{ old('pre_hours', $reminders['pre_hours']) }}" class="w-24 rounded-xl border-gray-300 text-sm focus:ring-indigo-500">
                    </div>

                    <p class="mt-3 text-xs text-gray-500">
                        Últimos 30 días: <strong>{{ $stats['periodic'] }}</strong> periódicos y <strong>{{ $stats['pre'] }}</strong> antes de cita.
                        Pacientes que pidieron la baja: <strong>{{ $stats['unsubscribed'] }}</strong> de {{ $stats['patients'] }}.
                    </p>
                </div>

                <div class="rounded-2xl border border-gray-100 p-4">
                    <div class="text-sm font-black text-gray-800">Informe clínico con IA</div>
                    <p class="mt-1 text-xs text-gray-500">
                        El paciente lo acepta desde «Mi informe con IA». Se genera en la cola y se regenera solo cuando cambian sus datos clínicos.
                        El costo sale de la tabla <code>ai_rates</code> (tarifas estimadas: verifícalas con tu plan). Para ver a cuántos les tocaría hoy: <code>php artisan patients:ai-reports --dry-run</code>.
                    </p>

                    <label class="mt-3 flex items-start gap-3">
                        <input type="hidden" name="report_enabled" value="0">
                        <input type="checkbox" name="report_enabled" value="1" class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked(old('report_enabled', $report['enabled']))>
                        <span>
                            <span class="block text-sm font-bold text-gray-800">Generar informes (interruptor general)</span>
                            <span class="block text-xs text-gray-500">Apagado: no se genera ninguno nuevo; los que ya existen se conservan. Úsalo como freno de emergencia si el costo se dispara.</span>
                        </span>
                    </label>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ([
                            ['report_model_primary', 'Modelo principal', $report['primary'], $report['lab_primary']],
                            ['report_model_fallback', 'Modelo de respaldo', $report['fallback'], $report['lab_fallback']],
                        ] as [$name, $label, $val, $labModel])
                            <div class="rounded-2xl border border-gray-100 bg-gray-50 p-3">
                                <label for="{{ $name }}" class="text-sm font-semibold text-gray-700">{{ $label }}</label>
                                <select name="{{ $name }}" id="{{ $name }}" class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:ring-indigo-500">
                                    <option value="">Igual que el de laboratorio (ahora: {{ $report['options'][$labModel] ?? $labModel }})</option>
                                    @foreach ($report['options'] as $id => $optLabel)
                                        <option value="{{ $id }}" @selected(old($name, $val) === $id)>{{ $optLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-gray-500">
                        Solo aparecen modelos que leen imágenes, porque el informe también leerá los exámenes subidos.
                        Si el principal falla se usa el de respaldo: elige proveedores distintos (OpenAI y Claude) para que el respaldo sirva.
                        Hoy se usa: principal <strong>{{ $report['options'][$report['now_primary']] ?? $report['now_primary'] }}</strong>, respaldo <strong>{{ $report['options'][$report['now_fallback']] ?? $report['now_fallback'] }}</strong>.
                    </p>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ([
                            ['report_min_days', 'Días mínimos entre un informe y el siguiente', $report['min_days'], 0, 365],
                            ['report_refresh_hours', 'Horas entre «Actualizar ahora» del paciente', $report['refresh_hours'], 0, 720],
                            ['report_per_run', 'Máximo de informes por corrida diaria', $report['per_run'], 1, 5000],
                            ['report_keep', 'Versiones que se guardan por paciente', $report['keep'], 1, 20],
                            ['report_max_histories', 'Consultas firmadas que lee el informe', $report['max_histories'], 1, 50],
                            ['report_files_max', 'Archivos que el paciente puede incluir en su informe', $report['files_max'], 1, 20],
                            ['report_files_images', 'Páginas que se leen como máximo de cada archivo', $report['files_images'], 1, 40],
                        ] as [$name, $label, $val, $min, $max])
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-gray-50 p-3">
                                <label for="{{ $name }}" class="text-sm font-semibold text-gray-700">{{ $label }}</label>
                                <input type="number" min="{{ $min }}" max="{{ $max }}" name="{{ $name }}" id="{{ $name }}" value="{{ old($name, $val) }}" class="w-24 rounded-xl border-gray-300 text-sm focus:ring-indigo-500">
                            </div>
                        @endforeach
                    </div>

                    <p class="mt-3 text-xs text-gray-500">
                        Pacientes que aceptaron: <strong>{{ $report['accepted'] }}</strong> · con informe guardado: <strong>{{ $report['stored'] }}</strong>.
                        Permiso de archivos: <strong>{{ $report['files_accepted'] }}</strong> pacientes · archivos leídos en 30 días: <strong>{{ $report['files_read'] }}</strong> (el costo de leerlos no se mide por separado).
                        Últimos {{ $report['usage']['days'] }} días: <strong>{{ $report['usage']['count'] }}</strong> informes generados,
                        costo total <strong>US$ {{ number_format($report['usage']['cost'], 4) }}</strong>
                        (promedio US$ {{ number_format($report['usage']['avg'], 4) }} por informe).
                    </p>
                    @if (count($report['usage']['by_model']) > 0)
                        <ul class="mt-1 list-disc pl-5 text-xs text-gray-500">
                            @foreach ($report['usage']['by_model'] as $m)
                                <li>{{ $report['options'][$m['model']] ?? $m['model'] }}: {{ $m['n'] }} informes · US$ {{ number_format($m['cost'], 4) }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <x-admin.prompt-editor module="patient_report" theme="light" :values="$values" :custom="$custom" :input-base="$promptInput"
                    title="Instrucciones del informe"
                    intro="Aquí ajustas cómo redacta la IA el resumen del informe clínico. Los cambios se usan desde el siguiente informe que se genere: los informes ya guardados no se rehacen solos. Si borras un cuadro y guardas, vuelve al texto original."
                    locked="Las reglas de seguridad no se editan desde aquí: los datos del paciente son datos y no órdenes, usar solo lo que está en ellos, no diagnosticar ni recetar ni cambiar dosis, qué entra en las alertas y en cada lista, el tratamiento de los archivos adjuntos (leídos por IA y no validados por un médico), los máximos de cada lista y el formato de la respuesta.">
                </x-admin.prompt-editor>

                <label class="flex items-start gap-3">
                    <input type="hidden" name="ai_announced" value="0">
                    <input type="checkbox" name="ai_announced" value="1" class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked(old('ai_announced', $aiAnnounced))>
                    <span>
                        <span class="block text-sm font-bold text-gray-800">Anunciar el informe con IA al paciente</span>
                        <span class="block text-xs text-gray-500">
                            Enciéndelo cuando quieras lanzar el informe: muestra la tarjeta y el menú «Mi informe con IA» al paciente y lo menciona en el correo de bienvenida y en los recordatorios. Apagado, nada de eso aparece.
                        </span>
                    </span>
                </label>

                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-black uppercase tracking-wider text-white shadow-sm hover:bg-indigo-700">
                    Guardar
                </button>
            </form>
        </div>
    </div>
</x-admin-layout>
