<x-guest-layout
    meta_title="Esa guía todavía no está disponible | OpenDoctor Online"
    meta_description="No encontramos esa guía de orientación médica, pero puedes explorar las que sí tenemos o contarnos qué sientes."
    meta_robots="noindex,follow"
>
    <style>
        .sn-wrap{max-width:40rem;margin:0 auto;padding:4rem 1.25rem;text-align:center}
        .sn-ico{width:4rem;height:4rem;margin:0 auto 1.25rem;border-radius:9999px;background:#eff6ff;color:#2563eb;display:flex;align-items:center;justify-content:center;font-size:1.75rem}
        .sn-h{margin:0 0 .5rem;font-size:1.6rem;font-weight:800;color:#0f172a}
        .sn-p{margin:0 0 1.75rem;font-size:1rem;line-height:1.65;color:#475569}
        .sn-btns{display:flex;flex-direction:column;gap:.75rem}
        @media (min-width:560px){.sn-btns{flex-direction:row;justify-content:center}}
        .sn-btn{display:inline-block;padding:.85rem 1.25rem;border-radius:.9rem;font-weight:700;font-size:.95rem;text-decoration:none;transition:background-color .2s}
        .sn-btn-primary{background:#2563eb;color:#fff}.sn-btn-primary:hover{background:#1d4ed8}
        .sn-btn-ghost{background:#f1f5f9;color:#1e293b}.sn-btn-ghost:hover{background:#e2e8f0}
    </style>

    <div class="sn-wrap" data-symptom-not-found>
        <div class="sn-ico">🩺</div>
        <h1 class="sn-h">Esa guía todavía no está disponible</h1>
        <p class="sn-p">
            No tenemos una guía para esa búsqueda, pero puedes explorar las que ya tenemos
            o contarnos con tus palabras qué sientes y te orientamos hacia el especialista adecuado.
        </p>
        <div class="sn-btns">
            <a href="{{ route('symptom.index') }}" class="sn-btn sn-btn-primary">Ver guías de síntomas</a>
            <a href="{{ route('search.symptom.view') }}" class="sn-btn sn-btn-ghost">Cuéntanos qué sientes</a>
            <a href="{{ route('search') }}" class="sn-btn sn-btn-ghost">Buscar un especialista</a>
        </div>
    </div>
</x-guest-layout>
