<footer class="od-footer">
    <style>
        .od-footer { background:#fff; border-top:1px solid #f1f5f9; margin-top:auto; padding:40px 0 24px; }
        .od-footer * { box-sizing:border-box; }
        .od-footer-wrap { max-width:80rem; margin:0 auto; padding:0 16px; }
        .od-footer-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:32px 24px; }
        .od-footer-brand { grid-column:1 / -1; }
        .od-footer-logo { font-size:1.25rem; font-weight:900; letter-spacing:-0.02em; color:#0f172a; }
        .od-footer-logo .d { color:#4f46e5; } .od-footer-logo .o { color:#047857; }
        .od-footer-tag { margin:8px 0 14px; font-size:.8125rem; line-height:1.5; color:#64748b; max-width:22rem; }
        .od-footer-status { display:inline-flex; align-items:center; gap:6px; padding:2px 10px; border-radius:999px; font-size:.75rem; font-weight:700; background:#ecfdf5; color:#047857; border:1px solid #d1fae5; }
        .od-footer-dot { width:6px; height:6px; border-radius:999px; background:#10b981; animation:od-pulse 2s cubic-bezier(.4,0,.6,1) infinite; }
        @keyframes od-pulse { 50% { opacity:.4; } }
        .od-footer-social { display:flex; gap:10px; margin-top:14px; }
        .od-footer-social a { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:999px; background:#f1f5f9; color:#64748b; transition:background .15s, color .15s, transform .15s; }
        .od-footer-social a:hover { background:#4f46e5; color:#fff; transform:translateY(-1px); }
        .od-footer-social a:focus-visible { outline:2px solid #4f46e5; outline-offset:2px; }
        .od-footer-title { margin:0 0 12px; font-size:.6875rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:#0f172a; }
        .od-footer-list { list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:10px; }
        .od-footer-list a { font-size:.875rem; font-weight:500; color:#64748b; text-decoration:none; transition:color .15s; }
        .od-footer-list a:hover { color:#4f46e5; }
        .od-footer-new { margin-left:6px; padding:1px 7px; border-radius:999px; font-size:.625rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; background:#eef2ff; color:#4f46e5; vertical-align:middle; }
        .od-footer-bottom { margin-top:32px; padding-top:20px; border-top:1px solid #f1f5f9; display:flex; flex-direction:column; align-items:center; gap:4px; text-align:center; font-size:.75rem; color:#64748b; }
        .od-footer-bottom a { font-weight:600; color:#64748b; text-decoration:none; } .od-footer-bottom a:hover { color:#4f46e5; }
        @media (min-width:768px) {
            .od-footer-grid { grid-template-columns:minmax(0,1.6fr) repeat(3, minmax(0,1fr)); gap:32px; }
            .od-footer-brand { grid-column:auto; }
            .od-footer-bottom { flex-direction:row; justify-content:space-between; }
        }
        @media (min-width:1024px) { .od-footer-wrap { padding:0 32px; } }
    </style>

    <div class="od-footer-wrap">
        <div class="od-footer-grid">

            <!-- Marca -->
            <div class="od-footer-brand">
                <div class="od-footer-logo">Open<span class="d">Doctor</span><span class="o">Online</span></div>
                <p class="od-footer-tag">Consulta médica en línea y agenda tus citas con doctores verificados.</p>
                <span class="od-footer-status"><span class="od-footer-dot"></span>SaaS Activo</span>
                @if (collect(config('social.links', []))->contains(fn ($l) => !empty($l['url'])))
                    <div class="od-footer-social">
                        @foreach (config('social.links', []) as $name => $link)
                            @if (!empty($link['url']))
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $link['label'] ?? ucfirst($name) }}" title="{{ $link['label'] ?? ucfirst($name) }}"><x-social-icon :name="$name" /></a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Plataforma -->
            <nav aria-label="Plataforma">
                <h3 class="od-footer-title">Plataforma</h3>
                <ul class="od-footer-list">
                    <li><a href="{{ url('/search?specialty=medicina-general') }}">Agendar Cita Médica Particular</a></li>
                    <li><a href="{{ route('medical-analysis.index') }}">Exámenes Médicos IA</a></li>
                    <li><a href="{{ route('skin-analysis.index') }}">Analisis de Piel IA</a></li>
                    <li><a href="{{ route('doctors.landing') }}">Doctores cerca de mí</a></li>
                    <li><a href="{{ \Illuminate\Support\Facades\Route::has('publications.index') ? route('publications.index') : url('/publications') }}">Publicaciones de médicos</a></li>
                    @if (\Illuminate\Support\Facades\Route::has('questions.index') && \App\Services\Questions\QuestionSettings::enabled())
                        <li><a href="{{ route('questions.index') }}">Preguntas a médicos</a></li>
                    @endif
                    <li><a href="{{ route('ai-chat.landing') }}">Chat de Salud IA<span class="od-footer-new">Nuevo</span></a></li>
                    <li><a href="{{ route('tour.show') }}">Recorrido por la plataforma</a></li>
                    <li><a href="{{ route('plans.index') }}">Planes</a></li>
                    @php($odEcoPdf = 'OpenDoctorOnline_Ecosistema-de-Salud-Digital-y-Médico-IA.pdf')
                    @if (is_file(public_path('images/' . $odEcoPdf)))
                        <li><a href="{{ asset('images/' . rawurlencode($odEcoPdf)) }}" id="od-eco-link" target="_blank" rel="noopener">Ecosistema</a></li>
                    @endif
                </ul>
            </nav>

            <!-- Ayuda -->
            <nav aria-label="Ayuda">
                <h3 class="od-footer-title">Ayuda</h3>
                <ul class="od-footer-list">
                    <li><a href="{{ route('contact.show') }}">Contáctenos</a></li>
                    <li><a href="{{ route('support.show') }}">Soporte Técnico</a></li>
                    <li><a href="{{ route('about.show') }}">¿Quiénes somos?</a></li>
                    <li><a href="{{ \Illuminate\Support\Facades\Route::has('site-map.show') ? route('site-map.show') : url('/mapa-del-sitio') }}">Mapa del sitio</a></li>
                </ul>
            </nav>

            <!-- Legal -->
            <nav aria-label="Legal">
                <h3 class="od-footer-title">Legal</h3>
                <ul class="od-footer-list">
                    <li><a href="{{ route('terms.show') }}">Términos de Servicio</a></li>
                    <li><a href="{{ route('privacy.show') }}">Privacidad y Tratamiento de Datos</a></li>
                    <li><a href="#" onclick="if (window.odCookiePrefs) { window.odCookiePrefs(); } return false;">Preferencias de cookies</a></li>
                    <li><a href="https://web.sispro.gov.co/THS/Cliente/ConsultasPublicas/ConsultaPublicaDeTHxIdentificacion.aspx" target="_blank" rel="noopener">ReTHUS</a></li>
                </ul>
            </nav>
        </div>

        <div class="od-footer-bottom">
            <span>© {{ date('Y') }} OpenDoctorOnline. Todos los derechos reservados.</span>
            <span>Desarrollado por <a href="https://opendoctor.online">opendoctor.online</a></span>
        </div>
    </div>

    {{-- Ecosistema: ventana emergente con el PDF (escritorio). En celular/tableta se abre en pestaña nueva. --}}
    @if (isset($odEcoPdf) && is_file(public_path('images/' . $odEcoPdf)))
    <style>
        .od-eco-modal { position:fixed; inset:0; z-index:9999; display:none; align-items:center; justify-content:center; padding:24px; background:rgba(15,23,42,.62); }
        .od-eco-modal.is-open { display:flex; }
        .od-eco-box { display:flex; flex-direction:column; width:min(1080px,100%); height:min(92vh,900px); background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 25px 60px rgba(15,23,42,.35); }
        .od-eco-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 16px; border-bottom:1px solid #e2e8f0; }
        .od-eco-title { margin:0; font-size:.9375rem; font-weight:800; color:#0f172a; }
        .od-eco-actions { display:flex; align-items:center; gap:8px; }
        .od-eco-newtab { display:inline-flex; align-items:center; padding:7px 12px; border-radius:999px; font-size:.8125rem; font-weight:700; color:#4f46e5; background:#eef2ff; text-decoration:none; transition:background .15s; }
        .od-eco-newtab:hover { background:#e0e7ff; }
        .od-eco-close { display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; border:0; border-radius:999px; background:#f1f5f9; color:#475569; cursor:pointer; transition:background .15s, color .15s; }
        .od-eco-close:hover { background:#4f46e5; color:#fff; }
        .od-eco-newtab:focus-visible, .od-eco-close:focus-visible { outline:2px solid #4f46e5; outline-offset:2px; }
        .od-eco-body { position:relative; flex:1 1 auto; background:#f8fafc; }
        .od-eco-frame { position:absolute; inset:0; width:100%; height:100%; border:0; }
        .od-eco-hint { margin:0; padding:8px 16px; border-top:1px solid #e2e8f0; font-size:.75rem; color:#64748b; text-align:center; }
        .od-eco-hint a { font-weight:700; color:#4f46e5; text-decoration:none; }
        .od-eco-hint a:hover { text-decoration:underline; }
    </style>

    <div class="od-eco-modal" id="od-eco-modal" role="dialog" aria-modal="true" aria-labelledby="od-eco-title" aria-hidden="true">
        <div class="od-eco-box">
            <div class="od-eco-head">
                <h2 class="od-eco-title" id="od-eco-title">Ecosistema OpenDoctorOnline</h2>
                <div class="od-eco-actions">
                    <a class="od-eco-newtab" href="{{ asset('images/' . rawurlencode($odEcoPdf)) }}" target="_blank" rel="noopener">Abrir en pestaña nueva</a>
                    <button type="button" class="od-eco-close" id="od-eco-close" aria-label="Cerrar">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
            </div>
            <div class="od-eco-body">
                <iframe class="od-eco-frame" id="od-eco-frame" title="Ecosistema de Salud Digital y Médico IA" loading="lazy"></iframe>
            </div>
            <p class="od-eco-hint">¿No se ve el documento? <a href="{{ asset('images/' . rawurlencode($odEcoPdf)) }}" target="_blank" rel="noopener">Ábrelo en una pestaña nueva</a>.</p>
        </div>
    </div>

    <script>
    (function () {
        var link = document.getElementById('od-eco-link');
        var modal = document.getElementById('od-eco-modal');
        var frame = document.getElementById('od-eco-frame');
        var closeBtn = document.getElementById('od-eco-close');
        if (!link || !modal || !frame || !closeBtn) { return; }
        var previo = null;

        // Solo en pantallas grandes con mouse. En celular/tableta el visor de PDF integrado no funciona bien: pestaña nueva.
        function esEscritorio() {
            return window.matchMedia('(min-width: 900px)').matches && window.matchMedia('(pointer: fine)').matches;
        }
        function abrir() {
            previo = document.activeElement;
            if (!frame.getAttribute('src')) { frame.setAttribute('src', link.href + '#view=FitH'); }
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            closeBtn.focus();
        }
        function cerrar() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (previo && previo.focus) { previo.focus(); }
        }
        link.addEventListener('click', function (e) {
            if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) { return; }
            if (!esEscritorio()) { return; }
            e.preventDefault();
            abrir();
        });
        closeBtn.addEventListener('click', cerrar);
        modal.addEventListener('mousedown', function (e) { if (e.target === modal) { cerrar(); } });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) { cerrar(); }
        });
        document.addEventListener('focusin', function (e) {
            if (modal.classList.contains('is-open') && !modal.contains(e.target)) { closeBtn.focus(); }
        });
    })();
    </script>
    @endif
</footer>
