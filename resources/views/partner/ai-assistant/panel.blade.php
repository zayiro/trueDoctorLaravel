{{--
    chatmed-c: Asistente clínico IA del médico (compacto, se expande).
    Se incluye dentro de la vista de la cita. No renderiza nada si la función está apagada, si el usuario
    no es el médico de la cita, si la cita no admite el asistente o si ya pasó la hora de fin.
    Nunca lanza: cualquier error aquí deja la vista de la cita exactamente como estaba.
--}}
@php
    $odDoctorAiCfg = null;
    try {
        $odDoctorAiCfg = isset($appointment) ? app(\App\Services\DoctorAi\DoctorAiAccess::class)->panel(auth()->user(), $appointment) : null;
    } catch (\Throwable $e) {
        $odDoctorAiCfg = null;
    }
@endphp
@if ($odDoctorAiCfg)
<script>
    window.odDoctorAi = window.odDoctorAi || function (cfg) {
        return {
            cfg: cfg,
            open: false,
            loaded: false,
            live: cfg.startsIn <= 0,
            ended: false,
            sending: false,
            input: '',
            error: '',
            messages: [],
            remaining: cfg.max,
            max: cfg.max,
            left: cfg.endsIn,
            t0: Date.now(),
            timer: null,
            init() {
                this.tick();
                this.timer = setInterval(() => this.tick(), 1000);
            },
            tick() {
                const s = Math.floor((Date.now() - this.t0) / 1000);
                this.left = Math.max(0, this.cfg.endsIn - s);
                this.live = s >= this.cfg.startsIn && this.left > 0;
                if (this.left <= 0 && !this.ended) { this.close(); }
            },
            close() {
                this.ended = true; this.live = false; this.open = false;
                this.messages = []; this.input = '';
                if (this.timer) { clearInterval(this.timer); }
            },
            clock() {
                const m = Math.floor(this.left / 60), s = this.left % 60;
                return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            },
            headers() {
                return { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' };
            },
            async toggle() {
                this.open = !this.open;
                if (this.open && !this.loaded) { await this.load(); }
                this.scroll();
            },
            async load() {
                try {
                    const r = await fetch(this.cfg.stateUrl, { headers: this.headers(), credentials: 'same-origin' });
                    const d = await r.json();
                    if (d.ok) {
                        this.messages = d.messages || [];
                        this.remaining = d.remaining; this.max = d.max;
                        this.loaded = true;
                    } else if (d.code === 'after') { this.close(); }
                } catch (e) { /* sin red: se reintenta al abrir de nuevo */ }
            },
            async send() {
                const text = this.input.trim();
                if (!text || this.sending || this.remaining <= 0) { return; }
                this.error = ''; this.sending = true;
                this.messages.push({ role: 'user', content: text });
                this.input = ''; this.scroll();
                try {
                    const r = await fetch(this.cfg.messageUrl, { method: 'POST', headers: this.headers(), credentials: 'same-origin', body: JSON.stringify({ message: text }) });
                    const d = await r.json().catch(() => ({}));
                    if (d.ok) {
                        this.messages.push({ role: 'assistant', content: d.reply });
                        this.remaining = d.remaining;
                    } else {
                        this.messages.pop();
                        this.input = text;
                        this.error = d.message || 'No pude responder ahora. Intenta de nuevo.';
                        if (typeof d.remaining === 'number') { this.remaining = d.remaining; }
                        if (d.code === 'after') { this.close(); }
                    }
                } catch (e) {
                    this.messages.pop();
                    this.input = text;
                    this.error = 'Sin conexión. Intenta de nuevo.';
                }
                this.sending = false; this.scroll();
            },
            scroll() { this.$nextTick(() => { const b = this.$refs.box; if (b) { b.scrollTop = b.scrollHeight; } }); },
        };
    };
</script>

<section x-data="odDoctorAi({{ \Illuminate\Support\Js::from($odDoctorAiCfg) }})" x-show="live && !ended" x-cloak
         class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm mb-6">
    <button type="button" @click="toggle()" class="w-full flex items-center justify-between gap-2 text-left">
        <span class="font-semibold text-gray-900 text-sm uppercase">🩺 Asistente clínico IA</span>
        <span class="text-xs text-gray-500">
            <span x-text="remaining + ' de ' + max + ' preguntas'"></span> ·
            <span x-text="'cierra en ' + clock()"></span>
            <span x-text="open ? ' ▲' : ' ▼'"></span>
        </span>
    </button>

    <div x-show="open" x-cloak class="mt-3 space-y-3">
        <p class="rounded-lg bg-amber-50 text-amber-900 border border-amber-200 px-3 py-2 text-xs leading-relaxed">
            {{-- REVISAR CON ABOGADO --}}
            Apoyo de referencia: no sustituye tu criterio clínico. No escribas el nombre ni el documento del paciente.
            Esta conversación no se guarda en la historia clínica y se borra al terminar la cita.
        </p>

        <div x-ref="box" class="max-h-72 overflow-y-auto space-y-3 rounded-lg border border-gray-200 p-3">
            <p x-show="messages.length === 0" class="text-sm text-gray-500">
                Pregunta sobre medicamentos, diagnóstico diferencial o contrasta tu hipótesis. Solo temas de medicina clínica.
            </p>
            <template x-for="(m, i) in messages" :key="i">
                <div class="flex" :class="m.role === 'user' ? 'justify-end' : 'justify-start'">
                    <div class="max-w-[85%] rounded-2xl px-3 py-2 text-sm whitespace-pre-line leading-relaxed"
                         :class="m.role === 'user' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-800'"
                         x-text="m.content"></div>
                </div>
            </template>
            <p x-show="sending" class="text-xs text-slate-400">Pensando…</p>
        </div>

        <p x-show="error" x-text="error" class="rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700"></p>

        <div x-show="remaining > 0" class="flex items-end gap-2">
            <textarea x-model="input" rows="2" :maxlength="cfg.maxChars" placeholder="Escribe tu pregunta clínica…"
                      @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); send(); }"
                      class="w-full rounded-lg border-gray-300 text-sm"></textarea>
            <button type="button" @click="send()" :disabled="sending || !input.trim()"
                    class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-medium text-white transition hover:bg-blue-700 disabled:opacity-50">Enviar</button>
        </div>
        <p x-show="remaining <= 0" class="text-xs text-gray-500">Usaste todas las preguntas del asistente en esta cita.</p>
    </div>
</section>
@endif
