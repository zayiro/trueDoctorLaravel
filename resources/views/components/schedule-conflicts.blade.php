{{-- Aviso de pacientes con cita que impiden cambiar o quitar un bloque de agenda.
     Lo llena ScheduleBlockException::summary() en la sesión (schedule_conflicts): [patient, date, time]. --}}
@php
    $conflicts = collect(session('schedule_conflicts', []))->filter(fn ($row) => is_array($row))->values();
    $isClinic = auth()->check() && auth()->user()->role === 'clinic';
    $appointmentsUrl = $isClinic ? route('partner.clinic.appointments.index') : route('partner.appointments.index');
@endphp

@if($conflicts->isNotEmpty())
    <div x-data="{ show: true }" x-show="show" x-transition class="mb-8 p-6 bg-red-50 border-2 border-red-200 rounded-[2.5rem] shadow-xl shadow-red-100">
        <div class="flex items-center gap-3 mb-4 text-red-700">
            <x-ui-icon name="exclamation-triangle" class="w-8 h-8" />
            <h4 class="font-black uppercase tracking-widest text-lg">Hay pacientes agendados</h4>
        </div>
        <p class="text-sm text-red-600 mb-4 font-bold">Este cambio dejaría sin atención a los siguientes pacientes. Reagéndalos primero y vuelve a intentarlo:</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-6">
            @foreach($conflicts as $row)
                <div class="flex justify-between items-center text-xs bg-white p-3 rounded-xl border border-red-100 shadow-sm">
                    <span class="font-bold text-red-800">{{ $row['patient'] ?? 'Paciente' }}</span>
                    <span class="text-red-500 font-black">{{ $row['date'] ?? '' }} — {{ $row['time'] ?? '' }}</span>
                </div>
            @endforeach
        </div>
        <div class="flex gap-4">
            <a href="{{ $appointmentsUrl }}" class="flex-1 bg-indigo-600 text-white py-3 rounded-2xl font-black text-xs uppercase tracking-widest text-center hover:bg-indigo-700 transition-all shadow-md shadow-indigo-100">
                Ir a reagendar pacientes
            </a>
            <button type="button" @click="show = false" class="px-6 py-3 text-slate-500 font-bold text-xs uppercase tracking-wider hover:text-slate-700 transition-colors">
                Cerrar aviso
            </button>
        </div>
    </div>
@endif
