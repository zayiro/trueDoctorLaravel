@php
$breadcrumbs = [
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Editar Configuración',
    ]
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="max-w-7xl mx-auto py-8 px-4" x-data="{ acceptsPayments: {{ $settings->accepts_online_payments ? 'true' : 'false' }}, allowCancellation: {{ $settings->allow_patient_cancellation ? 'true' : 'false' }}, allowRescheduling: {{ $settings->allow_patient_rescheduling ? 'true' : 'false' }}, emailNotifications: {{ ($settings->email_notifications ?? true) ? 'true' : 'false' }}, attendsHolidays: {{ $settings->attends_holidays ? 'true' : 'false' }} }">
        @if (session('success'))
            <div id="alert-success" class="flex items-center p-4 mb-4 text-green-800 rounded-2xl bg-green-50 border border-green-100 shadow-sm transition-opacity duration-500" role="alert">
                <svg class="flex-shrink-0 w-4 h-4" aria-hidden="true" xmlns="http://w3.org" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5Zm3.707 8.207-4 4a1 1 0 0 1-1.414 0l-2-2a1 1 0 0 1 1.414-1.414L8 10.586l3.293-3.293a1 1 0 0 1 1.414 1.414Z"/>
                </svg>
                <span class="sr-only">Éxito</span>
                <div class="ms-3 text-sm font-medium">
                    {{ session('success') }}
                </div>
                <button type="button" class="ms-auto -mx-1.5 -my-1.5 bg-green-50 text-green-500 rounded-lg focus:ring-2 focus:ring-green-400 p-1.5 hover:bg-green-200 inline-flex items-center justify-center h-8 w-8" onclick="document.getElementById('alert-success').remove()">
                    <span class="sr-only">Cerrar</span>
                    <svg class="w-3 h-3" aria-hidden="true" xmlns="http://w3.org" fill="none" viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                    </svg>
                </button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>
                            <div style="background-color: #fee2e2; color: #b91c1c; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem; border: 1px solid #f87171;">
                                {{ $error }}
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
                
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Configuración de la Consulta</h1>
            <p class="text-sm text-gray-600">Personaliza las reglas de tu agenda, políticas de cancelación y notificaciones.</p>
        </div>
        
        <form action="{{ $formAction ?? route('partner.settings.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            @include('partner.settings._pagos')

                        <!-- SECCIÓN 2: Reglas de Citas -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">📅 Control de Agenda</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Anticipación mínima para reservar (Horas)</label>
                        <input type="number" name="min_notice_hours" value="{{ $settings->min_notice_hours }}" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <span class="text-xs text-gray-500">Bloquea horas demasiado cercanas a la hora actual.</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Visibilidad futura del calendario (Días)</label>
                        <input type="number" name="max_advance_days" value="{{ $settings->max_advance_days }}" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <span class="text-xs text-gray-500">Límite de días hacia adelante que verá el paciente.</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tiempo de descanso entre citas (Minutos)</label>
                        <input type="number" name="buffer_time_minutes" value="{{ $settings->buffer_time_minutes }}" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <span class="text-xs text-gray-500">Coloca un colchón de tiempo libre entre pacientes.</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Límite máximo de citas diarias</label>
                        <input type="number" name="max_appointments_per_day" value="{{ $settings->max_appointments_per_day }}" placeholder="Sin límite" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <span class="text-xs text-gray-500">Cuenta solo las citas de esta agenda. Al llegar a la cifra el día se cierra para los pacientes; desde «Agendar cita» puedes autorizar un sobrecupo con motivo.</span>
                    </div>

                    <div class="form-group">
                        <label for="virtual_meeting_platform" class="block text-sm font-medium text-gray-700">Plataforma de Reunión Virtual</label>
                        <select id="virtual_meeting_platform" name="virtual_meeting_platform" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="" disabled>Seleccione una opción</option>
                            <option value="zoom" {{ old('virtual_meeting_platform', $settings->virtual_meeting_platform ?? '') == 'zoom' ? 'selected' : '' }} selected>Zoom</option>                            
                        </select>
                    </div>
                </div>

            </div>

            <!-- SECCIÓN: Festivos -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2"><x-ui-icon name="clock" class="h-5 w-5 text-blue-600" /> Festivos</h2>
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <label class="font-medium text-gray-700 block">Atiendo en festivos</label>
                        <span class="text-xs text-gray-500">Apagado (lo de siempre): los festivos de Colombia no se ofrecen turnos. Encendido: los festivos se agendan con tu horario normal del día. Las ausencias que registres siguen cerrando el día.</span>
                    </div>
                    <button type="button" role="switch" :aria-checked="attendsHolidays" @click="attendsHolidays = !attendsHolidays" :class="attendsHolidays ? 'bg-blue-600' : 'bg-gray-200'" class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out">
                        <input type="hidden" name="attends_holidays" :value="attendsHolidays ? 1 : 0">
                        <span :class="attendsHolidays ? 'translate-x-5' : 'translate-x-0'" class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out mt-0.5 ml-0.5"></span>
                    </button>
                </div>
            </div>

            <!-- SECCIÓN 3: Cancelaciones -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">🛡️ Políticas de Cancelación</h2>
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <label class="font-medium text-gray-700 block">Permitir cancelación autónoma al paciente</label>
                            <span class="text-xs text-gray-500">El paciente puede anular la cita desde su panel sin llamarte por teléfono.</span>
                        </div>
                        <button type="button" @click="allowCancellation = !allowCancellation" :class="allowCancellation ? 'bg-blue-600' : 'bg-gray-200'" class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out">
                            <input type="hidden" name="allow_patient_cancellation" :value="allowCancellation ? 1 : 0">
                            <span :class="allowCancellation ? 'translate-x-5' : 'translate-x-0'" class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out mt-0.5 ml-0.5"></span>
                        </button>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <label class="font-medium text-gray-700 block">Permitir que el paciente reagende</label>
                            <span class="text-xs text-gray-500">El paciente puede mover su cita a otro horario disponible desde su panel, con el mismo tiempo de aviso previo.</span>
                        </div>
                        <button type="button" role="switch" :aria-checked="allowRescheduling" @click="allowRescheduling = !allowRescheduling" :class="allowRescheduling ? 'bg-blue-600' : 'bg-gray-200'" class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out">
                            <input type="hidden" name="allow_patient_rescheduling" :value="allowRescheduling ? 1 : 0">
                            <span :class="allowRescheduling ? 'translate-x-5' : 'translate-x-0'" class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out mt-0.5 ml-0.5"></span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-show="allowCancellation || allowRescheduling" x-transition>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Tiempo de aviso previo requerido (Horas)</label>
                            <input type="number" name="cancellation_notice_hours" value="{{ $settings->cancellation_notice_hours }}" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <span class="text-xs text-gray-500">Límite de tiempo antes de la cita para poder cancelar o reagendar (ej: 24h).</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN 4: Notificaciones -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2"><x-ui-icon name="bell" class="h-5 w-5 text-blue-600" /> Notificaciones</h2>
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <label class="font-medium text-gray-700 block">Avisos de citas por correo</label>
                        <span class="text-xs text-gray-500">Te escribimos cuando se reserva, se cancela o se reagenda una cita, y cuando se cambia el médico de una cita. Los avisos dentro de la plataforma (la campana) y los correos de tu cuenta (pagos, plan, seguridad) no se apagan.</span>
                    </div>
                    <button type="button" role="switch" :aria-checked="emailNotifications" @click="emailNotifications = !emailNotifications" :class="emailNotifications ? 'bg-blue-600' : 'bg-gray-200'" class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out">
                        <input type="hidden" name="email_notifications" :value="emailNotifications ? 1 : 0">
                        <span :class="emailNotifications ? 'translate-x-5' : 'translate-x-0'" class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out mt-0.5 ml-0.5"></span>
                    </button>
                </div>

            </div>

            <!-- BOTÓN DE ENVÍO -->
            <div class="flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-2.5 rounded-lg shadow-sm transition-colors">
                    Guardar Configuración
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>    

