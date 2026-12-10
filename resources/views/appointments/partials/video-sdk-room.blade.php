{{--
    Sala de telemedicina con Zoom Video SDK (UI Toolkit 2.6.10-1, autohospedado en public/vendor/zoom-uitoolkit, versión fija).
    Solo se incluye cuando la cita tiene una sala nueva ($videoSdk). Expone window.OpenDoctorVideoRoom para la sala (room.blade.php).
    Para cambiar de versión: reemplaza la carpeta public/vendor/zoom-uitoolkit/<versión> y cambia $uikitVersion.
--}}
@php $uikitVersion = '2.6.10-1'; @endphp
<link rel="stylesheet" href="{{ asset('vendor/zoom-uitoolkit/' . $uikitVersion . '/videosdk-ui-toolkit.css') }}">
<script src="{{ asset('vendor/zoom-uitoolkit/' . $uikitVersion . '/videosdk-ui-toolkit.min.umd.js') }}"></script>
<script>
(function () {
    var container = null, hooks = {}, active = false, lastReason = null, bound = false;

    function kit() {
        var k = window.UIToolkit;
        return k && typeof k.joinSession === 'function' ? k : null;
    }

    function bindOnce(k) {
        if (bound) return;
        bound = true;
        k.onSessionJoined(function () {
            active = true;
            try {
                // Motivo del cierre (p. ej. «ended by host») para explicarlo en pantalla
                var c = k.getClient();
                if (c && typeof c.on === 'function') {
                    c.on('connection-change', function (p) {
                        if (p && p.state === 'Closed') lastReason = p.reason || null;
                    });
                }
            } catch (e) { /* no es crítico */ }
            if (hooks.onJoined) hooks.onJoined();
        });
        k.onSessionClosed(function () {
            active = false;
            if (hooks.onClosed) hooks.onClosed({ reason: lastReason });
        });
    }

    // Engancha los eventos apenas el toolkit tenga su configuración (la crea joinSession); reintenta unos instantes
    function bindWhenReady(k, tries) {
        tries = tries || 0;
        try { bindOnce(k); }
        catch (e) {
            bound = false;
            if (tries < 100) setTimeout(function () { bindWhenReady(k, tries + 1); }, 50);
        }
    }

    // Textos de la sala en español: el toolkit solo trae inglés y chino, así que cargamos nuestro paquete es-ES.
    // Si algo falla, no pasa nada: la sala sigue en inglés. No toca el flujo de entrada a la sala.
    function applyLanguage(k, tries) {
        tries = tries || 0;
        try {
            k.i18n.setLanguage('es-ES', {{ \Illuminate\Support\Js::from(asset('vendor/zoom-uitoolkit/lang/es-ES.json') . '?v=1') }});
        } catch (e) {
            if (tries < 100) setTimeout(function () { applyLanguage(k, tries + 1); }, 50);
        }
    }

    window.OpenDoctorVideoRoom = {
        ready: function () { return !!kit(); },
        active: function () { return active; },

        // cfg: { token, sessionName, userName }
        join: function (el, cfg, h) {
            var k = kit();
            if (!k) return Promise.reject(new Error('UIToolkit no está definido'));
            container = el;
            hooks = h || {};
            // El UI Toolkit solo acepta onSessionJoined/onSessionClosed DESPUÉS de llamar a joinSession
            var joining = k.joinSession(el, {
                videoSDKJWT: cfg.token,
                sessionName: cfg.sessionName,
                userName: cfg.userName,
                leaveOnPageUnload: true,
                featuresOptions: {
                    // Sin vista previa: entra directo (la vista previa exigía pulsar «Join Session» a tiempo y el botón quedaba cortado). Cámara y micrófono se cambian dentro de la sala (Ajustes)
                    preview:     { enable: false },
                    video:       { enable: true },
                    audio:       { enable: true },
                    share:       { enable: true },
                    chat:        { enable: true, enableEmoji: true },
                    users:       { enable: true },
                    settings:    { enable: true },
                    leave:       { enable: true },
                    // Fuera de una consulta médica privada: grabar en la nube, invitar a terceros, llamar por teléfono, subsalas y encuesta
                    recording:   { enable: false },
                    invite:      { enable: false },
                    phone:       { enable: false },
                    subsession:  { enable: false },
                    feedback:    { enable: false },
                    caption:     { enable: false }
                }
            });
            bindWhenReady(k);
            applyLanguage(k);
            return joining;
        },

        // El anfitrión termina la sesión para todos; un participante solo sale.
        end: function () {
            var k = kit();
            if (!k) return Promise.resolve();
            try {
                var c = k.getClient();
                var me = c && typeof c.getCurrentUserInfo === 'function' ? c.getCurrentUserInfo() : null;
                if (c && me && me.isHost) return Promise.resolve(c.leave(true)).catch(function () {});
            } catch (e) { /* cae a salir */ }
            return Promise.resolve(k.closeSession(container || undefined)).catch(function () {});
        },

        // Salir de la sesión y liberar cámara y micrófono
        leave: function () {
            var k = kit();
            if (!k) return Promise.resolve();
            return Promise.resolve(k.closeSession(container || undefined)).catch(function () {})
                .then(function () { try { return k.destroy(); } catch (e) {} });
        }
    };
})();
</script>
