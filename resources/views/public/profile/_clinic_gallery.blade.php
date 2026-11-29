{{-- Galería de la clínica con visor (Fase D). Variables: $pc, $gallery (colección de GalleryImage con path y caption). --}}
@php
    $galUrls  = $gallery->map(fn ($g) => \Illuminate\Support\Facades\Storage::url($g->path))->values()->all();
    $galCaps  = $gallery->map(fn ($g) => (string) ($g->caption ?? ''))->values()->all();
    $galTotal = $gallery->count();
@endphp
<section id="galeria" class="pf-card pf-anchor" aria-labelledby="h-gal"
         x-data="{ open: false, i: 0, imgs: @js($galUrls), caps: @js($galCaps), next() { this.i = (this.i + 1) % this.imgs.length }, prev() { this.i = (this.i - 1 + this.imgs.length) % this.imgs.length } }"
         @keydown.window.escape="open = false"
         @keydown.window.arrow-right="if (open) next()"
         @keydown.window.arrow-left="if (open) prev()">
    <h2 id="h-gal" class="pf-h2">Instalaciones</h2>

    <div class="pf-gal">
        @foreach ($gallery->take(6) as $k => $g)
            <button type="button" @click="open = true; i = {{ $k }}" aria-label="Ampliar foto {{ $k + 1 }} de {{ $galTotal }}">
                <img src="{{ $galUrls[$k] }}" width="400" height="300" loading="lazy" decoding="async"
                     alt="{{ trim((string) $g->caption) !== '' ? $g->caption : 'Instalaciones de ' . $pc['name'] . ', foto ' . ($k + 1) }}">
                @if ($k === 5 && $galTotal > 6)
                    <span class="pf-gal__more">+{{ $galTotal - 6 }} fotos</span>
                @endif
            </button>
        @endforeach
    </div>

    <div class="pf-lb" x-show="open" style="display:none" role="dialog" aria-modal="true" aria-label="Galería de instalaciones" @click.self="open = false">
        <button type="button" class="pf-lb__b pf-lb__x" @click="open = false" aria-label="Cerrar galería">&times;</button>
        <button type="button" class="pf-lb__b pf-lb__p" x-show="imgs.length > 1" @click="prev()" aria-label="Foto anterior">&lsaquo;</button>
        <template x-if="open"><img :src="imgs[i]" :alt="caps[i] || 'Foto ampliada de las instalaciones'"></template>
        <button type="button" class="pf-lb__b pf-lb__nx" x-show="imgs.length > 1" @click="next()" aria-label="Foto siguiente">&rsaquo;</button>
        <p class="pf-lb__n"><span x-text="i + 1"></span> / <span x-text="imgs.length"></span></p>
    </div>
</section>
