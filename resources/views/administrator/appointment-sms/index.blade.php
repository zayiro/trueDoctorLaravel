@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'SMS de las citas'],
];
$on = fn (string $kind): bool => ($values['appointment_sms_' . $kind . '_enabled'] ?? '0') === '1';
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
            <h1 class="flex items-center gap-2 text-xl font-black text-gray-800">
                <x-ui-icon name="bell" class="h-6 w-6 text-indigo-600" /> SMS de las citas
            </h1>
            <p class="mt-1 text-sm leading-relaxed text-gray-500">
                Mensajes de texto que recibe el paciente: al agendar, un tiempo antes de la cita y cuando la cita se reprograma.
                Los envía el proveedor que elegiste en <a href="{{ route('administrator.settings.index') }}" class="font-bold text-indigo-600 hover:text-indigo-700">Configuraciones</a>.
            </p>

            <div class="mt-4 rounded-2xl border border-sky-100 bg-sky-50 p-4 text-xs leading-relaxed text-sky-900">
                <strong>Antes de enviar cada SMS se vuelve a revisar la cita:</strong> si se canceló, si cambió de horario o si apagas ese aviso aquí,
                no se envía. Los textos salen <strong>sin tildes ni emojis</strong> (así cada SMS ocupa una sola parte y cuesta menos).
                Cada SMS tiene costo con tu proveedor; pasar de 160 caracteres cuenta como más de un SMS.
            </div>

            <form method="POST" action="{{ route('administrator.appointment-sms.update') }}" class="mt-6 space-y-8">
                @csrf
                @method('PUT')

                {{-- 1. Confirmación --}}
                <section class="space-y-3">
                    <label class="flex items-start gap-3">
                        <input type="hidden" name="confirmation_enabled" value="0">
                        <input type="checkbox" name="confirmation_enabled" value="1" class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked(old('confirmation_enabled', $on('confirmation')))>
                        <span>
                            <span class="flex items-center gap-1.5 text-sm font-black text-gray-800"><x-ui-icon name="chat" class="h-4 w-4 text-indigo-600" /> SMS al agendar</span>
                            <span class="block text-xs text-gray-500">Sale cuando la cita queda confirmada (pago aprobado o cita presencial agendada).</span>
                        </span>
                    </label>
                    <x-sms-template-field name="confirmation_text" label="Texto de la confirmación" :value="$values['appointment_sms_confirmation_text']" :sample="$sample" />
                </section>

                {{-- 2. Recordatorio --}}
                <section class="space-y-3 border-t border-gray-100 pt-6">
                    <label class="flex items-start gap-3">
                        <input type="hidden" name="reminder_enabled" value="0">
                        <input type="checkbox" name="reminder_enabled" value="1" class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked(old('reminder_enabled', $on('reminder')))>
                        <span>
                            <span class="flex items-center gap-1.5 text-sm font-black text-gray-800"><x-ui-icon name="bell" class="h-4 w-4 text-indigo-600" /> Recordatorio antes de la cita</span>
                            <span class="block text-xs text-gray-500">Si la cita se reprograma, los recordatorios se calculan de nuevo con el horario nuevo.</span>
                        </span>
                    </label>
                    <div>
                        <label for="reminder_minutes" class="block text-sm font-bold text-gray-800">Cuánto antes avisar (en minutos)</label>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Separa varios con coma. Ejemplo: <code class="rounded bg-gray-100 px-1 font-bold">1440, 20</code> avisa 1 día antes y 20 minutos antes.
                            Entre {{ \App\Services\Appointments\SmsTemplate::MIN_LEAD_MINUTES }} y {{ \App\Services\Appointments\SmsTemplate::MAX_LEAD_MINUTES }} minutos, máximo {{ \App\Services\Appointments\SmsTemplate::MAX_LEADS }}.
                        </p>
                        <input id="reminder_minutes" name="reminder_minutes" type="text" inputmode="numeric" maxlength="60"
                               value="{{ old('reminder_minutes', $values['appointment_sms_reminder_minutes']) }}"
                               class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:w-72">
                        <p class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-gray-500">
                            <x-ui-icon name="clock" class="h-4 w-4 text-gray-400" /> Hoy se avisa:
                            @foreach ($leadsHuman as $human)
                                <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-black text-indigo-700">{{ $human }} antes</span>
                            @endforeach
                        </p>
                    </div>
                    <x-sms-template-field name="reminder_text" label="Texto del recordatorio" :value="$values['appointment_sms_reminder_text']" :sample="$sample" />
                </section>

                {{-- 3. Reprogramación --}}
                <section class="space-y-3 border-t border-gray-100 pt-6">
                    <label class="flex items-start gap-3">
                        <input type="hidden" name="reschedule_enabled" value="0">
                        <input type="checkbox" name="reschedule_enabled" value="1" class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked(old('reschedule_enabled', $on('reschedule')))>
                        <span>
                            <span class="flex items-center gap-1.5 text-sm font-black text-gray-800"><x-ui-icon name="clock" class="h-4 w-4 text-indigo-600" /> SMS al reprogramar</span>
                            <span class="block text-xs text-gray-500">Sale cuando el paciente, el médico, la clínica o el administrador cambian la fecha u hora de una cita confirmada.</span>
                        </span>
                    </label>
                    <x-sms-template-field name="reschedule_text" label="Texto de la reprogramación" :value="$values['appointment_sms_reschedule_text']" :sample="$sample" />
                </section>

                <div class="rounded-2xl border border-gray-100 bg-gray-50 p-4">
                    <h2 class="text-xs font-black uppercase tracking-wider text-gray-600">Variables que puedes usar en los textos</h2>
                    <ul class="mt-2 grid grid-cols-1 gap-1.5 text-xs text-gray-600 sm:grid-cols-2">
                        @foreach ($variables as $key => $help)
                            <li><code class="rounded bg-white px-1.5 py-0.5 font-bold text-indigo-700">{{ '{' . $key . '}' }}</code> {{ $help }}</li>
                        @endforeach
                    </ul>
                </div>

                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-black uppercase tracking-wider text-white shadow-sm hover:bg-indigo-700">
                    <x-ui-icon name="save" class="h-4 w-4" /> Guardar
                </button>
            </form>
        </div>
    </div>
</x-admin-layout>
