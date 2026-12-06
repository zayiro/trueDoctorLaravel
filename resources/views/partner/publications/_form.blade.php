{{-- publicaciones-panel: formulario de publicación (crear y editar).
     Recibe: $publication (o null), $categories, $selectedCategories, $cieChips, $limits, $action, $method --}}
@php
    $isEdit   = $publication && $publication->exists;
    $existing = $isEdit
        ? $publication->media->map(fn ($m) => ['id' => (int) $m->id, 'type' => $m->isVideo() ? 'video' : 'image', 'url' => $m->url])->values()->all()
        : [];
    $config = [
        'limits'     => $limits,
        'title'      => old('title', $publication->title ?? ''),
        'body'       => old('body', $publication->body ?? ''),
        'selected'   => $selectedCategories,
        'cie'        => $cieChips,
        'existing'   => $existing,
        'removed'    => array_map('intval', (array) old('remove_media', [])),
        'consent'    => (bool) old('patient_consent', $isEdit && $publication->patient_consent_confirmed_at !== null),
        'titleMin'   => \App\Support\PublicationRules::TITLE_MIN,
        'titleMax'   => \App\Support\PublicationRules::TITLE_MAX,
        'bodyMin'    => \App\Support\PublicationRules::BODY_MIN,
        'bodyMax'    => \App\Support\PublicationRules::BODY_MAX,
        'catMax'     => \App\Support\PublicationRules::CATEGORIES_MAX,
        'cieMax'     => \App\Support\PublicationRules::CIE10_MAX,
    ];
@endphp

@verbatim
<script>
window.publicationForm = function (cfg) {
    return {
        limits: cfg.limits,
        title: cfg.title,
        body: cfg.body,
        selected: cfg.selected.map(Number),
        cie: cfg.cie,
        existing: cfg.existing,
        removed: cfg.removed.map(Number),
        consent: cfg.consent,
        cfg: cfg,
        items: [],
        notes: [],
        reading: false,
        uploading: false,

        mb(b) { return (b / 1048576).toFixed(b < 10485760 ? 1 : 0) + ' MB'; },

        // ---- categorías
        toggleCat(id) {
            id = Number(id);
            if (this.selected.includes(id)) { this.selected = this.selected.filter(x => x !== id); return; }
            if (this.selected.length < this.cfg.catMax) { this.selected.push(id); }
        },

        // ---- CIE-10 (el buscador avisa con el evento cie10-picked)
        addCie(item) {
            if (this.cie.length < this.cfg.cieMax && !this.cie.some(c => c.id === item.id)) {
                this.cie.push({ id: item.id, code: item.code, description: item.description || '' });
            }
            const input = this.$refs.cieBox ? this.$refs.cieBox.querySelector('input[type=text]') : null;
            if (input) { input.value = ''; input.dispatchEvent(new Event('input', { bubbles: true })); }
        },
        removeCie(id) { this.cie = this.cie.filter(c => c.id !== id); },

        // ---- archivos ya guardados
        isRemoved(id) { return this.removed.includes(id); },
        toggleRemove(id) { this.removed = this.isRemoved(id) ? this.removed.filter(x => x !== id) : this.removed.concat([id]); },

        // ---- archivos nuevos
        kindOf(f) {
            const ext = (f.name.split('.').pop() || '').toLowerCase();
            if (this.limits.imageMimes.includes(f.type)) return 'image';
            if (this.limits.videoMimes.includes(f.type) || (!f.type && this.limits.videoExts.includes(ext))) return 'video';
            return '';
        },
        seconds(file) {
            return new Promise(resolve => {
                const v = document.createElement('video');
                const url = URL.createObjectURL(file);
                const done = (val) => { URL.revokeObjectURL(url); resolve(val); };
                v.preload = 'metadata';
                v.onloadedmetadata = () => done(isFinite(v.duration) ? v.duration : null);
                v.onerror = () => done(null);
                setTimeout(() => done(null), 8000);
                v.src = url;
            });
        },
        async add(list) {
            this.notes = [];
            this.reading = true;
            for (const f of Array.from(list)) {
                const kind = this.kindOf(f);
                if (kind === '') { this.notes.push(f.name + ': formato no permitido (usa JPG, PNG, WEBP, MP4 o WebM).'); continue; }
                if (kind === 'image' && f.size > this.limits.imageMax) { this.notes.push(f.name + ': pesa demasiado (máximo ' + this.mb(this.limits.imageMax) + ' por foto).'); continue; }
                if (kind === 'video' && f.size > this.limits.videoMax) { this.notes.push(f.name + ': pesa demasiado (máximo ' + this.mb(this.limits.videoMax) + ' por video).'); continue; }
                if (this.items.some(i => i.name === f.name && i.size === f.size)) { continue; }
                if (kind === 'video') {
                    const secs = await this.seconds(f);
                    if (secs === null) { this.notes.push(f.name + ': no pudimos leer este video. Usa MP4 (H.264) o WebM.'); continue; }
                    if (secs > this.limits.videoSeconds + 0.5) { this.notes.push(f.name + ': dura ' + Math.round(secs) + ' segundos y el máximo es ' + this.limits.videoSeconds + '. Recórtalo antes de subirlo.'); continue; }
                }
                this.items.push({ file: f, url: URL.createObjectURL(f), isVideo: kind === 'video', name: f.name, size: f.size });
            }
            this.reading = false;
            this.sync();
        },
        removeItem(index) {
            URL.revokeObjectURL(this.items[index].url);
            this.items.splice(index, 1);
            this.sync();
        },
        sync() {
            const dt = new DataTransfer();
            this.items.forEach(i => dt.items.add(i.file));
            this.$refs.fileInput.files = dt.files;
        },

        // ---- cuentas
        get keptPhotos() { return this.existing.filter(e => e.type !== 'video' && !this.isRemoved(e.id)).length; },
        get keptVideos() { return this.existing.filter(e => e.type === 'video' && !this.isRemoved(e.id)).length; },
        get newPhotos() { return this.items.filter(i => !i.isVideo).length; },
        get newVideos() { return this.items.filter(i => i.isVideo).length; },
        get photos() { return this.keptPhotos + this.newPhotos; },
        get videos() { return this.keptVideos + this.newVideos; },
        get hasMedia() { return this.photos + this.videos > 0; },
        get totalSize() { return this.items.reduce((s, i) => s + i.size, 0); },

        get mediaProblem() {
            if (this.photos > this.limits.maxPhotos) return 'Puedes tener hasta ' + this.limits.maxPhotos + ' fotos por publicación.';
            if (this.videos > this.limits.maxVideosPerPost) return 'Solo puedes tener ' + this.limits.maxVideosPerPost + ' video por publicación.';
            if (this.newVideos > 0 && this.limits.maxVideos === 0) return 'Tu plan no incluye videos en las publicaciones.';
            if (this.videos > 0 && this.photos === 0) return 'Si subes un video, agrega también una foto: será la portada.';
            if (this.totalSize > this.limits.postMax) return 'Lo que vas a subir pesa ' + this.mb(this.totalSize) + ' y el máximo por vez es ' + this.mb(this.limits.postMax) + '.';
            return '';
        },
        get formProblem() {
            const t = this.title.trim().length, b = this.body.trim().length;
            if (t < this.cfg.titleMin || t > this.cfg.titleMax) return 'El título debe tener entre ' + this.cfg.titleMin + ' y ' + this.cfg.titleMax + ' caracteres.';
            if (b < this.cfg.bodyMin || b > this.cfg.bodyMax) return 'El contenido debe tener entre ' + this.cfg.bodyMin + ' y ' + this.cfg.bodyMax + ' caracteres.';
            if (this.selected.length < 1) return 'Elige al menos una categoría.';
            if (this.hasMedia && !this.consent) return 'Confirma lo de los pacientes en las fotos y videos.';
            return '';
        },
        get problem() { return this.mediaProblem || this.formProblem; },
        get canSubmit() { return !this.reading && !this.uploading && this.problem === ''; },
    };
};
</script>
@endverbatim

<form method="POST" action="{{ $action }}" enctype="multipart/form-data"
      x-data="publicationForm(@js($config))"
      @cie10-picked="addCie($event.detail)"
      @submit="if (!canSubmit) { $event.preventDefault() } else { uploading = true }"
      class="space-y-6">
    @csrf
    @if($method !== 'POST') @method($method) @endif

    @if($errors->any())
        <div class="p-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200">
            <p class="font-bold mb-1">No pudimos guardar la publicación:</p>
            @foreach($errors->all() as $msg)
                <p>• {{ $msg }}</p>
            @endforeach
        </div>
    @endif

    {{-- Título y contenido --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
        <div>
            <label for="title" class="block text-sm font-bold text-slate-700 mb-1">Título</label>
            <input type="text" id="title" name="title" x-model="title" maxlength="{{ \App\Support\PublicationRules::TITLE_MAX }}"
                   placeholder="Ej: Cómo reconocer a tiempo los síntomas de una migraña"
                   class="w-full rounded-xl border-slate-200 text-sm font-semibold text-slate-800 focus:border-blue-500 focus:ring-blue-500">
            <p class="text-xs text-slate-400 mt-1"><span x-text="title.trim().length"></span> / {{ \App\Support\PublicationRules::TITLE_MAX }} caracteres (mínimo {{ \App\Support\PublicationRules::TITLE_MIN }}). Escribe un título claro: es lo que verán en Google.</p>
        </div>

        <div>
            <label for="body" class="block text-sm font-bold text-slate-700 mb-1">Contenido</label>
            <textarea id="body" name="body" x-model="body" rows="14" maxlength="{{ \App\Support\PublicationRules::BODY_MAX }}"
                      placeholder="Explica el tema con palabras sencillas. Separa los párrafos con una línea en blanco."
                      class="w-full rounded-xl border-slate-200 text-sm text-slate-800 leading-relaxed focus:border-blue-500 focus:ring-blue-500"></textarea>
            <p class="text-xs text-slate-400 mt-1"><span x-text="body.trim().length"></span> / {{ \App\Support\PublicationRules::BODY_MAX }} caracteres (mínimo {{ \App\Support\PublicationRules::BODY_MIN }}). Texto sencillo, sin formato. Esto es información general: no reemplaza una consulta.</p>
        </div>
    </div>

    {{-- Categorías --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h3 class="text-sm font-black text-slate-700 uppercase tracking-wider mb-1">Categorías</h3>
        <p class="text-xs text-slate-500 mb-4">Elige de 1 a {{ \App\Support\PublicationRules::CATEGORIES_MAX }}. Ayudan a que la publicación aparezca con otras del mismo tema.</p>
        <div class="flex flex-wrap gap-2">
            @foreach($categories as $c)
                <label class="cursor-pointer select-none">
                    <input type="checkbox" name="category_ids[]" value="{{ $c->id }}" class="sr-only peer"
                           :checked="selected.includes({{ (int) $c->id }})"
                           :disabled="!selected.includes({{ (int) $c->id }}) && selected.length >= cfg.catMax"
                           @change="toggleCat({{ (int) $c->id }})">
                    <span class="inline-block px-3 py-1.5 rounded-full text-xs font-bold border border-slate-200 text-slate-600 bg-white peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 peer-disabled:opacity-40 transition">{{ $c->name }}</span>
                </label>
            @endforeach
        </div>
    </div>

    {{-- CIE-10 (opcional) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h3 class="text-sm font-black text-slate-700 uppercase tracking-wider mb-1">Códigos CIE-10 <span class="normal-case font-medium text-slate-400">(opcional)</span></h3>
        <p class="text-xs text-slate-500 mb-4">Si la publicación trata de un diagnóstico concreto, relaciónalo (hasta {{ \App\Support\PublicationRules::CIE10_MAX }}). Ayuda a que los pacientes que buscan ese tema te encuentren.</p>

        <div class="flex flex-wrap gap-2 mb-3" x-show="cie.length > 0" style="display:none;">
            <template x-for="c in cie" :key="c.id">
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs bg-indigo-50 text-indigo-800 border border-indigo-100">
                    <span class="font-mono font-black" x-text="c.code"></span>
                    <span class="max-w-[16rem] truncate" x-text="c.description"></span>
                    <input type="hidden" name="cie10_ids[]" :value="c.id">
                    <button type="button" @click="removeCie(c.id)" class="text-indigo-400 hover:text-indigo-800 font-bold" title="Quitar">&times;</button>
                </span>
            </template>
        </div>

        <div x-ref="cieBox" x-show="cie.length < cfg.cieMax">
            <x-cie10-autocomplete :submit-on-enter="false" placeholder="Buscar por código (ej: G43) o diagnóstico (ej: migraña)..." />
        </div>
        <p class="text-xs text-slate-400 mt-2" x-show="cie.length >= cfg.cieMax" style="display:none;">Ya elegiste el máximo de códigos. Quita uno para agregar otro.</p>
    </div>

    {{-- Fotos y video --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h3 class="text-sm font-black text-slate-700 uppercase tracking-wider mb-1">Fotos y video <span class="normal-case font-medium text-slate-400">(opcional)</span></h3>
        <p class="text-xs text-slate-500 mb-4">La primera foto es la portada de la publicación.</p>

        <div class="p-3 mb-4 text-xs text-slate-600 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
            <p><strong>Fotos:</strong> JPG, PNG o WEBP, hasta {{ \App\Support\MediaSpecs::mb($limits['imageMax']) }} cada una y hasta {{ $limits['maxPhotos'] }} por publicación.</p>
            <p>
                <strong>Video:</strong> MP4 o WebM, hasta {{ \App\Support\MediaSpecs::mb($limits['videoMax']) }} y máximo {{ $limits['videoSeconds'] }} segundos; {{ $limits['maxVideosPerPost'] }} por publicación y con al menos una foto de portada.
                @if($limits['maxVideos'] > 0)
                    Tu plan incluye {{ $limits['maxVideos'] }} videos al mes (llevas {{ $limits['usedVideos'] }}).
                @else
                    Tu plan no incluye videos. <a href="{{ url('/plans/show') }}" class="font-bold underline">Ver planes</a>
                @endif
            </p>
            <p class="text-slate-500">Si grabas con el celular, elige calidad 720p para que el video pese menos.</p>
        </div>

        {{-- Archivos ya guardados (al editar) --}}
        <template x-if="existing.length > 0">
            <div class="mb-4">
                <p class="text-xs font-bold text-slate-600 mb-2">Lo que ya tiene la publicación</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <template x-for="e in existing" :key="e.id">
                        <div class="relative rounded-xl overflow-hidden aspect-square bg-slate-100" :class="isRemoved(e.id) ? 'opacity-40' : ''">
                            <template x-if="e.type === 'video'"><video :src="e.url + '#t=0.1'" muted playsinline preload="metadata" class="w-full h-full object-cover"></video></template>
                            <template x-if="e.type !== 'video'"><img :src="e.url" class="w-full h-full object-cover"></template>
                            <span x-show="e.type === 'video'" class="absolute top-1 left-1 bg-black/40 text-white text-[10px] px-2 py-0.5 rounded-full">VIDEO</span>
                            <button type="button" @click="toggleRemove(e.id)"
                                    class="absolute bottom-1 left-1 right-1 bg-black/60 hover:bg-black/80 text-white text-[11px] font-bold py-1 rounded-lg"
                                    x-text="isRemoved(e.id) ? 'Se quitará · deshacer' : 'Quitar'"></button>
                            <template x-if="isRemoved(e.id)"><input type="hidden" name="remove_media[]" :value="e.id"></template>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        {{-- Archivos nuevos --}}
        <div @click="$refs.fileInput.click()"
             class="border-2 border-dashed rounded-2xl p-6 text-center cursor-pointer border-slate-200 hover:border-blue-300 hover:bg-slate-50 transition">
            <p class="text-sm font-bold text-slate-500">Haz clic para elegir fotos o un video</p>
            <p class="text-xs text-slate-400 mt-1" x-show="reading" style="display:none;">Revisando archivos…</p>
            <input type="file" name="media[]" multiple x-ref="fileInput" class="hidden"
                   accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"
                   @change="add($event.target.files)">
        </div>

        <div x-show="notes.length > 0" class="mt-3 p-3 text-xs text-red-800 rounded-xl bg-red-50 border border-red-200" style="display:none;">
            <template x-for="n in notes" :key="n"><p x-text="n"></p></template>
        </div>

        <div x-show="items.length > 0" class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-3" style="display:none;">
            <template x-for="(it, index) in items" :key="it.url">
                <div class="relative group rounded-xl overflow-hidden aspect-square bg-slate-100">
                    <template x-if="it.isVideo"><video :src="it.url" muted playsinline preload="metadata" class="w-full h-full object-cover"></video></template>
                    <template x-if="!it.isVideo"><img :src="it.url" class="w-full h-full object-cover"></template>
                    <span x-show="it.isVideo" class="absolute top-1 left-1 bg-black/40 text-white text-[10px] px-2 py-0.5 rounded-full">VIDEO</span>
                    <button type="button" @click.stop="removeItem(index)" class="absolute top-1 right-1 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-sm font-bold">&times;</button>
                    <p class="absolute bottom-0 left-0 right-0 bg-black/40 text-white text-[10px] px-2 py-1 truncate" x-text="it.name + ' · ' + mb(it.size)"></p>
                </div>
            </template>
        </div>

        <p x-show="mediaProblem" x-text="mediaProblem" class="mt-3 p-3 text-xs text-red-800 rounded-xl bg-red-50 border border-red-200" style="display:none;"></p>

        {{-- Consentimiento sobre pacientes --}}
        <label x-show="hasMedia" class="mt-4 flex items-start gap-2 text-xs text-slate-700" style="display:none;">
            <input type="checkbox" name="patient_consent" value="1" x-model="consent" class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
            <span>Confirmo que las fotos y videos no muestran pacientes identificables, o que tengo su autorización por escrito para publicarlos.</span>
        </label>
    </div>

    {{-- Guardar --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <p class="text-xs text-red-700" x-show="problem && !reading" x-text="problem" style="display:none;"></p>
        <div class="flex items-center gap-3 md:ml-auto">
            <p x-show="uploading" class="text-xs text-slate-500" style="display:none;">Guardando… no cierres esta página.</p>
            <a href="{{ route('partner.publications.index') }}" class="text-sm font-bold text-slate-500 hover:text-slate-700">Cancelar</a>
            <button type="submit" :disabled="!canSubmit"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm transition disabled:opacity-50">
                {{ $isEdit ? 'Guardar cambios' : 'Enviar a revisión' }}
            </button>
        </div>
    </div>
</form>
