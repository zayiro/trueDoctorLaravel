{{-- galeria-video: galería de la clínica con visor, fotos y videos. Variables: $pc, $gallery (colección de GalleryImage con path, caption y type). --}}
@php
    $galItems = $gallery->map(fn ($g) => [
        'url'   => \Illuminate\Support\Facades\Storage::url($g->path),
        'cap'   => (string) ($g->caption ?? ''),
        'video' => $g->isVideo(),
    ])->values()->all();
    $galTotal = count($galItems);
@endphp
<section id="galeria" class="pf-card pf-anchor" aria-labelledby="h-gal"
         x-data="{ open: false, i: 0, items: @js($galItems), next() { this.i = (this.i + 1) % this.items.length }, prev() { this.i = (this.i - 1 + this.items.length) % this.items.length } }"
         @keydown.window.escape="open = false"
         @keydown.window.arrow-right="if (open) next()"
         @keydown.window.arrow-left="if (open) prev()">
    <h2 id="h-gal" class="pf-h2">Instalaciones</h2>

    <div class="pf-gal">
        @foreach ($gallery->take(6) as $k => $g)
            <button type="button" style="position:relative" @click="open = true; i = {{ $k }}"
                    aria-label="Ampliar {{ $galItems[$k]['video'] ? 'video' : 'foto' }} {{ $k + 1 }} de {{ $galTotal }}">
                @if ($galItems[$k]['video'])
                    <video src="{{ $galItems[$k]['url'] }}#t=0.1" preload="metadata" muted playsinline aria-hidden="true"
                           style="width:100%;height:100%;object-fit:cover;display:block"></video>
                    <span style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none">
                        <span style="background:rgba(0,0,0,.55);color:#fff;border-radius:9999px;width:2.5rem;height:2.5rem;display:flex;align-items:center;justify-content:center">
                            <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        </span>
                    </span>
                @else
                    <img src="{{ $galItems[$k]['url'] }}" width="400" height="300" loading="lazy" decoding="async"
                         alt="{{ trim((string) $g->caption) !== '' ? $g->caption : 'Instalaciones de ' . $pc['name'] . ', foto ' . ($k + 1) }}">
                @endif
                @if ($k === 5 && $galTotal > 6)
                    <span class="pf-gal__more">+{{ $galTotal - 6 }} más</span>
                @endif
            </button>
        @endforeach
    </div>

    <div class="pf-lb" x-show="open" style="display:none" role="dialog" aria-modal="true" aria-label="Galería de instalaciones" @click.self="open = false">
        <button type="button" class="pf-lb__b pf-lb__x" @click="open = false" aria-label="Cerrar galería">&times;</button>
        <button type="button" class="pf-lb__b pf-lb__p" x-show="items.length > 1" @click="prev()" aria-label="Anterior">&lsaquo;</button>
        {{-- El video se destruye al cerrar o cambiar de archivo, así deja de sonar --}}
        <template x-if="open && items[i].video"><video :src="items[i].url" controls autoplay playsinline style="max-width:min(92vw,960px);max-height:80vh;border-radius:12px;background:#000"></video></template>
        <template x-if="open && !items[i].video"><img :src="items[i].url" :alt="items[i].cap || 'Foto ampliada de las instalaciones'"></template>
        <button type="button" class="pf-lb__b pf-lb__nx" x-show="items.length > 1" @click="next()" aria-label="Siguiente">&rsaquo;</button>
        <p class="pf-lb__n"><span x-text="i + 1"></span> / <span x-text="items.length"></span></p>
    </div>
</section>
