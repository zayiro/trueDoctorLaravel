{{-- galeria-video: fotos y videos, tope por plan --}}
@php
$breadcrumbs = [
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Galería de fotos y videos',
    ]
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="max-w-5xl mx-auto px-4 py-8">

        <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-black text-slate-800">Galería de Fotos y Videos</h2>
                <p class="text-sm text-slate-500">Sube fotos y videos de tu sede o consultorio. Se mostrarán en tu perfil público.</p>
                <p class="text-xs text-slate-500 mt-1">
                    Tu plan permite hasta <strong>{{ $limits['planMax'] }}</strong> archivos entre fotos y videos
                    (tienes <strong>{{ $images->count() }}</strong>).
                </p>
            </div>
        </div>

        @if(session('success'))
            <div class="p-4 mb-4 text-sm text-emerald-800 rounded-xl bg-emerald-50 border border-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 mb-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->has('images'))
            <div class="p-4 mb-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200">
                @foreach($errors->get('images') as $msg)
                    <p>{{ $msg }}</p>
                @endforeach
            </div>
        @endif

        {{-- ZONA DE CARGA --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6"
            x-data="{
                limits: @js($limits),
                dragging: false,
                items: [],
                notes: [],
                problem: '',
                uploading: false,
                mb(b) { return (b / 1048576).toFixed(b < 10485760 ? 1 : 0) + ' MB' },
                kindOf(f) {
                    const ext = (f.name.split('.').pop() || '').toLowerCase();
                    if (this.limits.imageMimes.includes(f.type)) return 'image';
                    if (this.limits.videoMimes.includes(f.type) || (!f.type && this.limits.videoExts.includes(ext))) return 'video';
                    return '';
                },
                add(list) {
                    this.notes = [];
                    Array.from(list).forEach(f => {
                        const kind = this.kindOf(f);
                        if (kind === '') { this.notes.push(f.name + ': formato no permitido (usa JPG, PNG, WEBP, MP4 o WebM).'); return; }
                        if (kind === 'image' && f.size > this.limits.imageMax) { this.notes.push(f.name + ': pesa demasiado (máximo ' + this.mb(this.limits.imageMax) + ' por foto).'); return; }
                        if (kind === 'video' && f.size > this.limits.videoMax) { this.notes.push(f.name + ': pesa demasiado (máximo ' + this.mb(this.limits.videoMax) + ' por video).'); return; }
                        if (this.items.length >= this.limits.perUpload) { this.notes.push('Máximo ' + this.limits.perUpload + ' archivos por subida.'); return; }
                        if (this.items.some(i => i.name === f.name && i.size === f.size)) return;
                        this.items.push({ file: f, url: URL.createObjectURL(f), isVideo: kind === 'video', name: f.name, size: f.size });
                    });
                    this.check();
                    this.sync();
                },
                remove(index) {
                    URL.revokeObjectURL(this.items[index].url);
                    this.items.splice(index, 1);
                    this.check();
                    this.sync();
                },
                check() {
                    this.problem = '';
                    const videos = this.items.filter(i => i.isVideo).length;
                    const total = this.items.reduce((s, i) => s + i.size, 0);
                    if (this.limits.current + this.items.length > this.limits.planMax) {
                        this.problem = 'Tu plan permite hasta ' + this.limits.planMax + ' archivos y ya tienes ' + this.limits.current + '. Quita alguno de la lista' + (this.limits.paid ? '.' : ' o mejora tu plan.');
                    } else if (this.limits.videoCount + videos > this.limits.maxVideos) {
                        this.problem = this.limits.maxVideos === 0 ? 'Tu plan no incluye videos en la galería.' : 'Tu plan permite hasta ' + this.limits.maxVideos + ' videos.';
                    } else if (total > this.limits.postMax) {
                        this.problem = 'La subida pesa ' + this.mb(total) + ' y el máximo por vez es ' + this.mb(this.limits.postMax) + '. Súbelos en varias veces.';
                    }
                },
                sync() {
                    const dt = new DataTransfer();
                    this.items.forEach(i => dt.items.add(i.file));
                    this.$refs.fileInput.files = dt.files;
                }
            }">

            <form action="{{ route('partner.gallery.store') }}" method="POST"
                enctype="multipart/form-data" x-ref="form"
                @submit="if (!(problem || items.length === 0)) { uploading = true } else { $event.preventDefault() }">
                @csrf

                {{-- Dropzone --}}
                <div
                    @dragover.prevent="dragging = true"
                    @dragleave.prevent="dragging = false"
                    @drop.prevent="dragging = false; add($event.dataTransfer.files)"
                    @click="$refs.fileInput.click()"
                    :class="dragging ? 'border-blue-500 bg-blue-50' : 'border-slate-200 hover:border-blue-300 hover:bg-slate-50'"
                    class="border-2 border-dashed rounded-2xl p-10 text-center cursor-pointer transition">

                    <svg class="w-10 h-10 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/>
                    </svg>

                    <p class="text-sm font-bold text-slate-500">Arrastra tus fotos o videos aquí o <span class="text-blue-600">haz clic para seleccionar</span></p>
                    <p class="text-xs text-slate-400 mt-1">
                        Fotos JPG, PNG, WEBP — hasta {{ \App\Support\MediaSpecs::mb($limits['imageMax']) }} cada una ·
                        Videos MP4 o WebM — hasta {{ \App\Support\MediaSpecs::mb($limits['videoMax']) }} cada uno, máximo {{ $limits['maxVideos'] }} videos en tu plan
                    </p>

                    <input type="file" name="images[]" multiple
                        accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"
                        class="hidden" x-ref="fileInput"
                        @change="add($event.target.files)">
                </div>

                {{-- Avisos de archivos que no se agregaron --}}
                <div x-show="notes.length > 0" class="mt-3 p-3 text-xs text-red-800 rounded-xl bg-red-50 border border-red-200" style="display:none;">
                    <template x-for="n in notes" :key="n"><p x-text="n"></p></template>
                </div>

                {{-- Previews --}}
                <div x-show="items.length > 0" class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-3" style="display:none;">
                    <template x-for="(it, index) in items" :key="it.url">
                        <div class="relative group rounded-xl overflow-hidden aspect-square bg-slate-100">
                            <template x-if="it.isVideo">
                                <video :src="it.url" muted playsinline preload="metadata" class="w-full h-full object-cover"></video>
                            </template>
                            <template x-if="!it.isVideo">
                                <img :src="it.url" class="w-full h-full object-cover">
                            </template>
                            <span x-show="it.isVideo" class="absolute top-1 left-1 bg-black/40 text-white text-[10px] px-2 py-0.5 rounded-full">VIDEO</span>
                            <button type="button" @click.stop="remove(index)"
                                class="absolute top-1 right-1 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                                </svg>
                            </button>
                            <p class="absolute bottom-0 left-0 right-0 bg-black/40 text-white text-[10px] px-2 py-1 truncate" x-text="it.name + ' · ' + mb(it.size)"></p>
                        </div>
                    </template>
                </div>

                {{-- Problema (tope del plan, videos o tamaño) --}}
                <div x-show="problem" class="mt-3 p-3 text-xs text-red-800 rounded-xl bg-red-50 border border-red-200" style="display:none;">
                    <p x-text="problem"></p>
                    @unless($limits['paid'])
                        <a href="{{ url('/plans/show') }}" class="font-bold underline">Ver planes</a>
                    @endunless
                </div>

                {{-- Botón subir --}}
                <div x-show="items.length > 0" class="mt-4 flex items-center justify-end gap-3" style="display:none;">
                    <p x-show="uploading" class="text-xs text-slate-500">Subiendo… no cierres esta página.</p>
                    <button type="submit" :disabled="uploading || problem"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm transition disabled:opacity-50">
                        Subir <span x-text="items.length"></span> archivo(s)
                    </button>
                </div>
            </form>
        </div>

        {{-- GALERÍA ACTUAL --}}
        @if($images->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <h3 class="text-sm font-black text-slate-700 uppercase tracking-wider mb-4">
                    Tus archivos ({{ $images->count() }} de {{ $limits['planMax'] }})
                </h3>

                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4"
                    x-data="{
                        async reorder(order) {
                            await fetch('{{ route('partner.gallery.reorder') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({ order })
                            });
                        }
                    }">

                    @foreach($images as $image)
                        <div class="group relative rounded-2xl overflow-hidden aspect-square bg-slate-100 shadow-sm"
                            x-data="{ editing: false, caption: '{{ addslashes($image->caption ?? '') }}' }">

                            @if($image->isVideo())
                                <video src="{{ $image->url }}#t=0.1" muted playsinline preload="metadata" class="w-full h-full object-cover"></video>
                                <span class="absolute top-2 left-2 bg-black/40 text-white text-[10px] px-2 py-0.5 rounded-full">VIDEO</span>
                            @else
                                <img src="{{ $image->url }}" class="w-full h-full object-cover transition group-hover:scale-105 duration-300">
                            @endif

                            {{-- Overlay acciones --}}
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex flex-col justify-between p-3">

                                {{-- Botón eliminar --}}
                                <div class="flex justify-end">
                                    <form action="{{ route('partner.gallery.destroy', $image) }}" method="POST"
                                        onsubmit="return confirm('¿Eliminar este archivo?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="bg-red-500 hover:bg-red-600 text-white p-1.5 rounded-lg transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>

                                {{-- Caption --}}
                                <div>
                                    <template x-if="!editing">
                                        <p @click="editing = true"
                                            class="text-white text-xs font-medium truncate cursor-pointer"
                                            x-text="caption || 'Agregar descripción...'"></p>
                                    </template>
                                    <template x-if="editing">
                                        <input type="text" x-model="caption" maxlength="150"
                                            placeholder="Descripción..."
                                            @blur="
                                                editing = false;
                                                fetch('{{ route('partner.gallery.update', $image) }}', {
                                                    method: 'POST',
                                                    headers: {
                                                        'Content-Type': 'application/json',
                                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                                    },
                                                    body: JSON.stringify({ _method: 'PATCH', caption: caption })
                                                })
                                            "
                                            @keydown.enter="$el.blur()"
                                            class="w-full bg-white/20 text-white text-xs rounded-lg px-2 py-1 border border-white/30 focus:outline-none placeholder-white/60"
                                            x-ref="captionInput"
                                            x-init="$nextTick(() => $refs.captionInput?.focus())">
                                    </template>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-400">
                <svg class="w-12 h-12 mx-auto mb-3 text-slate-200" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/>
                </svg>
                <p class="text-sm font-medium">Aún no has subido ninguna foto ni video</p>
                <p class="text-xs mt-1">Sube fotos o videos de tu sede para que los pacientes conozcan tu consultorio</p>
            </div>
        @endif
    </div>
</x-admin-layout>
