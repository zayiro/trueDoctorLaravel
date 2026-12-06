@php

$user = auth()->user();
$isProfessional = in_array($user->role, ['doctor', 'clinic'], true);
$startsAt = \Carbon\Carbon::parse($appointment->date)->setTimeFromTimeString($appointment->start_time);
$notStartedYet = now()->isBefore($startsAt);
$roleName = $user->roles->first()?->name ?? 'patient';
$exitUrl = in_array($roleName, ['doctor', 'admin', 'clinic'], true)
    ? route('partner.appointments.index')
    : route('patient.appointments.index');
$isPatient = !$isProfessional && $roleName !== 'admin';
$statusValue = $appointment->status instanceof \BackedEnum
    ? $appointment->status->value
    : (string) $appointment->status;
$endsAt = $startsAt->copy()->addMinutes((int) $appointment->duration);
$consultationEnded = in_array($statusValue, ['completed', 'cancelled'], true)
    || now()->greaterThanOrEqualTo($endsAt);

$cfg = [
    'date'                => \Carbon\Carbon::parse($appointment->date)->format('Y-m-d'),
    'startTime'           => \Carbon\Carbon::parse($appointment->start_time)->format('H:i:s'),
    'duration'            => (int) $appointment->duration,
    'appointmentId'       => (int) $appointment->id,
    'exitUrl'             => $exitUrl,
    'startUrl'            => route('appointments.start-zoom', $appointment->id),
    'endUrl'              => "/api/appointments/{$appointment->id}/end-zoom",
    'statusUrl'           => "/api/appointments/{$appointment->id}/status",
    'csrf'                => csrf_token(),
    'heartbeatUrl'        => "/api/appointments/{$appointment->id}/room-heartbeat",
    'roomSessionToken'    => $roomSessionToken ?? null,
    'zoomStarted'         => $appointment->zoom_started,
    'videoSdk'            => $videoSdk ?? null,
    'consultationEnded'   => $consultationEnded,
    'isProfessional'      => $isProfessional,
];
@endphp

<x-guest-layout
    meta_title="Consulta Virtual en Vivo {{ $appointment->reference }} | OpenDoctorOnline"
    meta_description="Accede a tu consulta médica virtual en tiempo real. Conecta con tu especialista de forma segura a través de nuestro consultorio digital."
>
<style>
    [x-cloak] { display: none !important; }
    .toast-slide-in {
        animation: slideInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .toast-slide-out {
        animation: slideOutDown 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    @keyframes slideInUp {
        from { transform: translateY(100px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    @keyframes slideOutDown {
        from { transform: translateY(0); opacity: 1; }
        to { transform: translateY(100px); opacity: 0; }
    }
    .pulse-ring {
        animation: pulseRing 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
    }
    @keyframes pulseRing {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
</style>

<div class="max-w-7xl mx-auto py-4 md:py-8 px-3 md:px-4 mt-2 md:mt-6"
     x-data="telemedicineRoom(@js($cfg))"
     x-init="initRoom()">

    {{-- Sesión duplicada: esta consulta se abrió en otra pestaña o dispositivo --}}
    <div x-show="sessionSuperseded" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-80 px-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 text-center">
            <h2 class="text-lg font-bold text-gray-800">Esta consulta se abrió en otra pestaña o dispositivo</h2>
            <p class="mt-2 text-sm text-gray-600">
                Solo puede haber una sesión activa por persona. Esta sesión se cerró para evitar audio y video duplicados.
            </p>
            <div class="mt-5 flex flex-col sm:flex-row gap-2 justify-center">
                <button type="button" @click="window.location.reload()"
                        class="px-4 py-2 text-sm font-medium rounded-lg text-white" style="background:#2563eb;">
                    Usar esta pestaña
                </button>
                <a href="{{ $exitUrl }}"
                   class="px-4 py-2 text-sm font-medium rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200">
                    Salir
                </a>
            </div>
        </div>
    </div>

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-white p-3 md:p-4 rounded-lg shadow-sm border border-gray-100 mb-4 md:mb-6 gap-3">
        <div class="flex-1 min-w-0">
            <h1 class="text-lg md:text-xl font-bold text-gray-800 truncate">Consultorio Virtual en Vivo</h1>
            <p class="text-xs md:text-sm text-gray-500 truncate">
                Paciente: <span class="font-medium text-gray-700">{{ $appointment->patient->user->name }}</span>
            </p>
        </div>
        <div class="flex items-center space-x-2 font-semibold text-xs md:text-sm transition-all duration-300" :class="timerClass">
            <svg class="w-4 h-4 md:w-5 md:h-5 flex-shrink-0" :class="isEnding ? 'animate-pulse' : ''"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span x-text="timerText" x-cloak>Calculando...</span>
        </div>
        @if ($isProfessional)
            <button @click="if (confirm('¿Estás seguro de que deseas dar por terminada la teleconsulta?')) forceCloseZoomMeeting()"
                    class="px-3 md:px-4 py-2 bg-red-600 text-white hover:bg-red-700 text-xs md:text-sm font-medium rounded-lg transition shadow-sm whitespace-nowrap">
                Finalizar Consulta
            </button>
        @else
            <a href="{{ $exitUrl }}"
               class="px-3 md:px-4 py-2 bg-red-50 text-red-600 hover:bg-red-100 text-xs md:text-sm font-medium rounded-lg transition">
                Salir de la sala
            </a>       
        @endif
    </div>

    {{-- GRID PRINCIPAL --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 md:gap-6">

        {{-- VIDEO DE ZOOM --}}
        <div class="lg:col-span-2 bg-black rounded-xl overflow-hidden shadow-lg relative min-h-[400px] md:min-h-[600px] flex items-center justify-center"
             style="min-height: clamp(400px, 70vh, 640px);">
            @if (!$appointment->zoom_started)
                @if ($isProfessional)
                    <div class="text-center px-4">
                        <div class="w-20 h-20 mx-auto mb-4 bg-green-500 rounded-full flex items-center justify-center animate-pulse">
                            <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <p class="text-white mb-4 text-base md:text-lg font-semibold">Consulta lista para iniciar</p>
                        <button @click="startConsultation()"
                                class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-lg transition shadow-lg">
                            Permitir acceso al paciente / Iniciar videollamada
                        </button>
                    </div>
                @else
                    <div class="text-center text-white px-4 py-4">
                        <div class="w-20 h-20 mx-auto mb-4 bg-gray-700 rounded-full flex items-center justify-center">
                            <svg class="w-10 h-10 text-gray-400 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <p class="text-lg font-semibold">Esperando a que el especialista inicie...</p>
                        <p class="text-sm text-gray-300 mt-2">Recibirás una notificación cuando la consulta comience.</p>
                    </div>
                @endif
            @elseif ($consultationEnded)
                <div class="text-center text-white p-8">
                    <svg class="w-16 h-16 mx-auto mb-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h4 class="text-xl font-semibold mb-2">Consulta Finalizada</h4>
                    <p class="text-sm text-gray-300 mb-4">Esta consulta ha sido completada.</p>
                    <a href="{{ route('partner.patients.show', $appointment->patient->id) }}"
                       class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition">
                        📋 Ir a Historia Clínica
                    </a>
                </div>
            @else
                <div id="meetingSDKElement" class="w-full h-full absolute inset-0" x-ref="zoomContainer"></div>
                <div x-show="zoomError" x-cloak
                     class="absolute inset-x-0 bottom-0 z-30 m-3 rounded-lg bg-red-600 bg-opacity-95 p-3 text-xs text-white">
                    <p class="font-semibold" x-text="zoomError"></p>
                    <p class="mt-1 opacity-90 break-words" x-show="zoomErrorDetail" x-text="zoomErrorDetail"></p>
                    <button type="button" @click="retryZoom()"
                            class="mt-2 rounded bg-white bg-opacity-20 px-3 py-1 font-medium hover:bg-opacity-30">
                        Reintentar
                    </button>
                </div>
                <div x-show="zoomJoining && !zoomInitialized && !zoomError" x-cloak
                     class="absolute inset-0 z-10 flex items-center justify-center pointer-events-none">
                    <div class="text-center text-white px-4">
                        <svg class="w-10 h-10 mx-auto mb-3 animate-spin text-blue-400" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <p class="text-sm font-medium">Conectando con la videollamada…</p>
                    </div>
                </div>
                <div x-show="notStartedYet" x-cloak
                     class="absolute inset-0 bg-black bg-opacity-90 flex items-center justify-center z-20">
                    <div class="text-center text-white p-6 md:p-8">
                        <svg class="w-16 h-16 mx-auto mb-4 animate-pulse text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <p class="text-base md:text-lg font-semibold mb-2">
                            {{ $isProfessional ? 'Sala iniciada. Esperando el horario programado...' : 'El doctor ha iniciado la sala. Esperando el horario...' }}
                        </p>
                        <p class="text-sm text-gray-300" x-text="timerText"></p>
                    </div>
                </div>
            @endif
        </div>

        {{-- SIDEBAR --}}
        <div class="space-y-4 md:space-y-6">
            @if ($isProfessional && !$consultationEnded)

                {{-- Ficha de consulta --}}
                <div class="bg-white rounded-xl shadow-md border border-gray-100 p-5">
                    <h3 class="font-bold text-gray-700 text-sm uppercase tracking-wider mb-3">Ficha de Consulta</h3>
                    <div class="space-y-2 text-xs">
                        <p><span class="text-gray-400">Referencia:</span> <span class="font-medium text-gray-800">{{ $appointment->reference }}</span></p>
                        <p><span class="text-gray-400">Médico:</span> <span class="font-medium text-gray-800">{{ $appointment->doctor->user->name }}</span></p>
                        <p><span class="text-gray-400">Servicio:</span> <span class="text-gray-800">{{ $appointment->service->name }}</span></p>
                        <p><span class="text-gray-400">Fecha:</span> <span class="text-gray-800">{{ ucfirst(\Carbon\Carbon::parse($appointment->date)->locale('es')->isoFormat('dddd D [de] MMMM')) }}</span></p>                        
                        
                        @if($appointment->canAccessClinicalRecord())
                        <p class="pt-2">
                            <a href="{{ route('partner.appointments.clinical-record.show', $appointment->id) }}"
                                target="_blank"
                                class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-700 font-medium text-xs underline">
                                📋 Abrir Historia Clínica
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                        </p>
                        @endif

                    </div>
                </div>

                {{-- Archivos --}}
                <section x-data class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold text-gray-900 text-sm uppercase">Archivos de la reunión</h3>
                        @if ($isPatient && !$consultationEnded)
                            <button type="button" x-show="!finished" x-cloak @click="$store.roomFiles.open()"
                                    class="inline-flex flex-shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-blue-700">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0l-4 4m4-4l4 4M4 20h16"/>
                                </svg>
                                Subir archivo
                            </button>
                        @endif
                    </div>
                    <button x-show="$store.roomFiles.newCount > 0" x-cloak
                            @click="$store.roomFiles.markSeen()"
                            class="mt-3 rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700">
                        <span x-text="$store.roomFiles.newCount"></span> nuevo(s) · marcar como visto
                    </button>
                    <p x-show="$store.roomFiles.files.length === 0" class="mt-3 text-sm text-gray-500">
                        Aún no se han subido archivos.
                    </p>
                    <ul class="mt-3 max-h-72 divide-y divide-gray-100 overflow-y-auto">
                        <template x-for="f in $store.roomFiles.files" :key="f.id">
                            <li class="flex items-start gap-3 py-3"
                                :class="$store.roomFiles.isNew(f.id) ? 'bg-green-50 -mx-2 px-2 rounded-lg' : ''">
                                <template x-if="f.is_image">
                                    <img :src="f.url" class="h-12 w-12 flex-shrink-0 rounded-lg object-cover" alt="">
                                </template>
                                <template x-if="!f.is_image">
                                    <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-lg bg-red-50 text-xs font-bold text-red-600">PDF</div>
                                </template>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <p class="truncate text-sm font-medium text-gray-900" x-text="f.name"></p>
                                        <span x-show="$store.roomFiles.isNew(f.id)" x-cloak
                                            class="flex-shrink-0 rounded-full bg-green-600 px-2 py-0.5 text-xs font-medium text-white">Nuevo</span>
                                    </div>
                                    <p class="text-xs text-gray-500">
                                        <span x-text="f.uploader_name"></span> · <span x-text="f.time"></span> · <span x-text="f.size"></span>
                                    </p>
                                    <div class="mt-1 flex gap-3 text-xs">
                                        <a :href="f.url" target="_blank" class="text-blue-600 hover:underline">Ver</a>
                                        <a :href="f.download_url" class="text-gray-500 hover:underline">Descargar</a>
                                    </div>
                                </div>
                            </li>
                        </template>
                    </ul>
                </section>

                {{-- chatmed-c: asistente clínico IA del médico (se muestra solo si está encendido y dentro del horario de la cita) --}}
                @include('partner.ai-assistant.panel', ['appointment' => $appointment])

                {{-- ============================================= --}}
                {{-- ASISTENTE IA + FORMULARIO SOAP (AJAX)         --}}
                {{-- ============================================= --}}
                <div class="bg-white rounded-xl shadow-md border border-gray-100 p-5 space-y-5">

                    {{-- ── 1. ASISTENTE IA (Consultation Scribe) ── --}}
        <x-ai-scribe :appointment="$appointment" />

        {{-- ── 2. FORMULARIO SOAP (con AJAX + detección IA + Borrador/Firma) ── --}}
                    @php
                        $isHistorySigned = (bool) $existingHistory?->isClosed();
                    @endphp

                    <div x-data="{ 
                            enviando: false, 
                            mensaje: '', 
                            tipo: '', 
                            iaAsistida: {{ ($existingHistory?->ai_assisted ?? false) ? 'true' : 'false' }},
                            firmada: {{ $isHistorySigned ? 'true' : 'false' }},
                            submitSoap(actionType) {
                                if (actionType === 'sign' && !confirm('¿Estás seguro de firmar y cerrar esta historia clínica? Una vez firmada no podrá modificarse.')) {
                                    return;
                                }

                                this.enviando = true;
                                this.mensaje = '';
                                const form = this.$refs.soapForm;
                                const formData = new FormData(form);
                                formData.set('action', actionType);

                                fetch('{{ route('partner.appointments.clinical-record.soap.store', $appointment->id) }}', {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest'
                                    },
                                    body: formData
                                })
                                .then(async res => {
                                    const data = await res.json();
                                    if (!res.ok) throw new Error(data.message || 'Error en la validación de los campos.');
                                    return data;
                                })
                                .then(data => {
                                    this.enviando = false;
                                    this.tipo = data.success ? 'success' : 'error';
                                    this.mensaje = data.message;
                                    if (data.status === 'signed') {
                                        this.firmada = true;
                                    }
                                    if (data.success) {
                                        setTimeout(() => { this.mensaje = ''; }, 5000);
                                    }
                                })
                                .catch(err => {
                                    this.enviando = false;
                                    this.tipo = 'error';
                                    this.mensaje = err.message || 'Error de conexión o validación. Revisa los campos.';
                                });
                            }
                         }" @od-note-ai-filled="iaAsistida = true" @od-note-ai-discarded="iaAsistida = false" class="border-t border-gray-100 pt-4">

                        <div class="flex items-center justify-between mb-3">
                            <h3 class="font-bold text-gray-700 text-sm uppercase tracking-wider">Nota de Evolución</h3>
                            
                            <div class="flex items-center gap-1.5">
                                <div id="ai-assisted-badge" x-show="iaAsistida" x-cloak
                                     class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                                    ✓ IA
                                </div>
                                <span x-show="firmada" x-cloak
                                      class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-full">
                                    🔒 Firmada
                                </span>
                            </div>
                        </div>

                        {{-- Alertas dinámicas de éxito/error --}}
                        <div x-show="mensaje" x-cloak x-transition
                             :class="tipo === 'success' ? 'bg-green-50 text-green-800 border-green-200' : 'bg-red-50 text-red-800 border-red-200'"
                             class="p-2.5 mb-3 rounded-lg border flex items-center justify-between text-xs font-medium">
                            <span x-text="mensaje"></span>
                            <button type="button" @click="mensaje = ''" class="text-current opacity-60 hover:opacity-100 ml-2">&times;</button>
                        </div>
                        <form id="evolution-note-form" x-ref="soapForm" @submit.prevent="submitSoap('draft')" class="space-y-3">
                            @csrf

                            <input type="hidden" name="ai_assisted" :value="iaAsistida ? '1' : '0'">

                            {{-- Tipo de Entrada --}}
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Tipo de Registro <span class="text-red-600">*</span></label>
                                <select name="entry_type" :disabled="firmada" required
                                        class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-500 focus:outline-none disabled:bg-gray-100">
                                    <option value="consultation" {{ old('entry_type', $existingHistory?->entry_type ?? 'consultation') == 'consultation' ? 'selected' : '' }}>Consulta</option>
                                    <option value="follow_up" {{ old('entry_type', $existingHistory?->entry_type) == 'follow_up' ? 'selected' : '' }}>Seguimiento</option>
                                    <option value="emergency" {{ old('entry_type', $existingHistory?->entry_type) == 'emergency' ? 'selected' : '' }}>Urgencia</option>
                                    <option value="note" {{ old('entry_type', $existingHistory?->entry_type) == 'note' ? 'selected' : '' }}>Nota</option>
                                </select>
                            </div>

                            {{-- Código CIE-10 --}}
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Código CIE-10</label>
                                <x-cie10-autocomplete 
                                    :value="old('cie10_code', $existingHistory?->cie10_code)"
                                    :disabled-expr="'firmada'"
                                    placeholder="Ej: J00 o Rinofaringitis..."
                                    input-class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-500 focus:outline-none" />
                            </div>

                            @include('partner.notes.fields', ['history' => $existingHistory, 'appointmentId' => $appointment->id, 'compact' => true, 'lockedExpr' => 'firmada'])

                            {{-- Botones: Guardar Borrador vs Firmar (o enlace a notas extras si ya está firmada) --}}
                            <div x-show="!firmada" class="grid grid-cols-2 gap-2 pt-1">
                                <button type="button"
                                        @click="submitSoap('draft')"
                                        :disabled="enviando"
                                        class="w-full bg-slate-100 hover:bg-slate-200 disabled:opacity-50 text-slate-800 font-bold text-xs py-2 px-2.5 rounded-lg transition border border-slate-300">
                                    <span x-text="enviando ? 'Guardando...' : '💾 Guardar Borrador'"></span>
                                </button>

                                <button type="button"
                                        @click="submitSoap('sign')"
                                        :disabled="enviando"
                                        class="w-full bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold text-xs py-2 px-2.5 rounded-lg transition shadow-sm">
                                    ✍️ Firmar Historia
                                </button>
                            </div>

                            <div x-show="firmada" x-cloak class="p-2.5 rounded-lg bg-blue-50 border border-blue-200 text-xs text-blue-800 text-center">
                                Historia firmada. Para agregar notas aclaratorias ve a 
                                <a href="{{ route('partner.appointments.clinical-record.show', $appointment->id) }}" target="_blank" class="underline font-bold">Historia Clínica de la Cita</a>.
                            </div>
                        </form>
                    </div>
                </div>

            @elseif ($isProfessional && $consultationEnded)

                {{-- Vista del doctor cuando la consulta ya terminó --}}
                <div class="bg-gray-50 rounded-xl border border-gray-200 p-5 text-center">
                    <svg class="w-16 h-16 mx-auto mb-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h4 class="font-semibold text-gray-700 mb-2">Consulta Finalizada</h4>
                    {{-- room-fin-consulta: las notas se escriben solo en la historia clínica de la cita (la ficha del paciente es de consulta) --}}
                    @if (!$appointment->patientHistory?->isClosed())
                        <p class="text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3 mb-4">
                            La historia clínica de esta consulta aún no está firmada. Complétala y fírmala desde la historia clínica de la cita.
                        </p>
                    @else
                        <p class="text-sm text-gray-600 mb-4">
                            Esta consulta ha sido completada. Si necesitas agregar notas aclaratorias, hazlo desde la historia clínica de la cita.
                        </p>
                    @endif
                    <a href="{{ route('partner.appointments.clinical-record.show', $appointment->id) }}"
                       class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition">
                         Ir a la Historia Clínica de la cita
                    </a>
                </div>

            @else

                {{-- Vista del paciente --}}
                <div class="bg-white rounded-xl shadow-md border border-gray-100 p-4 md:p-5">
                    <div class="p-4 bg-green-50 text-green-800 rounded-lg text-xs border border-green-200 flex flex-col sm:flex-row items-center gap-4">
                        
                        {{-- Imagen Redondeada de Espera Virtual --}}
                        <img src="{{ asset('images/logoAuth.jpg') }}" 
                            alt="Sala de espera virtual truedoctor" 
                            class="w-16 h-16 md:w-20 md:h-20 rounded-full object-cover border-2 border-white shadow-sm flex-shrink-0"
                            loading="lazy">

                        {{-- Texto Informativo --}}
                        <div>
                            <p class="font-semibold text-sm mb-1 text-green-900">Sala de Espera Virtual</p>
                            <p class="text-gray-600 leading-relaxed">Por seguridad de datos médicos, permanecerás aquí hasta que el doctor autorice tu ingreso a la videollamada.</p>
                        </div>

                    </div>
                </div>

            @endif
        </div>
    </div>

    {{-- ============================================ --}}
    {{-- TOAST DE AVISO: 5 MINUTOS ANTES DEL FIN --}}
    {{-- ============================================ --}}
    <div x-show="showTimeWarning"
         x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-8"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-8"
         class="fixed bottom-4 left-1/2 -translate-x-1/2 sm:left-auto sm:right-4 sm:translate-x-0 z-50 w-[calc(100%-2rem)] sm:w-96 max-w-md"
         @click="dismissWarning()">
        <div class="bg-gradient-to-r from-amber-500 to-orange-500 text-white rounded-2xl shadow-2xl p-4 flex items-start gap-3 border border-amber-400">
            <div class="flex-shrink-0 w-10 h-10 bg-white/20 rounded-full flex items-center justify-center pulse-ring">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-bold text-sm mb-0.5">⏰ Quedan 5 minutos</p>
                <p class="text-xs text-amber-50 leading-tight">
                    La consulta está por finalizar. Aprovecha para resolver las últimas dudas.
                </p>
            </div>
            <button @click.stop="dismissWarning()"
                    class="flex-shrink-0 w-6 h-6 flex items-center justify-center rounded-full bg-white/20 hover:bg-white/30 transition"
                    aria-label="Cerrar aviso">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Modal para subir archivos --}}
    @include('appointments.partials.room-files-modal', ['appointment' => $appointment])

    {{-- zoom-limpio: la sala usa solo el Zoom Video SDK (UI Toolkit autohospedado) --}}
    {{-- Sala nueva: Zoom Video SDK (solo citas con sesión "od-…") --}}
    @include('appointments.partials.video-sdk-room')

    
    <script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('telemedicineRoom', (config) => ({
            minutesRemaining: config.duration,
            timerText: 'Calculando...',
            timerClass: 'bg-blue-50 text-blue-700',
            startTime: null,
            endTime: null,
            finished: config.consultationEnded,
            notStartedYet: false,
            zoomInitialized: false,
            zoomJoining: false,
            zoomError: null,
            zoomErrorDetail: null,
            sessionSuperseded: false,
            roomBeat: null,
            showTimeWarning: false,
            warningDismissed: false,
            warningAutoHideTimer: null,

            get isEnding() {
                return this.startTime !== null && new Date() >= this.startTime && this.minutesRemaining < 5;
            },

            initRoom() {
                const cleanDate = String(config.date).trim();
                const cleanTime = String(config.startTime).trim();
                this.startTime = new Date(`${cleanDate}T${cleanTime}`);
                this.endTime = new Date(this.startTime.getTime());
                this.endTime.setMinutes(this.endTime.getMinutes() + parseInt(config.duration));
                this.notStartedYet = new Date() < this.startTime;
                
                this.startCountdown();
                this.listenToMeetingEnd();
                this.startRoomSessionGuard();
                
                // ✅ INICIALIZAR ZOOM CON ESPERA INTELIGENTE
                if (config.zoomStarted && !config.consultationEnded) {
                    this.initVideoSdk();
                }
            },

            setZoomError(message, detail = null) {
                this.zoomError = message;
                this.zoomErrorDetail = detail;
                this.zoomJoining = false;
                console.error('❌ Zoom:', message, detail || '');
            },

            retryZoom() {
                window.location.reload();
            },

            triggerTimeWarning() {
                if (this.warningDismissed) return;
                if (this.showTimeWarning) return;
                this.showTimeWarning = true;
                this.warningAutoHideTimer = setTimeout(() => {
                    this.showTimeWarning = false;
                }, 15000);
            },

            dismissWarning() {
                this.showTimeWarning = false;
                this.warningDismissed = true;
                if (this.warningAutoHideTimer) clearTimeout(this.warningAutoHideTimer);
            },

            // ── Sala nueva (Zoom Video SDK) ──────────────────────────────────────────────
            initVideoSdk() {
                if (this.zoomInitialized || this.zoomJoining || this.sessionSuperseded) return;

                const v = config.videoSdk || {};
                if (!v.token || !v.sessionName) {
                    this.setZoomError('No se pudo preparar la videollamada', 'Falta el token de la sesión. Recarga la página.');
                    return;
                }

                const container = this.$refs.zoomContainer || document.getElementById('meetingSDKElement');
                if (!container) {
                    this.setZoomError('Contenedor de video no encontrado');
                    return;
                }

                this.zoomJoining = true;
                this.zoomError = null;
                this.zoomErrorDetail = null;

                let attempts = 0;
                const start = () => {
                    if (this.sessionSuperseded) return;

                    if (!window.OpenDoctorVideoRoom || !window.OpenDoctorVideoRoom.ready()) {
                        if (attempts++ < 40) { setTimeout(start, 500); return; }
                        this.setZoomError(
                            'No se pudo cargar la videollamada. Recarga la página.',
                            'El componente de video no está disponible tras 20 segundos (¿bloqueador de contenido o red?).'
                        );
                        return;
                    }

                    // Cuando el componente ya dibujó su pantalla (vista previa o sala) se quita el aviso «Conectando…»
                    const drawn = setInterval(() => {
                        if (container.childElementCount > 0) { this.zoomJoining = false; clearInterval(drawn); }
                    }, 300);
                    const watchdog = setTimeout(() => {
                        clearInterval(drawn);
                        if (!this.zoomInitialized && !this.zoomError && container.childElementCount === 0) {
                            this.setZoomError(
                                'La videollamada no respondió después de 30 segundos',
                                'Revisa tu conexión a internet y que ningún bloqueador de contenido esté frenando la página.'
                            );
                        }
                    }, 30000);

                    window.OpenDoctorVideoRoom.join(container, {
                        token: v.token,
                        sessionName: v.sessionName,
                        userName: v.userName,
                    }, {
                        onJoined: () => {
                            clearTimeout(watchdog);
                            clearInterval(drawn);
                            this.zoomInitialized = true;
                            this.zoomJoining = false;
                            this.zoomError = null;
                            this.zoomErrorDetail = null;
                        },
                        onClosed: (info) => this.onVideoClosed(info),
                    }).catch((err) => {
                        clearTimeout(watchdog);
                        clearInterval(drawn);
                        const code = err && (err.errorCode ?? err.code);
                        const reason = err && (err.reason || err.message);
                        this.setZoomError(
                            'No se pudo conectar a la videollamada',
                            [code !== undefined ? `Código ${code}` : null, reason || null].filter(Boolean).join(' · ') || null
                        );
                    });
                };
                start();
            },

            // La sesión se cerró (salió el usuario, terminó el anfitrión o se cayó la conexión)
            onVideoClosed(info) {
                this.zoomInitialized = false;
                this.zoomJoining = false;
                if (this.finished || this.sessionSuperseded) return;

                const reason = String((info && info.reason) || '').toLowerCase();
                const byHost = reason.includes('host');
                const show = () => {
                    if (this.finished || this.sessionSuperseded) return;
                    this.setZoomError(
                        config.isProfessional ? 'Saliste de la videollamada' : (byHost ? 'El doctor terminó la videollamada' : 'La videollamada se cerró'),
                        config.isProfessional
                            ? 'Pulsa «Reintentar» para volver a entrar. Para dar por terminada la consulta usa «Finalizar Consulta».'
                            : 'Si la consulta continúa, pulsa «Reintentar» para volver a entrar.'
                    );
                };

                // Si la cita ya se completó, la verificación de estado despide al usuario: no se muestra el aviso
                fetch(config.statusUrl)
                    .then(res => res.json())
                    .then(d => {
                        if (d && (d.status === 'completed' || d.status === 'cancelled')) return;
                        show();
                    })
                    .catch(show);
            },

            startCountdown() {
                let interval = null;
                let warningTriggered = false;

                const updateTimer = () => {
                    const now = new Date();
                    if (now < this.startTime) {
                        this.minutesRemaining = config.duration;
                        this.notStartedYet = true;
                        const timeToStart = this.startTime - now;
                        const oneDayInMs = 24 * 60 * 60 * 1000;
                        if (timeToStart > oneDayInMs) {
                            const days = Math.ceil(timeToStart / oneDayInMs);
                            this.timerText = `Faltan ${days} ${days === 1 ? 'día' : 'días'}`;
                        } else {
                            const totalSeconds = Math.floor(timeToStart / 1000);
                            const hours = Math.floor(totalSeconds / 3600);
                            const minutes = Math.floor((totalSeconds % 3600) / 60);
                            const seconds = totalSeconds % 60;
                            const pad = (num) => String(num).padStart(2, '0');
                            this.timerText = `Inicia en: ${pad(hours)}h ${pad(minutes)}m ${pad(seconds)}s`;
                        }
                        this.timerClass = 'bg-blue-50 text-blue-600 border border-blue-100 animate-pulse font-semibold px-4 py-2 rounded-full';
                        return;
                    }

                    this.notStartedYet = false;
                    const difference = this.endTime - now;

                    if (difference <= 0) {
                        if (interval) clearInterval(interval);
                        this.timerText = 'Consulta finalizada';
                        this.timerClass = 'bg-red-100 text-red-700 border border-red-300 font-bold px-4 py-2 rounded-full';
                        this.minutesRemaining = 0;
                        this.finished = true;
                        this.forceCloseZoomMeeting();
                        return;
                    }

                    const totalSeconds = Math.floor(difference / 1000);
                    const minutes = Math.floor(totalSeconds / 60);
                    const seconds = totalSeconds % 60;
                    this.minutesRemaining = minutes;
                    this.timerText = `Tiempo restante: ${String(minutes).padStart(2, '0')}m ${String(seconds).padStart(2, '0')}s`;

                    if (minutes === 5 && !warningTriggered) {
                        warningTriggered = true;
                        this.triggerTimeWarning();
                    }

                    if (minutes < 5) {
                        this.timerClass = 'bg-red-50 text-red-600 font-bold animate-pulse border border-red-200 px-4 py-2 rounded-full';
                    } else if (minutes < 10) {
                        this.timerClass = 'bg-yellow-50 text-yellow-700 border border-yellow-200 px-4 py-2 rounded-full';
                    } else {
                        this.timerClass = 'bg-green-50 text-green-700 border border-green-200 font-medium px-4 py-2 rounded-full';
                    }
                };

                updateTimer();
                interval = setInterval(updateTimer, 1000);
            },

            forceCloseZoomMeeting() {
                fetch(config.endUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': config.csrf
                    }
                })
                .then(res => res.json())
                .then(data => {
                    this.finished = true;
                    // Sala nueva: el doctor termina la sesión para todos; el paciente solo sale
                    try { if (window.OpenDoctorVideoRoom && window.OpenDoctorVideoRoom.active()) window.OpenDoctorVideoRoom.end(); } catch (e) {}
                    setTimeout(() => { window.location.href = config.exitUrl; }, 2000);
                })
                .catch(err => {
                    console.error('Error al cerrar reunión:', err);
                    window.location.href = config.exitUrl;
                });
            },

            // ── Sesión única por persona y cita ──────────────────────────────────────────
            startRoomSessionGuard() {
                if (!config.roomSessionToken || !config.heartbeatUrl || this.finished) return;

                // Mismo navegador: aviso inmediato entre pestañas (el objeto va en window para que Alpine no lo envuelva en un Proxy)
                if ('BroadcastChannel' in window) {
                    window.__roomChannel = new BroadcastChannel('opendoctor-room-' + config.appointmentId);
                    window.__roomChannel.onmessage = (event) => {
                        if (event.data && event.data.type === 'claim' && event.data.token !== config.roomSessionToken) {
                            this.supersedeRoomSession('otra pestaña');
                        }
                    };
                    window.__roomChannel.postMessage({ type: 'claim', token: config.roomSessionToken });
                }

                // Otros navegadores o dispositivos: el servidor decide cuál es la sesión vigente
                const beat = () => {
                    if (this.sessionSuperseded) return;

                    fetch(config.heartbeatUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrf
                        },
                        body: JSON.stringify({ token: config.roomSessionToken }),
                    })
                    .then(res => (res.ok ? res.json() : null))
                    .then(data => {
                        if (data && data.active === false) {
                            this.supersedeRoomSession('otro dispositivo');
                        }
                    })
                    .catch(() => { /* un fallo de red no expulsa a nadie */ });
                };

                this.roomBeat = setInterval(beat, 5000);
            },

            supersedeRoomSession(origin) {
                if (this.sessionSuperseded) return;

                console.warn('⚠️ Sesión reemplazada desde ' + origin + ': se cierra esta.');
                this.sessionSuperseded = true;
                clearInterval(this.roomBeat);
                this.zoomJoining = false;

                // Salir de la reunión de Zoom y destruir el cliente para liberar cámara y micrófono
                try { if (window.OpenDoctorVideoRoom) window.OpenDoctorVideoRoom.leave(); } catch (e) {}
            },

            listenToMeetingEnd() {
                const checkStatusInterval = setInterval(() => {
                    fetch(config.statusUrl)
                        .then(res => res.json())
                        .then(data => {
                            // La página cargó en "esperando al doctor": en cuanto el doctor inicia la sala,
                            // se recarga para que se monte el SDK de Zoom (antes había que refrescar a mano).
                            if (!config.zoomStarted && data.zoom_started && !this.sessionSuperseded) {
                                clearInterval(checkStatusInterval);
                                window.location.reload();
                                return;
                            }

                            if (data.status === 'completed' || data.status === 'cancelled') {
                                clearInterval(checkStatusInterval);
                                this.finished = true;
                                this.timerText = 'Consulta terminada';
                                this.timerClass = 'bg-red-600 text-white font-bold animate-pulse px-4 py-2 rounded-full';
                                setTimeout(() => { window.location.href = config.exitUrl; }, 3000);
                            }
                        })
                        .catch(err => console.error('Error al verificar estado:', err));
                }, config.zoomStarted ? 5000 : 3000);
            },

            startConsultation() {
                fetch(config.startUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': config.csrf
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) location.reload();
                })
                .catch(err => console.error('Error:', err));
            }
        }));
    });
</script>
</x-guest-layout>