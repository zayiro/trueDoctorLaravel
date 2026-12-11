{{-- Ventana para reagendar una cita desde la agenda del médico o de la clínica (fila de la tabla y tarjeta móvil).
     UNA sola fuente: los turnos salen de partner.appointments.reschedule.slots (AppointmentRescheduler), las mismas reglas
     que se validan al guardar. Se abre con el evento «open-reschedule» ({ id: <id de la cita> }). --}}
@props(['app'])
@php
    $isClinicTheme = auth()->user()->role === 'doctor' && (session('doctor_context')['type'] ?? 'particular') === 'clinic';
@endphp
<div x-data="{
        open: false,
        selectedDate: '',
        slots: [],
        loading: false,
        error: '',
        close() { this.open = false; this.selectedDate = ''; this.slots = []; this.error = ''; },
        async fetchSlots() {
            if (!this.selectedDate) return;
            this.loading = true; this.slots = []; this.error = '';
            try {
                const res = await fetch('{{ route('partner.appointments.reschedule.slots', $app->id) }}?date=' + encodeURIComponent(this.selectedDate), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json().catch(() => null);
                if (!res.ok || !Array.isArray(data)) {
                    this.error = (data && data.error) || 'No se pudo consultar la disponibilidad. Intenta de nuevo.';
                } else {
                    this.slots = data.filter(s => s.state === 'available');
                }
            } catch (e) {
                this.error = 'No se pudo consultar la disponibilidad. Revisa tu conexión e intenta de nuevo.';
            }
            this.loading = false;
        }
    }"
    @open-reschedule.window="if ($event.detail.id === {{ (int) $app->id }}) open = true">

    <div x-show="open"
         @click.self="close()"
         @keydown.escape.window="if (open) close()"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         x-cloak>

        <div @click.stop class="bg-white w-full max-w-md p-6 rounded-2xl shadow-xl border border-slate-100 mx-4 text-left whitespace-normal">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider">Reprogramación médica</h3>
                <button type="button" @click="close()" class="text-slate-400 hover:text-slate-600 transition font-bold text-lg" aria-label="Cerrar">&times;</button>
            </div>

            <form action="{{ route('partner.appointments.reschedule.process', $app->id) }}" method="POST" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <p class="text-xs text-slate-600 leading-relaxed font-medium">
                    Cambiar el horario de la cita de <span class="font-bold text-slate-900">{{ $app->patient->user->name ?? 'el paciente' }}</span>. Se le avisará del cambio.
                </p>

                <div>
                    <label class="block text-[10px] font-black text-slate-700 uppercase tracking-wider mb-1">Nueva fecha</label>
                    <input type="date" name="new_date" min="{{ now(\App\Support\Tz::business())->toDateString() }}" x-model="selectedDate" @change="fetchSlots()" required
                           class="w-full text-xs font-bold text-slate-700 border-slate-200 rounded-xl shadow-sm py-2.5 px-3 bg-white focus:ring-2 {{ $isClinicTheme ? 'focus:ring-emerald-500 focus:border-emerald-500' : 'focus:ring-indigo-500 focus:border-indigo-500' }}">
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-700 uppercase tracking-wider mb-1">Turnos libres</label>

                    <div x-show="loading" class="text-xs font-bold py-2.5 flex items-center gap-2 {{ $isClinicTheme ? 'text-emerald-600' : 'text-indigo-600' }}" x-cloak>
                        <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        Consultando turnos...
                    </div>

                    <select name="new_start_time" x-show="!loading && slots.length > 0" required
                            class="w-full text-xs font-bold text-slate-700 border-slate-200 rounded-xl shadow-sm py-2.5 px-3 bg-white focus:ring-2 {{ $isClinicTheme ? 'focus:ring-emerald-500 focus:border-emerald-500' : 'focus:ring-indigo-500 focus:border-indigo-500' }}" x-cloak>
                        <option value="">Selecciona un turno libre...</option>
                        <template x-for="slot in slots" :key="slot.start">
                            <option :value="slot.time + ':00'" x-text="slot.label"></option>
                        </template>
                    </select>

                    <div x-show="!loading && error" class="text-xs font-bold text-red-600 bg-red-50 border border-red-100 p-2.5 rounded-xl" x-text="error" x-cloak></div>

                    <div x-show="!loading && !error && selectedDate && slots.length === 0" class="text-xs font-bold text-amber-700 bg-amber-50 border border-amber-100 p-2.5 rounded-xl" x-cloak>
                        No hay turnos libres ese día. Prueba con otra fecha.
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="close()"
                            class="px-3 py-2 text-xs font-black text-slate-500 bg-slate-50 hover:bg-slate-100 rounded-xl transition tracking-wider uppercase">
                        Cancelar
                    </button>
                    <button type="submit" x-bind:disabled="loading || slots.length === 0"
                            class="px-4 py-2 text-xs font-black text-white rounded-xl transition shadow-sm tracking-wider uppercase disabled:opacity-50 disabled:cursor-not-allowed {{ $isClinicTheme ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-indigo-600 hover:bg-indigo-700' }}">
                        Confirmar cambio
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
