{{--
    Selector de formato + campos de la nota clínica (formatos-nota-clinica).
    Variables: $history (PatientHistory|null), $appointmentId (int|null),
    $compact (bool, opcional: versión angosta para la sala de telemedicina),
    $lockedExpr (string, opcional: expresión Alpine del padre que bloquea los campos, p. ej. 'firmada').
    Los formatos salen de config/clinical_notes.php: agregar uno allí lo hace aparecer aquí sin tocar esta vista.
--}}
@php
    $odFmt     = \App\Support\ClinicalNotes\ClinicalNoteFormats::class;
    $odFormats = $odFmt::all();
    $odHistory = $history ?? null;
    $odApptId  = isset($appointmentId) && $appointmentId !== '' ? (int) $appointmentId : null;

    $odHasContent = $odHistory && ($odHistory->note_data || $odHistory->soap_subjective || $odHistory->soap_objective || $odHistory->soap_assessment || $odHistory->soap_plan);
    $odDoctor     = auth()->check() ? \App\Models\Doctor::where('user_id', auth()->id())->first() : null;
    $odSuggested  = $odFmt::suggest($odDoctor, null, $odApptId);
    $odSelected   = old('note_format') ?: ($odHasContent ? $odFmt::keyFrom($odHistory->note_format ?? null) : $odSuggested);
    $odSelected   = $odFmt::keyFrom($odSelected);
    $odFilled     = (bool) old('ai_assisted', $odHistory?->ai_assisted ?? false) && $odHasContent;

    $odCompact = (bool) ($compact ?? false);
    $odLocked  = isset($lockedExpr) && preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', (string) $lockedExpr) ? $lockedExpr : 'false';

    $odCfg = ['selected' => $odSelected, 'filled' => $odFilled];
@endphp

@if ($odCompact)
<style>
    .od-nf-compact textarea{font-size:.75rem;line-height:1.1rem;padding:.5rem .6rem}
    .od-nf-compact select{font-size:.75rem;width:100%}
    .od-nf-compact label,.od-nf-compact p{font-size:.7rem}
</style>
@endif
<div x-data="odNoteFormat({{ \Illuminate\Support\Js::from($odCfg) }})" class="space-y-4 {{ $odCompact ? 'od-nf-compact' : '' }}">

    <input type="hidden" name="note_format" :value="format" value="{{ $odSelected }}">
    <input type="hidden" name="ai_mode" data-ai-mode value="{{ $odFilled ? old('ai_mode', $odHistory?->ai_mode) : '' }}">
    <input type="hidden" name="ai_language" data-ai-language value="{{ $odFilled ? old('ai_language', $odHistory?->ai_language) : '' }}">

    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Formato de la nota</label>
        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
            <select data-note-select @change="change($event)" :disabled="filled || ({{ $odLocked }})"
                    class="w-full sm:w-auto rounded-xl border-slate-200 text-sm font-semibold text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100">
                @foreach ($odFormats as $odKey => $odDef)
                    <option value="{{ $odKey }}" {{ $odKey === $odSelected ? 'selected' : '' }}>{{ $odDef['label'] }}</option>
                @endforeach
            </select>
            <button type="button" x-show="filled && !({{ $odLocked }})" x-cloak @click="discard()"
                    class="text-xs font-bold text-rose-700 underline text-left">
                Descartar borrador y cambiar de formato
            </button>
        </div>
        <p class="text-xs text-slate-400 mt-1.5">
            @if (! $odHasContent && $odSelected === $odSuggested)
                Formato sugerido según la especialidad y si es la primera consulta con este paciente. Puedes cambiarlo.
            @else
                Puedes cambiar de formato mientras no hayas firmado; al cambiar se descarta lo ya escrito.
            @endif
        </p>
        <p x-show="msg" x-cloak x-text="msg" class="text-xs font-semibold text-amber-700 mt-1.5"></p>
    </div>

    @foreach ($odFormats as $odKey => $odDef)
        <div data-fmt="{{ $odKey }}" x-show="format === '{{ $odKey }}'" @if ($odKey !== $odSelected) x-cloak style="display:none" @endif class="space-y-4">
            <div class="flex items-center gap-3">
                <span class="text-xs font-black text-slate-400 uppercase tracking-widest">Historia clínica: {{ $odDef['label'] }}</span>
                <div class="flex-1 h-px bg-slate-100"></div>
            </div>

            @foreach ($odDef['fields'] as $odField)
                @php
                    $odName  = $odFmt::inputName($odKey, $odField);
                    $odLegacy = $odFmt::isLegacy($odKey);
                    $odStored = $odLegacy
                        ? ($odHistory?->{$odField['input']} ?? '')
                        : (($odHistory && $odHistory->note_format === $odKey) ? ($odHistory->note_data[$odField['key']] ?? '') : '');
                    $odOld    = $odLegacy ? old($odName, $odStored) : old('note_data.' . $odField['key'], $odStored);
                    $odReq    = ($odField['required'] ?? false);
                @endphp
                <div class="rounded-xl border border-slate-200 overflow-hidden">
                    <div class="bg-slate-50 px-4 py-2 border-b border-slate-200 flex items-center gap-2">
                        @if (! empty($odField['badge']))
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white text-xs font-black flex items-center justify-center flex-shrink-0">{{ $odField['badge'] }}</span>
                        @endif
                        <div>
                            <p class="text-xs font-semibold text-slate-700">
                                {{ $odField['label'] }}
                                @if ($odReq) <span class="text-red-600">*</span> @endif
                            </p>
                            @if (! empty($odField['hint']))
                                <p class="text-xs text-slate-400">{{ $odField['hint'] }}</p>
                            @endif
                        </div>
                    </div>
                    <textarea name="{{ $odName }}" data-note-input data-key="{{ $odField['key'] }}" data-label="{{ $odField['label'] }}"
                              rows="{{ $odField['rows'] ?? 3 }}"
                              @if ($odReq === 'always') required @endif
                              :disabled="format !== '{{ $odKey }}' || ({{ $odLocked }})"
                              @if (! empty($odField['placeholder'])) placeholder="{{ $odField['placeholder'] }}" @endif
                              class="block w-full border-0 text-sm text-slate-700 placeholder-slate-300 focus:ring-0 p-4 resize-none">{{ $odOld }}</textarea>
                    @error($odLegacy ? $odName : 'note_data.' . $odField['key'])
                        <p class="text-xs text-red-500 mt-1 px-4 pb-2">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>
    @endforeach
</div>

<script>
    window.odNoteFormat = window.odNoteFormat || function (cfg) {
        return {
            format: cfg.selected,
            prev: cfg.selected,
            filled: !!cfg.filled,
            msg: '',

            init() {
                const self = this;
                // Puente para el Scribe IA (consultation-scribe-script).
                window.ODNotes = {
                    current: function () { return self.format; },
                    markFilled: function () { self.filled = true; self.$dispatch('od-note-ai-filled'); },
                    apply: function (data) { return self.applyAI(data); },
                    setField: function (key, text, mode) { return self.setField(key, text, mode); },
                };
            },

            inputs(fmt) {
                return Array.from(this.$root.querySelectorAll('[data-fmt="' + fmt + '"] [data-note-input]'));
            },
            hasContent() {
                return this.inputs(this.format).some(function (el) { return (el.value || '').trim() !== ''; });
            },
            clear(fmt) {
                this.inputs(fmt).forEach(function (el) { el.value = ''; });
            },
            scribeBusy() {
                try {
                    const el = document.querySelector('[x-data^="consultationScribe"]');
                    if (!el || !window.Alpine) { return false; }
                    const st = window.Alpine.$data(el).state;
                    return ['recording', 'uploading', 'transcribing', 'structuring'].indexOf(st) !== -1;
                } catch (e) { return false; }
            },
            revert(ev) {
                ev.target.value = this.prev;
            },

            change(ev) {
                const next = ev.target.value;
                if (next === this.format) { return; }
                if (this.filled) {
                    this.revert(ev);
                    this.msg = 'La IA ya llenó esta nota. Usa «Descartar borrador y cambiar de formato».';
                    return;
                }
                if (this.scribeBusy()) {
                    this.revert(ev);
                    this.msg = 'Espera a que termine la grabación o el procesamiento del audio para cambiar de formato.';
                    return;
                }
                if (this.hasContent() && !confirm('Al cambiar de formato se descarta lo que ya escribiste. ¿Continuar?')) {
                    this.revert(ev);
                    return;
                }
                this.clear(this.format);
                this.format = next;
                this.prev = next;
                this.msg = '';
            },

            discard() {
                if (!confirm('Se descartará todo lo escrito y lo generado por la IA en esta nota. ¿Continuar?')) { return; }
                this.clear(this.format);
                this.filled = false;
                this.msg = '';
                this.$dispatch('od-note-ai-discarded');
                this.setAiMeta('', '');
                const form = this.$root.closest('form');
                const cb = form ? form.querySelector('#ai_assisted_checkbox') : null;
                if (cb) { cb.checked = false; }
                const hid = form ? form.querySelector('input[name="ai_assisted"][type="hidden"]') : null;
                if (hid && hid.id !== 'ai_assisted_checkbox') { hid.value = '0'; }
            },

            // Resultado del Scribe (cualquier formato, SOAP incluido). Solo llena campos VACÍOS: lo que el médico ya
            // escribió no se pisa; esos campos se devuelven como propuestas para que él decida (añadir, reemplazar o ignorar).
            applyAI(data) {
                const fmt = data.note_format || this.format;
                const hadContent = fmt === this.format && this.hasContent();
                this.format = fmt;
                this.prev = fmt;
                this.msg = '';
                const root = this.$root;
                const sel = root.querySelector('[data-note-select]');
                if (sel) { sel.value = fmt; }
                const skipped = [];
                let applied = 0;
                const fields = data.fields || {};
                Object.keys(fields).forEach(function (k) {
                    const text = String(fields[k] || '').trim();
                    if (!text) { return; }
                    const el = root.querySelector('[data-fmt="' + fmt + '"] [data-key="' + k + '"]');
                    if (!el) { return; }
                    const cur = (el.value || '').trim();
                    if (cur === '') { el.value = text; applied++; }
                    else if (cur !== text) { skipped.push({ key: k, label: el.getAttribute('data-label') || k, text: text }); }
                });
                const form = root.closest('form');
                if (form) {
                    const cie = form.querySelector('[name="cie10_code"]');
                    if (cie && data.cie10_code && (cie.value || '').trim() === '') { cie.value = data.cie10_code; }
                    const et = form.querySelector('[name="entry_type"]');
                    if (et && data.entry_type && !hadContent) { et.value = data.entry_type; }
                }
                if (applied > 0) { this.markAiFilled(); this.setAiMeta(data.mode, data.language); }
                return { applied: applied, skipped: skipped };
            },

            setAiMeta(mode, lang) {
                const m = this.$root.querySelector('[data-ai-mode]');
                const l = this.$root.querySelector('[data-ai-language]');
                if (m) { m.value = mode || ''; }
                if (l) { l.value = lang || ''; }
            },

            markAiFilled() {
                this.filled = true;
                this.$dispatch('od-note-ai-filled');
                const form = this.$root.closest('form');
                const cb = form ? form.querySelector('#ai_assisted_checkbox') : null;
                if (cb) { cb.checked = true; }
                const badge = document.getElementById('ai-assisted-badge');
                if (badge) { badge.style.display = ''; }
            },

            // Decisión del médico sobre una propuesta de la IA para un campo que ya tenía texto.
            setField(key, text, mode) {
                const el = this.$root.querySelector('[data-fmt="' + this.format + '"] [data-key="' + key + '"]');
                if (!el) { return false; }
                el.value = mode === 'append' ? ((el.value || '').replace(/\s+$/, '') + '\n\n' + text) : text;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                if (!this.filled) { this.markAiFilled(); }
                return true;
            },
        };
    };
</script>
