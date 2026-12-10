@php
    $registerUrl = \Illuminate\Support\Facades\Route::has('register') ? route('register') : route('plans.index');
@endphp
<x-guest-layout
    meta_title="Conoce OpenDoctor por dentro: recorrido para médicos y clínicas"
    meta_description="Mira cómo funciona OpenDoctor: agenda, historia clínica, notas SOAP, escriba con IA, certificados con firma electrónica y más. Recorrido guiado para médicos y clínicas."
    :meta_skip_faq="true"
>
    <style>
        .tour { background:#f8fafc; padding:5.5rem 1rem 4rem; }
        .tour-wrap { max-width:72rem; margin:0 auto; }
        .tour-hero { text-align:center; max-width:46rem; margin:0 auto 2rem; }
        .tour-kicker { display:inline-block; background:#eff6ff; color:#1d4ed8; border:1px solid #dbeafe; border-radius:999px; padding:.25rem .8rem; font-size:.75rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; }
        .tour-hero h1 { margin:1rem 0 .75rem; font-size:2.25rem; line-height:1.15; font-weight:900; color:#0f172a; }
        .tour-hero p { color:#475569; font-size:1.05rem; line-height:1.6; margin:0; }
        .tour-tabs { display:flex; justify-content:center; gap:.5rem; margin:1.75rem 0 2.5rem; }
        .tour-tab { border:1px solid #cbd5e1; background:#fff; color:#334155; font-weight:700; border-radius:999px; padding:.65rem 1.4rem; cursor:pointer; font-size:.95rem; }
        .tour-tab[aria-selected="true"] { background:#2563eb; border-color:#2563eb; color:#fff; }
        .tour-panel[hidden] { display:none; }
        .tour-panel-head { text-align:center; margin-bottom:2rem; }
        .tour-panel-head h2 { font-size:1.6rem; font-weight:900; color:#0f172a; margin:0 0 .4rem; }
        .tour-panel-head p { color:#475569; margin:0; }
        .tour-step { display:grid; grid-template-columns:1fr 1.25fr; gap:2rem; align-items:center; background:#fff; border:1px solid #e2e8f0; border-radius:1.25rem; padding:1.5rem; margin-bottom:1.25rem; }
        .tour-step:nth-child(even) .tour-text { order:2; }
        .tour-num { display:inline-flex; align-items:center; justify-content:center; width:2rem; height:2rem; border-radius:999px; background:#dbeafe; color:#1d4ed8; font-weight:800; font-size:.9rem; margin-bottom:.6rem; }
        .tour-text h3 { margin:0 0 .5rem; font-size:1.3rem; font-weight:800; color:#0f172a; line-height:1.25; }
        .tour-text p { margin:0; color:#475569; line-height:1.6; }
        .tour-frame { border:1px solid #cbd5e1; border-radius:.9rem; overflow:hidden; background:#fff; box-shadow:0 10px 30px rgba(15,23,42,.08); }
        .tour-frame-bar { display:flex; gap:.35rem; padding:.55rem .75rem; background:#f1f5f9; border-bottom:1px solid #e2e8f0; }
        .tour-frame-bar i { width:.6rem; height:.6rem; border-radius:999px; background:#cbd5e1; display:block; }
        .tour-frame img { display:block; width:100%; height:auto; }
        .tour-step--plain { grid-template-columns:1fr; }
        .tour-extras { display:flex; flex-wrap:wrap; justify-content:center; gap:.6rem; margin:1.5rem 0 0; }
        .tour-chip { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; border-radius:999px; padding:.4rem .9rem; font-size:.85rem; font-weight:600; }
        .tour-note { text-align:center; color:#64748b; font-size:.8rem; margin-top:1.5rem; }
        .tour-cta { margin-top:2.5rem; background:#2563eb; color:#fff; border-radius:1.25rem; padding:2rem 1.5rem; text-align:center; }
        .tour-cta h2 { margin:0 0 .4rem; font-size:1.5rem; font-weight:900; }
        .tour-cta p { margin:0 0 1.25rem; opacity:.9; }
        .tour-cta a { display:inline-block; margin:.25rem; padding:.75rem 1.4rem; border-radius:.8rem; font-weight:800; text-decoration:none; }
        .tour-cta .tour-btn-main { background:#fff; color:#1d4ed8; }
        .tour-cta .tour-btn-alt { border:1px solid rgba(255,255,255,.6); color:#fff; }
        @media (max-width:768px) {
            .tour { padding-top:4.5rem; }
            .tour-hero h1 { font-size:1.75rem; }
            .tour-step { grid-template-columns:1fr; gap:1rem; padding:1rem; }
            .tour-step:nth-child(even) .tour-text { order:0; }
        }
    </style>

    <div class="tour">
        <div class="tour-wrap">
            <div class="tour-hero">
                <span class="tour-kicker">Recorrido guiado</span>
                <h1>Conoce OpenDoctor por dentro</h1>
                <p>Mira cómo se ve el panel antes de crear tu cuenta. Elige cómo quieres recorrerlo.</p>
            </div>

            <div class="tour-tabs" role="tablist" aria-label="Tipo de profesional">
                @foreach ($audiences as $key => $a)
                    <button type="button" class="tour-tab" role="tab" id="tab-{{ $key }}" data-tour-tab="{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $a['label'] }}</button>
                @endforeach
            </div>

            @foreach ($audiences as $key => $a)
                <section class="tour-panel" role="tabpanel" id="panel-{{ $key }}" aria-labelledby="tab-{{ $key }}" @if (!$loop->first) hidden @endif>
                    <div class="tour-panel-head">
                        <h2>{{ $a['title'] }}</h2>
                        <p>{{ $a['intro'] }}</p>
                    </div>

                    @foreach ($a['steps'] as $i => $s)
                        @php $img = \App\Support\Tour\TourSteps::imageUrl($s['image']); @endphp
                        <article class="tour-step {{ $img ? '' : 'tour-step--plain' }}">
                            <div class="tour-text">
                                <span class="tour-num">{{ $i + 1 }}</span>
                                <h3>{{ $s['title'] }}</h3>
                                <p>{{ $s['text'] }}</p>
                            </div>
                            @if ($img)
                                <div class="tour-frame">
                                    <div class="tour-frame-bar"><i></i><i></i><i></i></div>
                                    <img src="{{ $img }}" alt="{{ $s['alt'] }}" loading="lazy" width="1366" height="641">
                                </div>
                            @endif
                        </article>
                    @endforeach

                    @if (!empty($a['extras']))
                        <div class="tour-extras">
                            @foreach ($a['extras'] as $e)
                                <span class="tour-chip">✓ {{ $e }}</span>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach

            <p class="tour-note">Las pantallas muestran datos de ejemplo: ningún paciente real aparece en este recorrido.</p>

            <div class="tour-cta">
                <h2>¿Listo para probarlo?</h2>
                <p>Crea tu cuenta gratis y empieza a recibir citas.</p>
                <a class="tour-btn-main" href="{{ $registerUrl }}">Crear mi cuenta</a>
                <a class="tour-btn-alt" href="{{ route('plans.index') }}">Ver planes</a>
                <a class="tour-btn-alt" href="{{ route('contact.show') }}">Hablar con nosotros</a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var tabs = document.querySelectorAll('[data-tour-tab]');
            function show(key) {
                tabs.forEach(function (t) {
                    var on = t.getAttribute('data-tour-tab') === key;
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    var p = document.getElementById('panel-' + t.getAttribute('data-tour-tab'));
                    if (p) { p.hidden = !on; }
                });
            }
            tabs.forEach(function (t) {
                t.addEventListener('click', function () {
                    var k = t.getAttribute('data-tour-tab');
                    show(k);
                    try { history.replaceState(null, '', '#' + k); } catch (e) {}
                });
            });
            var h = (location.hash || '').replace('#', '');
            if (h && document.getElementById('panel-' + h)) { show(h); }
        })();
    </script>
</x-guest-layout>
