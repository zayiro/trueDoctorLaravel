{{-- publicaciones-perfil: últimas publicaciones del médico en su ficha pública. Recibe $doctor (y $pp, si existe). Sin publicaciones visibles no dibuja nada. --}}
@php
    $pubs = app(\App\Services\Publications\PublicationCatalog::class)->latestFor($doctor, 3);
    $pubsName = trim((string) ($pp['fullName'] ?? $doctor->user?->name ?? ''));
@endphp
@if($pubs->isNotEmpty())
    <section class="pf-card" aria-labelledby="h-pubs">
        <h2 id="h-pubs" class="pf-h2">Publicaciones{{ $pubsName !== '' ? ' de ' . $pubsName : '' }}</h2>
        <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:14px">
            @foreach($pubs as $p)
                @php $cover = \App\Support\PublicationSeo::cover($p); @endphp
                <li style="display:flex;gap:12px;align-items:flex-start">
                    @if($cover)
                        <a href="{{ route('publications.show', $p->slug) }}" tabindex="-1" aria-hidden="true" style="flex:none">
                            <img src="{{ $cover->url }}" alt="" width="80" height="80" loading="lazy" decoding="async" style="width:80px;height:80px;object-fit:cover;border-radius:12px;border:1px solid #e2e8f0">
                        </a>
                    @endif
                    <div style="min-width:0">
                        <h3 style="margin:0 0 2px;font-size:.98rem;font-weight:700;line-height:1.3">
                            <a href="{{ route('publications.show', $p->slug) }}" style="color:#0f172a;text-decoration:none">{{ $p->title }}</a>
                        </h3>
                        <p style="margin:0 0 4px;font-size:.88rem;color:#475569">{{ \App\Support\PublicationSeo::excerpt($p->body, 130) }}</p>
                        <p style="margin:0;font-size:.75rem;color:#94a3b8">{{ $p->published_at?->locale('es')->translatedFormat('j M Y') }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
        <p style="margin:16px 0 0">
            <a class="pf-btn pf-btn--o pf-btn--sm" href="{{ route('publications.author', $doctor->slug) }}">Ver todas las publicaciones</a>
        </p>
    </section>
@endif
