{{-- menu-contraible-roles: v2 (selectores por descendiente: sirve a los 4 sidebars, aunque el texto vaya dentro de un div). Antes: menú lateral contraíble (administrador, doctor, clínica y paciente). Solo CSS + JS; no toca los 4 sidebars. --}}
<style>
    @media (min-width: 640px) {
        #top-bar-sidebar, .od-main { transition: width .25s ease, margin-left .25s ease; }
        html.od-sb-collapsed #top-bar-sidebar { width: 4.5rem; }
        html.od-sb-collapsed .od-main { margin-left: 4.5rem; }
        html.od-sb-collapsed #top-bar-sidebar { cursor: e-resize; }
        html.od-sb-collapsed #top-bar-sidebar a, html.od-sb-collapsed #top-bar-sidebar button[type=button] { cursor: pointer; }

        /* Bloque del usuario: solo el avatar */
        html.od-sb-collapsed #top-bar-sidebar .space-x-3 > .truncate { display: none; }
        html.od-sb-collapsed #top-bar-sidebar .border-b { justify-content: center; }
        /* Marca opendoctor + etiqueta */
        html.od-sb-collapsed #top-bar-sidebar .ps-2.mb-6 { display: none; }
        /* Enlaces: solo el ícono */
        html.od-sb-collapsed #top-bar-sidebar ul { scrollbar-width: none; padding-right: 0; }
        html.od-sb-collapsed #top-bar-sidebar ul::-webkit-scrollbar { display: none; }
        html.od-sb-collapsed #top-bar-sidebar ul a, html.od-sb-collapsed #top-bar-sidebar ul button { position: relative; justify-content: center; }
        html.od-sb-collapsed #top-bar-sidebar ul a span.ms-3, html.od-sb-collapsed #top-bar-sidebar ul button span.ms-3 { display: none; }
        html.od-sb-collapsed #top-bar-sidebar ul button > svg { display: none; }
        html.od-sb-collapsed #top-bar-sidebar ul a > div, html.od-sb-collapsed #top-bar-sidebar ul button > div { justify-content: center; }
        html.od-sb-collapsed #top-bar-sidebar .space-x-3 > div:first-child { flex-shrink: 0; }
        html.od-sb-collapsed #top-bar-sidebar ul a.border-l-4, html.od-sb-collapsed #top-bar-sidebar ul button.border-l-4 { border-left-width: 0; box-shadow: inset 3px 0 0 #2563eb; }
        /* Burbuja de notificaciones: punto rojo en la esquina del ícono */
        html.od-sb-collapsed #top-bar-sidebar ul a span.bg-red-500 { position: absolute; top: 4px; right: 6px; font-size: 0; min-width: 9px; height: 9px; padding: 0; }
        /* Títulos de sección: línea fina */
        html.od-sb-collapsed #top-bar-sidebar ul > li > div.uppercase { font-size: 0; height: 1px; padding: 0; margin: 12px 8px 6px; background: #e2e8f0; }

        #od-sb-toggle { position: absolute; top: 5.5rem; right: -13px; z-index: 50; width: 26px; height: 26px; border-radius: 9999px; background: #fff; border: 1px solid #cbd5e1; color: #475569; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(15,23,42,.15); cursor: pointer; padding: 0; }
        #od-sb-toggle:hover { background: #eff6ff; color: #2563eb; border-color: #93c5fd; }
        #od-sb-toggle svg { width: 14px; height: 14px; transition: transform .25s ease; }
        html.od-sb-collapsed #od-sb-toggle svg { transform: rotate(180deg); }
    }
    @media (max-width: 639px) { #od-sb-toggle { display: none; } }
</style>
<script>
    (function () {
        var KEY = 'od.sidebar.collapsed', root = document.documentElement;
        function leer() { try { return localStorage.getItem(KEY) === '1'; } catch (e) { return false; } }
        function guardar(v) { try { localStorage.setItem(KEY, v ? '1' : '0'); } catch (e) {} }
        if (leer()) { root.classList.add('od-sb-collapsed'); }

        function aplicar(v, btn) {
            root.classList.toggle('od-sb-collapsed', v);
            guardar(v);
            if (btn) {
                btn.setAttribute('aria-expanded', v ? 'false' : 'true');
                btn.setAttribute('aria-label', v ? 'Expandir menú' : 'Contraer menú');
                btn.title = v ? 'Expandir menú' : 'Contraer menú';
            }
            // calendarios y tablas recalculan su ancho cuando termina la animación
            setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 300);
        }

        document.addEventListener('DOMContentLoaded', function () {
            var aside = document.getElementById('top-bar-sidebar');
            if (!aside) { return; }

            // nombre del ítem como tooltip (útil cuando el menú está contraído)
            aside.querySelectorAll('ul a, ul button').forEach(function (a) {
                var t = a.querySelector('span.ms-3');
                if (t && !a.title) { a.title = t.textContent.trim(); }
            });

            var btn = document.createElement('button');
            btn.id = 'od-sb-toggle';
            btn.type = 'button';
            btn.innerHTML = '<svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>';
            aside.appendChild(btn);
            aplicar(root.classList.contains('od-sb-collapsed'), btn);
            // aplicar() guardó el estado leído; no cambia nada

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                aplicar(!root.classList.contains('od-sb-collapsed'), btn);
            });

            // con el menú contraído, un clic en el panel (fuera de los enlaces) lo expande
            aside.addEventListener('click', function (e) {
                if (!root.classList.contains('od-sb-collapsed')) { return; }
                if (e.target.closest('a') || e.target.closest('#od-sb-toggle')) { return; }
                aplicar(false, btn);
            });
        });
    })();
</script>
