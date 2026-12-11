@php
    // status tiene cast a enum. NO usar $app->status_label: devuelve "Confirmed" (ucfirst) y nunca coincide con 'confirmed'.
    $statusValue     = $app->status instanceof \BackedEnum ? $app->status->value : (string) $app->status;
    $roomAction      = $app->roomAction('partner');   // enter | wait | unpaid | null
    $isVirtual       = $app->isVirtual();
    $awaitingPayment = ($roomAction['type'] ?? null) === 'unpaid';
    $isActive        = $app->isActive();
    $canComplete     = $app->canBeCompleted();
    $canReschedule   = $app->canBeRescheduled();
    $isClinicTheme   = auth()->user()->role === 'doctor' && (session('doctor_context')['type'] ?? 'particular') === 'clinic';
    $paymentLinks    = app(\App\Services\Appointments\PaymentLinkService::class);
    $linkOpen        = $paymentLinks->isOpen($app);   // cita creada por el doctor esperando pago, enlace vigente
    $payLinkUrl      = $linkOpen ? $paymentLinks->url($app) : null;

    $badgePending    = $awaitingPayment || $linkOpen;
    $badgeClass = $badgePending ? 'bg-amber-50 text-amber-700 border-amber-200' : match ($statusValue) {
        'confirmed' => 'bg-green-50 text-green-700 border-green-200',
        'pending'   => 'bg-amber-50 text-amber-700 border-amber-200',
        'completed' => 'bg-blue-50 text-blue-700 border-blue-200',
        default     => 'bg-rose-50 text-rose-700 border-rose-200',
    };
    $badgeText = $badgePending ? 'Pago pendiente' : match ($statusValue) {
        'confirmed' => 'Confirmada',
        'pending'   => 'Pendiente',
        'completed' => 'Atendida',
        'cancelled' => 'Cancelada',
        'expired'   => 'Expirada',
        'no_show'   => 'No asistió',
        default     => ucfirst($statusValue),
    };
@endphp
<div x-data="{ actionsOpen: false }"
class="p-5 bg-white space-y-3 relative">
    
    <!-- Fila 1: Hora, Duración y Estado -->
    <div class="flex items-center justify-between gap-4">
        <div>
            <span class="text-sm font-black text-slate-800">
                {{ \Carbon\Carbon::parse($app->start_time)->format('g:i A') }}
            </span>
            <span class="text-xs font-bold text-slate-400 ml-1">
                ({{ $app->service->duration ?? $app->address->pivot->duration ?? 20 }} min)
            </span>
        </div>
        
        <!-- Badge de Estado -->
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9px] font-black border uppercase tracking-wider {{ $badgeClass }}">
            {{ $badgeText }}
        </span>
    </div>

    <!-- Fila 2: Información Médica y Paciente -->
    <div class="space-y-1">
        <div class="text-xs font-bold text-slate-400 font-mono">Ref: {{ $app->reference }}</div>
        <h4 class="text-base font-black text-slate-900">{{ $app->patient->user->name ?? 'Paciente' }}</h4>
        <p class="text-xs font-black text-slate-600">{{ $app->service->name }}</p>
        
        <!-- ⚡ INDICADOR STAFF MÓVIL: Visible si audita la clínica -->
        @if(auth()->user()->role === 'clinic')
            <span class="inline-flex items-center gap-1 text-[9px] font-black text-indigo-600 uppercase tracking-wider mt-1 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-100/60">
                Dr(a). {{ $app->doctor->user->name ?? 'Sin asignar' }}
            </span>
        @endif
    </div>

    <!-- Fila 3: Canal y Sede -->
    <div class="flex flex-wrap items-center gap-2 pt-1">
        @if($app->isVirtual())
            <span class="bg-purple-50 text-purple-700 text-[9px] font-black px-2 py-0.5 rounded-lg border border-purple-200 uppercase tracking-wider">💻 Telemedicina</span>
        @else
            <span class="bg-blue-50 text-blue-700 text-[9px] font-black px-2 py-0.5 rounded-lg border border-blue-200 uppercase tracking-wider">📍 Presencial</span>
        @endif        
    </div>

    <!-- Fila 4: Botonera de Acción -->
    <div class="pt-3 border-t border-slate-100">
        
        <!-- Botón Principal según estado, tipo de cita y pago -->
        <div class="mb-3">
            @php
                $primaryBtn = 'w-full block text-center text-xs font-black uppercase tracking-wider px-3 py-2.5 rounded-xl border shadow-sm transition '
                    . ($isClinicTheme ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-purple-50 text-purple-700 border-purple-200 hover:bg-purple-100');
                $mutedBtn = 'w-full block text-center text-[11px] font-black uppercase tracking-wider px-3 py-2.5 rounded-xl border';
            @endphp

            @if ($statusValue === 'completed')
                <a href="{{ route('partner.patients.show', [$app->patient_id, $app->reference]) }}" target="_blank" class="{{ $primaryBtn }}">
                    📋 Ver Historia Clínica
                </a>
            @elseif ($statusValue === 'cancelled')
                <span class="{{ $mutedBtn }} text-slate-400 bg-slate-50 border-slate-200">Consulta cancelada</span>
            @elseif ($roomAction && $roomAction['type'] === 'enter')
                <a href="{{ $roomAction['url'] }}" target="_blank" class="{{ $primaryBtn }}">
                    {{ $roomAction['live'] ? '🚀 Entrar a la Teleconsulta' : '🚀 Iniciar Teleconsulta' }}
                </a>
            @elseif ($roomAction && $roomAction['type'] === 'wait')
                <span class="{{ $mutedBtn }} text-slate-500 bg-slate-50 border-slate-200">⏳ {{ $roomAction['label'] }}</span>
            @elseif ($awaitingPayment)
                <span class="{{ $mutedBtn }} text-amber-700 bg-amber-50 border-amber-200">💳 {{ $roomAction['label'] }}</span>
            @else
                <a href="{{ route('partner.patients.show', [$app->patient_id, $app->reference]) }}" target="_blank" class="{{ $primaryBtn }}">
                    📋 {{ ($statusValue === 'confirmed' && !$isVirtual) ? 'Iniciar Consulta' : 'Ver Consulta' }}
                </a>
            @endif
        </div>

        <!-- Botón Más Acciones -->
        <button @click="actionsOpen = true" 
                class="w-full inline-flex justify-center items-center gap-2 text-xs font-black uppercase tracking-wider px-3 py-2 rounded-xl border shadow-sm transition
                {{ (auth()->user()->role === 'doctor' && (session('doctor_context')['type'] ?? 'particular') === 'clinic') 
                   ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' 
                   : 'bg-indigo-50 text-indigo-700 border-indigo-200 hover:bg-indigo-100' }}">
            ⚙️ Más Acciones
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
            </svg>
        </button>
    </div>

    <!-- MODAL FLOTANTE DE ACCIONES (Igual que reagendamiento) -->
    <div x-show="actionsOpen" 
         @click.self="actionsOpen = false"
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/40 backdrop-blur-xs"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         x-cloak>
        
        <div @click.stop class="bg-white w-full sm:max-w-sm p-4 rounded-t-2xl sm:rounded-2xl shadow-xl border border-slate-100 text-left">
            
            <!-- Cabecera -->
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider">Más Acciones</h3>
                <button @click="actionsOpen = false" class="text-slate-400 hover:text-slate-600 text-2xl font-bold">&times;</button>
            </div>

            <!-- Acciones -->
            <div class="space-y-2">
                <!-- Ver Notas -->
                @if($app->notes)
                    <button type="button" @click="openNoteModal(@js($app->notes)); actionsOpen = false" 
                            class="w-full flex items-center gap-3 px-4 py-2.5 text-sm font-bold text-amber-600 hover:bg-amber-50 rounded-lg transition text-left">
                        👁️ Ver Notas
                    </button>
                @endif

                @if(\App\Services\AppointmentBrief\BriefViewer::visibleFor($app))
                    <a href="{{ route('partner.patients.show', [$app->patient_id, $app->reference]) }}" target="_blank"
                       class="flex items-center gap-3 px-4 py-2.5 text-sm font-bold text-indigo-700 hover:bg-indigo-50 rounded-lg transition w-full text-left">
                        🧠 Orientación IA
                    </a>
                @endif

                {{-- 🩺 GESTIÓN DE HISTORIA CLÍNICA (Solo para el doctor que atendió la cita y desde start_time) --}}
                @if(auth()->user()->role === 'doctor' && auth()->user()->doctor?->id === $app->doctor_id && $app->canAccessClinicalRecord())
                    @php
                        $notesCount = $app->patientHistory?->notes?->count() ?? 0;
                    @endphp
                    <a href="{{ route('partner.appointments.clinical-record.show', $app->id) }}"
                    class="w-full flex items-center justify-between gap-2 px-4 py-2.5 text-sm font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition text-left">
                        <span>
                            {{ $app->isHistoryOpen() ? '🩺 Diligenciar Historia (SOAP)' : '📝 Notas Extemporáneas' }}
                        </span>
                        @if(!$app->isHistoryOpen())
                            <span class="text-[11px] font-black px-2 py-0.5 rounded-full bg-white text-indigo-700 border border-indigo-200">
                                {{ $notesCount }}/3
                            </span>
                        @endif
                    </a>
                @endif

                {{-- 📋 POPUP RÁPIDO CON FETCH: Ver notas SOAP y extemporáneas --}}
                @if($app->patientHistory)
                    <button type="button"
                            @click="$dispatch('open-clinical-notes', { appointmentId: {{ $app->id }} }); actionsOpen = false"
                            class="w-full flex items-center gap-3 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-100 rounded-lg transition text-left">
                        📋 Ver notas del doctor
                    </button>
                @endif


                {{-- 🔗 Enlace de pago (citas creadas por el doctor/clínica que esperan pago) --}}
@if($linkOpen)
                <div x-data="{ copied: false, sending: false, msg: '' }" class="w-full">
                    <button type="button"
                            @click="navigator.clipboard.writeText(@js($payLinkUrl)).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                            class="flex items-center gap-3 px-3 py-2.5 text-sm font-bold text-blue-700 hover:bg-blue-50 rounded-lg transition w-full text-left">
                        🔗 <span x-text="copied ? '¡Enlace copiado!' : 'Copiar enlace de pago'"></span>
                    </button>
                    <button type="button" :disabled="sending"
                            @click="sending = true; msg = ''; fetch(@js(route('partner.appointments.payment-link.resend', $app->id)), { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' } }).then(r => r.json()).then(d => { msg = d.message || ''; }).catch(() => { msg = 'No se pudo reenviar el correo.'; }).finally(() => sending = false)"
                            class="flex items-center gap-3 px-3 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-100 rounded-lg transition w-full text-left disabled:opacity-50">
                        ✉️ <span x-text="sending ? 'Enviando...' : 'Reenviar correo al paciente'"></span>
                    </button>
                    <p x-show="msg" x-text="msg" x-cloak class="px-3 pb-2 text-[11px] font-bold text-slate-500"></p>
                </div>
                @endif

                <!-- Completar: activa, ya comenzó y (si es virtual) pagada -->
                @if($canComplete)
                    <form action="{{ route('partner.appointments.complete', $app->id) }}" method="POST" class="w-full">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 text-sm font-bold text-green-600 hover:bg-green-50 rounded-lg transition text-left">
                            ✓ Marcar Atendida
                        </button>
                    </form>
                @endif

                <!-- No asistió: cita confirmada que ya empezó. Si fue pagada en línea, se liquida al médico. -->
                @if(app(\App\Services\AppointmentStateManager::class)->validationError($app, 'no_show') === null)
                    <form action="{{ route('appointments.updateStatus', $app->id) }}" method="POST" class="w-full"
                          onsubmit="return confirm('¿Confirmas que el paciente no se presentó? No se puede deshacer. Si la cita fue pagada en línea, se te liquidará igual.');">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="no_show">
                        <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 text-sm font-bold text-orange-600 hover:bg-orange-50 rounded-lg transition text-left">
                            🚫 El paciente no asistió
                        </button>
                    </form>
                @endif

                <!-- Reagendar: activa y (si es virtual) pagada -->
                @if($canReschedule)
                    <button type="button" @click="$dispatch('open-reschedule', { id: {{ $app->id }} }); actionsOpen = false" 
                            class="w-full flex items-center gap-3 px-4 py-2.5 text-sm font-bold text-indigo-600 hover:bg-indigo-50 rounded-lg transition text-left">
                        🔄 Reagendar
                    </button>
                @endif

                <!-- Cancelar: toda cita activa (incluida la virtual sin pagar, para liberar el horario) -->
                @if($isActive)
                    <form action="{{ route('partner.appointments.cancel', $app->id) }}" method="POST" 
                          onsubmit="return confirm('¿Estás seguro de que deseas cancelar esta consulta médica?');" 
                          class="w-full">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 text-sm font-bold text-red-600 hover:bg-red-50 rounded-lg transition text-left border-t border-slate-100 mt-1 pt-2">
                            ❌ Cancelar Cita
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <x-appointment-reschedule-modal :app="$app" />
</div>