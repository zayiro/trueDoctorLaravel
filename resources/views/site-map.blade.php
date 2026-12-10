@php
    // Enlaces fijos. Si una ruta con nombre no existiera, se usa su URL directa: la página pública nunca debe fallar.
    $u = fn (string $name, string $fallback) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : url($fallback);

    $groups = [
        ['t' => 'Encuentra atención', 'links' => [
            ['Inicio', $u('home', '/')],
            ['Buscar médicos y clínicas', $u('search', '/search')],
            ['Doctores cerca de mí', $u('doctors.landing', '/doctores-cerca-de-mi')],
            ['Buscar por síntomas', $u('search.symptom.view', '/search-symptom')],
            ['Guías de orientación por síntomas', $u('symptom.index', '/sintomas')],
            ['Publicaciones de médicos', $u('publications.index', '/publications')],
        ]],
        ['t' => 'Servicios con inteligencia artificial', 'links' => [
            ['Chat de Salud con IA', $u('ai-chat.landing', '/chat-salud-ia')],
            ['Términos del Chat de Salud con IA', $u('ai-chat.terms', '/chat-salud-ia/terminos')],
            ['Análisis de exámenes médicos', $u('medical-analysis.index', '/medical-analysis')],
            ['Análisis de piel', $u('skin-analysis.index', '/skin-analysis')],
        ]],
        ['t' => 'Para médicos y clínicas', 'links' => [
            ['Planes y tarifas', $u('plans.index', '/plans/show')],
            ['Recorrido por la plataforma', $u('tour.show', '/tour')],
            ['Crear cuenta: elige tu perfil', $u('register.options', '/register-options')],
            ['Registro de médicos', $u('partner.register', '/register-partner')],
            ['Registro de centros médicos', $u('clinic.register', '/register-clinic')],
        ]],
        ['t' => 'Tu cuenta', 'links' => [
            ['Iniciar sesión', $u('login', '/login')],
            ['Crear cuenta de paciente', $u('register', '/register')],
        ]],
        ['t' => 'Ayuda e información', 'links' => [
            ['Contáctenos', $u('contact.show', '/contact')],
            ['Soporte técnico', $u('support.show', '/support')],
            ['¿Quiénes somos?', $u('about.show', '/about')],
            ['Términos de servicio', $u('terms.show', '/terms')],
            ['Privacidad y tratamiento de datos', $u('privacy.show', '/privacy')],
        ]],
    ];
@endphp
<x-guest-layout
    meta_title="Mapa del sitio | OpenDoctor Online"
    meta_description="Todas las secciones de OpenDoctor Online en un solo lugar: buscador de médicos y clínicas, especialidades, guías de síntomas, servicios con IA, planes y ayuda."
    keywords="mapa del sitio, opendoctor, especialidades médicas, guías de síntomas, citas médicas en línea"
>
    <style>
        .mp-wrap{max-width:72rem;margin:0 auto;padding:0 1rem}
        .mp-hero{padding:2.5rem 1.5rem;text-align:center;background:linear-gradient(135deg,#0f766e 0%,#0e7490 100%);border-radius:1.25rem;color:#fff}
        .mp-hero h1{margin:0;font-size:clamp(1.6rem,3.5vw,2.2rem);font-weight:900;letter-spacing:-.01em}
        .mp-hero p{margin:.6rem auto 0;max-width:38rem;font-size:1rem;line-height:1.6;color:#ccfbf1}
        .mp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(15.5rem,1fr));gap:1rem;margin-top:1.5rem}
        .mp-card{padding:1.25rem 1.35rem;background:#fff;border:1px solid #e2e8f0;border-radius:1rem}
        .mp-card h2{margin:0 0 .7rem;font-size:.78rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:#0f172a}
        .mp-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:.5rem}
        .mp-list a{font-size:.92rem;font-weight:500;color:#475569;text-decoration:none}
        .mp-list a:hover{color:#0f766e;text-decoration:underline}
        .mp-big{margin-top:1rem;padding:1.35rem 1.5rem;background:#fff;border:1px solid #e2e8f0;border-radius:1rem}
        .mp-big h2{margin:0 0 .25rem;font-size:1.05rem;font-weight:800;color:#0f172a}
        .mp-big > p{margin:0 0 .9rem;font-size:.88rem;line-height:1.55;color:#64748b}
        .mp-cols{list-style:none;margin:0;padding:0;column-width:14.5rem;column-gap:1.5rem}
        .mp-cols li{break-inside:avoid;padding:.18rem 0}
        .mp-cols a{font-size:.9rem;color:#475569;text-decoration:none}
        .mp-cols a:hover{color:#0f766e;text-decoration:underline}
        .mp-more{display:inline-block;margin-top:.9rem;font-size:.9rem;font-weight:700;color:#0f766e;text-decoration:none}
        .mp-more:hover{text-decoration:underline}
        .mp-foot{margin:1.25rem 0 0;text-align:center;font-size:.8rem;color:#94a3b8}
        .mp-foot a{color:#64748b}
    </style>

    <main class="min-h-screen bg-slate-50 py-12 px-4 sm:px-6 lg:px-8 mt-8" data-site-map>
        <div class="mp-wrap">
            <header class="mp-hero">
                <h1>Mapa del sitio</h1>
                <p>Todo OpenDoctorOnline en un solo lugar: encuentra especialistas, guías de síntomas, servicios con IA y ayuda.</p>
            </header>

            <nav aria-label="Mapa del sitio">
                <div class="mp-grid">
                    @foreach ($groups as $g)
                        <section class="mp-card">
                            <h2>{{ $g['t'] }}</h2>
                            <ul class="mp-list">
                                @foreach ($g['links'] as $l)
                                    <li><a href="{{ $l[1] }}">{{ $l[0] }}</a></li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>

                @if (count($specialties) > 0)
                    <section class="mp-big">
                        <h2>Especialidades médicas</h2>
                        <p>Elige una especialidad para ver médicos y clínicas disponibles.</p>
                        <ul class="mp-cols">
                            @foreach ($specialties as $s)
                                <li><a href="{{ $u('search', '/search') }}?specialty={{ $s['slug'] }}">{{ $s['name'] }}</a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if (count($symptoms) > 0)
                    <section class="mp-big">
                        <h2>Guías de orientación por síntomas</h2>
                        <p>Las guías más consultadas. Son orientativas y no reemplazan una consulta médica.</p>
                        <ul class="mp-cols">
                            @foreach ($symptoms as $s)
                                <li><a href="{{ url('/sintomas/' . $s['slug']) }}">{{ $s['name'] }}</a></li>
                            @endforeach
                        </ul>
                        <a class="mp-more" href="{{ $u('symptom.index', '/sintomas') }}">Ver las {{ $symptomTotal }} guías →</a>
                    </section>
                @endif
            </nav>

            <p class="mp-foot">¿Eres un buscador o una herramienta? Tenemos también el <a href="{{ url('/sitemap.xml') }}">mapa en XML</a>.</p>
        </div>
    </main>
</x-guest-layout>
