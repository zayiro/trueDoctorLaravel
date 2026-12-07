{{--
    Escriba con IA (componente). Uso: <x-ai-scribe :appointment="$appointment" />
    La lógica vive en App\View\Components\AiScribe y la regla de acceso en App\Services\Plans\AiScribeAccess.
    El script del escriba se carga una sola vez por página, aunque pongas el componente varias veces.
--}}
<div @class(['mb-6 bg-white rounded-xl shadow-md border border-gray-100 p-5' => $card])>

    @if ($reason === \App\Services\Plans\AiScribeAccess::OK)

        @once
            {{-- El script del escriba lee el token CSRF de esta meta; algunos layouts no la traen. --}}
            <script>
                if (!document.querySelector('meta[name="csrf-token"]')) {
                    var m = document.createElement('meta'); m.name = 'csrf-token'; m.content = @js(csrf_token()); document.head.appendChild(m);
                }
            </script>
            @include('partner.patients.partials.consultation-scribe-script')
        @endonce

        <div x-data="consultationScribe(@js($config))">
            <h3 class="font-bold text-gray-700 text-sm uppercase tracking-wider mb-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M19 11a7 7 0 01-14 0m7 7v3m-3.5 0h7M12 14a3 3 0 003-3V5a3 3 0 10-6 0v6a3 3 0 003 3z"/>
                </svg>
                Asistente IA
            </h3>
            @if ($quota)
                <p style="margin:-4px 0 8px;font-size:11px;color:#6b7280">Te quedan <strong>{{ $quota['remaining_minutes'] }}</strong> de {{ $quota['limit_minutes'] }} min de escriba este mes{{ $quota['account_type'] === 'clinic' ? ' (cupo de la clínica)' : '' }}.</p>
            @endif

            <div x-show="state === 'idle'" data-scribe-options class="grid grid-cols-2 gap-2 mb-2">
                <label class="text-[11px] font-semibold text-gray-600">Idioma de la nota
                    <select x-model="language" @change="persistPrefs()" class="mt-0.5 w-full rounded-lg border-gray-200 text-xs py-1">
                        <option value="es">Español</option>
                        <option value="en">English</option>
                    </select>
                </label>
                <label class="text-[11px] font-semibold text-gray-600">Modo
                    <select x-model="mode" @change="persistPrefs()" class="mt-0.5 w-full rounded-lg border-gray-200 text-xs py-1">
                        <option value="consultation">Consulta (con el paciente)</option>
                        <option value="dictation">Dictado (solo tú)</option>
                    </select>
                </label>
            </div>

            <template x-if="state === 'idle'">
                <button type="button" @click="startRecording()"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm py-2 px-3 rounded-lg transition inline-flex items-center justify-center gap-2 shadow-lg">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/></svg>
                    Iniciar grabación
                </button>
            </template>

            {{-- scribe-consentimiento: el médico confirma que el paciente aceptó la grabación. REVISAR CON ABOGADO (texto). --}}
            <template x-if="state === 'consent'">
                <div class="rounded-lg border border-blue-100 bg-blue-50 p-3 text-xs text-blue-900 space-y-2">
                    <p class="font-bold">Antes de grabar</p>
                    <p x-show="mode === 'consultation'">Explícale al paciente que la consulta se grabará para transcribirla con IA y redactar la nota, y pídele su autorización.</p>
                    <p x-show="mode === 'dictation'">Vas a dictar tu nota: el audio solo se usa para transcribirlo con IA y redactar la nota. Si el paciente está presente, infórmale que usas IA para redactar su nota clínica.</p>
                    <label class="flex items-start gap-2 font-medium">
                        <input type="checkbox" x-model="consentChecked" class="mt-0.5">
                        <span x-show="mode === 'consultation'">Confirmo que el paciente fue informado y aceptó la grabación de esta consulta.</span>
                        <span x-show="mode === 'dictation'">Confirmo que usaré IA para transcribir mi dictado y que el paciente fue informado de que se usa IA para redactar su nota clínica.</span>
                    </label>
                    <p class="text-red-700" x-show="errorMessage" x-text="errorMessage"></p>
                    <div class="flex gap-2">
                        <button type="button" @click="confirmConsent()" :disabled="!consentChecked || consentSaving"
                                :style="(!consentChecked || consentSaving) ? 'opacity:.5;cursor:not-allowed' : ''"
                                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs py-2 px-3 rounded-lg transition">
                            Confirmar e iniciar grabación
                        </button>
                        <button type="button" @click="cancelConsent()"
                                class="bg-white border border-gray-300 text-gray-700 text-xs py-2 px-3 rounded-lg">
                            Cancelar
                        </button>
                    </div>
                </div>
            </template>

            <template x-if="state === 'recording'">
                <div class="space-y-2">
                    <p class="text-xs text-gray-700 flex items-center gap-2 font-medium">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                        </span>
                        Grabando: <span x-text="elapsedLabel" class="font-mono"></span>
                    </p>
                    <button type="button" @click="stopRecording()"
                            class="w-full bg-red-600 hover:bg-red-700 text-white font-bold text-xs py-2 px-3 rounded-lg transition">
                        Detener y generar nota
                    </button>
                </div>
            </template>

            <template x-if="state === 'uploading' || state === 'transcribing' || state === 'structuring'">
                <div class="flex items-center gap-2 text-xs text-gray-600">
                    <svg class="animate-spin h-3 w-3 text-blue-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span x-text="statusLabel"></span>
                </div>
            </template>

            <template x-if="state === 'ready'">
                <div class="space-y-2">
                    <div class="rounded-lg bg-green-50 border border-green-200 p-2 text-xs text-green-800 font-medium flex items-center justify-between">
                        <span x-text="appliedCount > 0 ? '✓ Nota generada — revisa los campos de la nota abajo.' : 'La IA generó la nota, pero tus campos ya tenían texto: decide abajo qué hacer con cada propuesta.'"></span>
                        <button type="button" @click="reset()" class="text-green-700 underline ml-2">Grabar otra vez</button>
                    </div>

                    {{-- Campos que el médico ya había escrito: la IA no los pisa; él decide. --}}
                    <template x-if="skipped.length > 0">
                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-2 text-xs text-amber-900 space-y-2">
                            <p class="font-bold">La IA propuso texto para campos que ya tenían contenido. No se tocaron.</p>
                            <template x-for="(s, i) in skipped" :key="s.key">
                                <div class="rounded bg-white border border-amber-100 p-2 space-y-1">
                                    <p class="font-semibold" x-text="s.label"></p>
                                    <p class="text-gray-700 whitespace-pre-line" x-text="s.text"></p>
                                    <div class="flex gap-2">
                                        <button type="button" @click="resolveSkipped(i, 'append')" class="underline font-bold text-blue-700">Añadir al final</button>
                                        <button type="button" @click="resolveSkipped(i, 'replace')" class="underline font-bold text-red-700">Reemplazar</button>
                                        <button type="button" @click="resolveSkipped(i, 'ignore')" class="underline text-gray-600">Ignorar</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>

            <template x-if="state === 'error' || state === 'upload_failed'">
                <div class="rounded-lg bg-red-50 border border-red-200 p-2 text-xs text-red-700 space-y-2">
                    <p x-text="errorMessage"></p>
                    <p x-show="hasRecording" class="text-gray-600">Tu grabación sigue guardada en este navegador (se borra sola a las 24 horas).</p>
                    <div class="flex gap-2">
                        <button type="button" x-show="hasRecording && retryable" @click="retryUpload()"
                                class="flex-1 bg-red-600 hover:bg-red-700 text-white text-xs py-1 px-2 rounded transition">
                            Reintentar con la misma grabación
                        </button>
                        <button type="button" x-show="!hasRecording" @click="reset()"
                                class="flex-1 bg-red-600 hover:bg-red-700 text-white text-xs py-1 px-2 rounded transition">
                            Cerrar
                        </button>
                        <button type="button" x-show="hasRecording" @click="discardRecording()"
                                class="bg-white border border-red-300 text-red-700 text-xs py-1 px-2 rounded">
                            Descartar grabación
                        </button>
                    </div>
                </div>
            </template>
        </div>

    @elseif ($reason === \App\Services\Plans\AiScribeAccess::QUOTA)

        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 space-y-1">
            <p class="font-bold">Asistente IA</p>
            <p>{{ ($quota['account_type'] ?? '') === 'clinic' ? 'Tu clínica alcanzó' : 'Alcanzaste' }} el tope de {{ $quota['limit_minutes'] ?? '' }} minutos de escriba de este mes. Se renueva el {{ $quota['resets_text'] ?? 'día 1 del próximo mes' }}.</p>
            <p>Mientras tanto, completa la nota con el formulario: sigue disponible en tu plan.</p>
        </div>

    @elseif ($reason === \App\Services\Plans\AiScribeAccess::NOT_PAID_ONLINE)

        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 space-y-1">
            <p class="font-bold">Asistente IA</p>
            <p>{{ \App\Services\Plans\AiScribeAccess::message($reason) }}</p>
            @if ($context === 'record')
                <p>Para usarlo en tus citas presenciales, activa el cobro en línea en tu servicio.</p>
            @endif
            <p>Mientras tanto, completa la nota con el formulario: sigue disponible en tu plan.</p>
        </div>

    @else

        <div class="rounded-lg border border-blue-100 bg-blue-50 p-3 text-xs text-blue-900 space-y-1">
            <p class="font-bold">Asistente IA con dictado</p>
            <p>Graba la consulta y deja que la IA llene la nota clínica en el formato que elijas. Disponible en los planes de pago.</p>
            <p>Mientras tanto, completa el formulario de abajo con el formato que prefieras: sigue incluido en tu plan.</p>
            <a href="{{ route('plans.index') }}" target="_blank" rel="noopener" class="inline-block font-bold underline">Ver planes</a>
        </div>

    @endif
</div>
