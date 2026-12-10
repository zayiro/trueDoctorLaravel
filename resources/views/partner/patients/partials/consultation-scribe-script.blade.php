<script>
    // Escriba IA — lado del navegador.
    // La grabación vive en IndexedDB desde que se detiene hasta que la nota está lista en el formulario:
    // si algo falla (red, transcripción, estructuración) se puede reintentar con la MISMA grabación.
    // Una grabación sin terminar se borra sola a las 24 h. El texto que el médico ya escribió nunca se pisa.

    // Formatos que prueba MediaRecorder, en orden (Chrome/Firefox: webm/ogg; Safari: mp4).
    const AIScribeAudio = {
        candidates: ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus', 'audio/ogg'],
        pickMime() {
            if (typeof MediaRecorder === 'undefined') return '';
            for (const m of this.candidates) {
                try { if (MediaRecorder.isTypeSupported(m)) return m; } catch (e) {}
            }
            return '';
        },
        baseMime(mime) { return (mime || 'audio/webm').split(';')[0]; },
        extension(mime) {
            const m = (mime || '').toLowerCase();
            if (m.includes('mp4')) return 'm4a';
            if (m.includes('ogg')) return 'ogg';
            if (m.includes('wav')) return 'wav';
            return 'webm';
        },
    };

    // Helper de IndexedDB para el AI Scribe.
    const AIScribeStorage = window.__odScribeStorage || (() => {
        const DB_NAME = 'opendoctor_ai_scribe';
        const STORE_NAME = 'pending_recordings';
        const DB_VERSION = 1;

        function openDb() {
            return new Promise((resolve, reject) => {
                const req = indexedDB.open(DB_NAME, DB_VERSION);

                req.onupgradeneeded = (event) => {
                    const db = event.target.result;
                    if (!db.objectStoreNames.contains(STORE_NAME)) {
                        const store = db.createObjectStore(STORE_NAME, { keyPath: 'id' });
                        store.createIndex('patientId', 'patientId', { unique: false });
                    }
                };

                req.onsuccess = () => resolve(req.result);
                req.onerror = () => reject(req.error);
            });
        }

        async function save(record) {
            const db = await openDb();
            return new Promise((resolve, reject) => {
                const tx = db.transaction(STORE_NAME, 'readwrite');
                tx.objectStore(STORE_NAME).put(record);
                tx.oncomplete = () => resolve(record);
                tx.onerror = () => reject(tx.error);
            });
        }

        async function remove(id) {
            const db = await openDb();
            return new Promise((resolve, reject) => {
                const tx = db.transaction(STORE_NAME, 'readwrite');
                tx.objectStore(STORE_NAME).delete(id);
                tx.oncomplete = () => resolve();
                tx.onerror = () => reject(tx.error);
            });
        }

        async function getAll() {
            const db = await openDb();
            return new Promise((resolve, reject) => {
                const tx = db.transaction(STORE_NAME, 'readonly');
                const req = tx.objectStore(STORE_NAME).getAll();
                req.onsuccess = () => resolve(req.result || []);
                req.onerror = () => reject(req.error);
            });
        }

        async function get(id) {
            const db = await openDb();
            return new Promise((resolve, reject) => {
                const tx = db.transaction(STORE_NAME, 'readonly');
                const req = tx.objectStore(STORE_NAME).get(id);
                req.onsuccess = () => resolve(req.result || null);
                req.onerror = () => reject(req.error);
            });
        }

        async function update(id, patch) {
            const rec = await get(id);
            if (!rec) return null;
            return save(Object.assign(rec, patch));
        }

        return { save, remove, getAll, get, update };
    })();

    const AI_SCRIBE_KEEP_MS = 24 * 60 * 60 * 1000;   // una grabación sin terminar se borra a las 24 h
    const AI_SCRIBE_RESUME_MS = 14 * 60 * 1000;      // el resultado del servidor dura 15 min

    // Última elección del médico (solo comodidad de este navegador; si el navegador no deja guardar, usa los valores por defecto).
    const AIScribePrefs = {
        get(key, allowed, fallback) {
            try { const v = window.localStorage.getItem('od_scribe_' + key); return allowed.indexOf(v) >= 0 ? v : fallback; } catch (e) { return fallback; }
        },
        set(key, value) {
            try { window.localStorage.setItem('od_scribe_' + key, value); } catch (e) {}
        },
    };

    document.addEventListener('alpine:init', () => {
        Alpine.data('consultationScribe', ({ patientId, appointmentId, uploadUrl, statusUrlBase, notifyPendingUrl, recordingId, consentUrl, consents }) => ({
            state: 'idle',
            startingRecording: false,   // anti doble clic: una sola grabadora a la vez
            mediaRecorder: null,
            chunks: [],
            mimeType: '',
            startedAt: null,
            elapsedLabel: '00:00',
            timerInterval: null,
            pollInterval: null,
            errorMessage: '',
            retryable: true,
            skipped: [],
            appliedCount: 0,
            uploadAttempts: 0,
            maxAutoRetries: 3,
            jobToken: null,
            recordingId: recordingId,
            consents: Object.assign({ consultation: false, dictation: false }, consents || {}),
            language: AIScribePrefs.get('language', ['es', 'en'], 'es'),
            mode: AIScribePrefs.get('mode', ['consultation', 'dictation'], 'consultation'),
            get hasConsent() { return !!this.consents[this.mode]; },
            persistPrefs() {
                if (['es', 'en'].indexOf(this.language) < 0) { this.language = 'es'; }
                if (['consultation', 'dictation'].indexOf(this.mode) < 0) { this.mode = 'consultation'; }
                AIScribePrefs.set('language', this.language);
                AIScribePrefs.set('mode', this.mode);
            },
            consentChecked: false,
            consentSaving: false,

            get statusLabel() {
                return {
                    uploading: 'Subiendo audio...',
                    transcribing: 'Transcribiendo...',
                    structuring: 'Redactando nota...',
                }[this.state] || 'Procesando...';
            },

            get hasRecording() {
                return this.chunks.length > 0;
            },

            csrf() {
                return document.querySelector('meta[name="csrf-token"]')?.content || '';
            },

            async init() {
                try {
                    // Higiene: grabaciones de más de 24 h ya no sirven y no deben quedar en el navegador.
                    for (const r of await AIScribeStorage.getAll()) {
                        if (Date.now() - (r.savedAt || 0) > AI_SCRIBE_KEEP_MS) await AIScribeStorage.remove(r.id);
                    }
                    const rec = await AIScribeStorage.get(this.recordingId);
                    if (!rec) return;

                    this.mimeType = rec.mime || 'audio/webm';
                    this.chunks = (rec.chunkBuffers || []).map(buf => new Blob([buf], { type: AIScribeAudio.baseMime(this.mimeType) }));
                    this.uploadAttempts = rec.attempts || 0;

                    if (rec.status === 'processing' && rec.jobToken && (Date.now() - (rec.jobAt || 0)) < AI_SCRIBE_RESUME_MS) {
                        this.jobToken = rec.jobToken;
                        this.state = 'transcribing';
                        this.pollStatus(rec.jobToken);
                        return;
                    }

                    this.retryable = true;
                    this.state = 'upload_failed';
                    this.errorMessage = 'Tienes una grabación anterior que no se terminó de procesar. Reintenta con la misma grabación.';
                } catch (e) {}
            },

            async startRecording() {
                // Mientras Chrome espera el permiso del micrófono el botón seguía activo: cada clic arrancaba otra grabadora
                // y sus pedazos se mezclaban en un audio corrupto. Solo una a la vez.
                if (this.startingRecording || this.state === 'recording' || (this.mediaRecorder && this.mediaRecorder.state === 'recording')) return;
                this.startingRecording = true;
                try {
                    await this.startRecordingNow();
                } finally {
                    this.startingRecording = false;
                }
            },

            async startRecordingNow() {
                // scribe-consentimiento: sin la confirmación del médico no se graba
                if (!this.hasConsent) { this.errorMessage = ''; this.consentChecked = false; this.state = 'consent'; return; }
                if (typeof MediaRecorder === 'undefined' || !navigator.mediaDevices) {
                    this.errorMessage = 'Este navegador no permite grabar audio. Usa Chrome, Edge, Firefox o Safari actualizados.';
                    this.retryable = false;
                    this.state = 'error';
                    return;
                }
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    this.chunks = [];
                    this.uploadAttempts = 0;
                    this.skipped = [];
                    const wanted = AIScribeAudio.pickMime();
                    this.mediaRecorder = wanted ? new MediaRecorder(stream, { mimeType: wanted }) : new MediaRecorder(stream);
                    this.mimeType = this.mediaRecorder.mimeType || wanted || 'audio/webm';

                    this.mediaRecorder.ondataavailable = (e) => {
                        if (e.data.size > 0) this.chunks.push(e.data);
                    };

                    this.mediaRecorder.onstop = async () => {
                        stream.getTracks().forEach(track => track.stop());
                        await this.persistRecording('recorded');
                        this.uploadAudio();
                    };

                    this.mediaRecorder.start(30000);
                    this.startedAt = Date.now();
                    this.state = 'recording';
                    this.timerInterval = setInterval(() => this.updateElapsed(), 1000);
                } catch (err) {
                    this.errorMessage = 'No se pudo acceder al micrófono. Revisa los permisos.';
                    this.retryable = false;
                    this.state = 'error';
                }
            },

            async confirmConsent() {
                if (!this.consentChecked || this.consentSaving || this.startingRecording) return;
                this.consentSaving = true;
                this.errorMessage = '';
                try {
                    const res = await fetch(consentUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrf(),
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ appointment_id: appointmentId, confirm: true, mode: this.mode }),
                    });
                    if (!res.ok) throw new Error('consent');
                    this.consents[this.mode] = true;
                } catch (e) {
                    this.consentSaving = false;
                    this.errorMessage = 'No se pudo guardar la confirmación. Inténtalo de nuevo.';
                    return;
                }
                this.consentSaving = false;
                await this.startRecording();
            },

            cancelConsent() {
                this.state = 'idle';
                this.errorMessage = '';
                this.consentChecked = false;
            },

            stopRecording() {
                clearInterval(this.timerInterval);
                this.state = 'uploading';
                this.mediaRecorder.stop();
            },

            updateElapsed() {
                const seconds = Math.floor((Date.now() - this.startedAt) / 1000);
                const mm = String(Math.floor(seconds / 60)).padStart(2, '0');
                const ss = String(seconds % 60).padStart(2, '0');
                this.elapsedLabel = `${mm}:${ss}`;
            },

            /** Guarda la grabación completa en el navegador (si falla el guardado, el flujo sigue: aún está en memoria). */
            async persistRecording(status, extra = {}) {
                try {
                    const buffers = await Promise.all(this.chunks.map(chunk => chunk.arrayBuffer()));
                    await AIScribeStorage.save(Object.assign({
                        id: this.recordingId,
                        patientId,
                        appointmentId,
                        uploadUrl,
                        notifyPendingUrl,
                        chunkBuffers: buffers,
                        mime: this.mimeType,
                        attempts: this.uploadAttempts,
                        status,
                        jobToken: null,
                        savedAt: Date.now(),
                    }, extra));
                } catch (e) {}
            },

            async setRecordStatus(patch) {
                try { await AIScribeStorage.update(this.recordingId, patch); } catch (e) {}
            },

            async uploadAudio() {
                this.state = 'uploading';
                this.uploadAttempts++;

                const blob = new Blob(this.chunks, { type: AIScribeAudio.baseMime(this.mimeType) });
                const formData = new FormData();
                formData.append('audio', blob, 'consultation.' + AIScribeAudio.extension(this.mimeType));
                formData.append('appointment_id', appointmentId);
                formData.append('language', this.language);
                formData.append('mode', this.mode);
                if (window.ODNotes && window.ODNotes.current()) { formData.append('note_format', window.ODNotes.current()); }

                let res;
                try {
                    res = await fetch(uploadUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' },
                        body: formData,
                    });
                } catch (err) {
                    return this.handleUploadFailure();           // sin conexión: sí se reintenta solo
                }

                if (res.status === 409) {
                    const d409 = await res.json().catch(() => ({}));
                    if (d409.consent_required) {
                        this.consents[this.mode] = false;
                        this.errorMessage = d409.message || 'Falta confirmar la autorización del paciente.';
                        this.retryable = false;
                        this.state = 'error';
                        return;
                    }
                }

                if (!res.ok) {
                    const data = await res.json().catch(() => ({}));
                    // Un 4xx (sin permiso, cita no encontrada, sesión vencida) no mejora reintentando solo.
                    if (res.status >= 400 && res.status < 500 && res.status !== 408 && res.status !== 429) {
                        this.errorMessage = data.message || (res.status === 419
                            ? 'Tu sesión venció. Recarga la página: tu grabación sigue guardada y podrás reintentar.'
                            : 'No se pudo subir el audio.');
                        this.retryable = false;
                        this.state = 'error';
                        return;
                    }
                    return this.handleUploadFailure();           // 5xx, 408, 429: sí se reintenta solo
                }

                const data = await res.json().catch(() => ({}));
                if (!data.job_token) return this.handleUploadFailure();

                // La grabación NO se borra aquí: se borra cuando la nota ya está en el formulario.
                this.jobToken = data.job_token;
                await this.setRecordStatus({ status: 'processing', jobToken: data.job_token, jobAt: Date.now(), attempts: this.uploadAttempts, savedAt: Date.now() });

                this.state = 'transcribing';
                this.pollStatus(data.job_token);
            },

            async handleUploadFailure() {
                await this.setRecordStatus({ status: 'recorded', attempts: this.uploadAttempts });

                if (this.uploadAttempts < this.maxAutoRetries) {
                    this.state = 'uploading';
                    setTimeout(() => this.uploadAudio(), 20000);
                } else {
                    this.state = 'upload_failed';
                    this.retryable = true;
                    this.errorMessage = 'No se pudo subir. Tu grabación se guardó: reintenta cuando tengas conexión.';
                    this.notifyPendingIfOnline();
                }
            },

            async notifyPendingIfOnline() {
                if (!navigator.onLine) return;
                try {
                    await fetch(notifyPendingUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrf(),
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ appointment_id: appointmentId }),
                    });
                } catch (e) {}
            },

            /** Reintenta con la MISMA grabación (no hay que volver a grabar). */
            retryUpload() {
                if (!this.hasRecording) { this.reset(); return; }
                this.uploadAttempts = 0;
                this.errorMessage = '';
                this.uploadAudio();
            },

            async discardRecording() {
                if (this.hasRecording && !confirm('Se borrará la grabación guardada en este navegador. No se podrá recuperar. ¿Continuar?')) return;
                clearInterval(this.pollInterval);
                try { await AIScribeStorage.remove(this.recordingId); } catch (e) {}
                this.reset();
            },

            /** Falló el procesamiento en el servidor: la grabación sigue guardada para reintentar. */
            async processingFailed(message) {
                clearInterval(this.pollInterval);
                await this.setRecordStatus({ status: 'recorded', jobToken: null });
                this.errorMessage = message;
                this.retryable = this.hasRecording;
                this.state = 'error';
            },

            pollStatus(jobToken) {
                clearInterval(this.pollInterval);
                this.pollInterval = setInterval(async () => {
                    try {
                        const res = await fetch(`${statusUrlBase}/${jobToken}/status`, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();

                        if (data.status === 'transcribing' || data.status === 'structuring' || data.status === 'queued') {
                            this.state = data.status === 'queued' ? 'transcribing' : data.status;
                            return;
                        }

                        if (data.status === 'ready') {
                            clearInterval(this.pollInterval);
                            const ok = this.fillForm(data);
                            if (!ok) {
                                await this.processingFailed('No se pudo escribir la nota en el formulario. Recarga la página y reintenta con la misma grabación.');
                                return;
                            }
                            // Recién ahora, con la nota ya en el formulario, se borra la grabación del navegador.
                            try { await AIScribeStorage.remove(this.recordingId); } catch (e) {}
                            this.chunks = [];
                            this.state = 'ready';
                            return;
                        }

                        if (data.status === 'failed' || data.status === 'not_found') {
                            await this.processingFailed((data.error || 'No se pudo generar la nota.') + ' Tu grabación sigue guardada: puedes reintentar.');
                        }
                    } catch (err) {
                        await this.processingFailed('Se perdió la conexión durante el procesamiento. Tu grabación sigue guardada: puedes reintentar.');
                    }
                }, 3000);
            },

            /** Entrega la nota al formulario compartido. Solo llena campos vacíos; lo ya escrito queda como propuesta. */
            fillForm(data) {
                if (!window.ODNotes) return false;
                const r = window.ODNotes.apply(data) || { applied: 0, skipped: [] };
                this.skipped = r.skipped || [];
                this.appliedCount = r.applied || 0;
                return true;
            },

            resolveSkipped(index, mode) {
                const s = this.skipped[index];
                if (!s || !window.ODNotes) return;
                if (mode !== 'ignore') window.ODNotes.setField(s.key, s.text, mode);
                this.skipped.splice(index, 1);
            },

            reset() {
                clearInterval(this.pollInterval);
                this.state = 'idle';
                this.chunks = [];
                this.errorMessage = '';
                this.retryable = true;
                this.skipped = [];
                this.appliedCount = 0;
                this.uploadAttempts = 0;
                this.jobToken = null;
            },
        }));
    });

    window.addEventListener('online', async () => {
        try {
            const pending = await AIScribeStorage.getAll();
            for (const rec of pending) {
                if (rec.status !== 'recorded' || (rec.attempts || 0) < 3) continue;   // solo las que ya agotaron los reintentos
                try {
                    await fetch(rec.notifyPendingUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ appointment_id: rec.appointmentId }),
                    });
                } catch (e) {}
            }
        } catch (e) {}
    });
</script>
