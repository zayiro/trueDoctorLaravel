@php
    $breadcrumbs = [
        ['name' => 'Doctor', 'href' => route('partner.addresses.index')],
        ['name' => 'Mi firma electrónica'],
    ];
    $tz = 'America/Bogota';
    $updated = $doctor->signature_updated_at ? \Illuminate\Support\Carbon::parse($doctor->signature_updated_at)->setTimezone($tz)->format('d/m/Y H:i') : null;
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
<style>
    .fs-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 24px; box-shadow: 0 1px 2px rgba(15,23,42,.05); padding: 28px; }
    .fs-h1 { margin: 0; font-size: 22px; font-weight: 900; color: #0f172a; }
    .fs-p { margin: 8px 0 0; font-size: 14px; line-height: 1.6; color: #475569; }
    .fs-status { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 11px; font-weight: 900; text-transform: uppercase; letter-spacing: .05em; }
    .fs-st-on { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .fs-st-off { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
    .fs-ok { margin-bottom: 16px; padding: 12px 16px; border-radius: 14px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 13px; font-weight: 700; }
    .fs-err { margin-bottom: 16px; padding: 12px 16px; border-radius: 14px; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; font-size: 13px; font-weight: 700; }
    .fs-current { margin-top: 18px; padding: 14px 16px; border: 1px solid #e2e8f0; border-radius: 16px; background: #f8fafc; }
    .fs-current img { display: block; max-height: 90px; max-width: 100%; background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 8px; }
    .fs-meta { margin-top: 8px; font-size: 12px; color: #64748b; }
    .fs-tabs { display: flex; gap: 8px; margin-top: 22px; }
    .fs-tab { padding: 8px 16px; border-radius: 12px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 12px; font-weight: 900; cursor: pointer; }
    .fs-tab.is-on { background: #4f46e5; border-color: #4f46e5; color: #ffffff; }
    .fs-pad { margin-top: 12px; }
    .fs-canvas { display: block; width: 100%; height: 190px; border: 2px dashed #94a3b8; border-radius: 16px; background: #ffffff; touch-action: none; cursor: crosshair; }
    .fs-hint { margin-top: 6px; font-size: 11px; color: #94a3b8; }
    .fs-lab { display: block; margin-top: 16px; font-size: 11px; font-weight: 900; text-transform: uppercase; letter-spacing: .05em; color: #334155; }
    .fs-input { width: 100%; box-sizing: border-box; margin-top: 6px; border: 1px solid #cbd5e1; border-radius: 14px; padding: 10px 12px; font-size: 14px; color: #1e293b; }
    .fs-check { display: flex; align-items: flex-start; gap: 10px; margin-top: 16px; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 14px; background: #f8fafc; font-size: 12px; line-height: 1.5; color: #334155; }
    .fs-check input { margin-top: 3px; flex-shrink: 0; }
    .fs-btn { display: inline-block; margin-top: 18px; padding: 12px 22px; border: 0; border-radius: 14px; background: #4f46e5; color: #fff; font-size: 12px; font-weight: 900; text-transform: uppercase; letter-spacing: .06em; cursor: pointer; }
    .fs-btn:hover { background: #4338ca; }
    .fs-btn-ghost { display: inline-block; margin-top: 8px; padding: 7px 14px; border: 1px solid #cbd5e1; border-radius: 12px; background: #ffffff; color: #334155; font-size: 11px; font-weight: 900; cursor: pointer; }
    .fs-small { margin-top: 20px; font-size: 11px; line-height: 1.5; color: #94a3b8; }
    .fs-field-err { margin-top: 6px; font-size: 12px; font-weight: 700; color: #be123c; }
</style>

<div class="max-w-7xl mx-auto py-10 px-4 sm:px-6">
    @if (session('success'))<div class="fs-ok">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="fs-err">{{ session('error') }}</div>@endif

    <div class="fs-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
            <h1 class="fs-h1">Mi firma electrónica</h1>
            <span class="fs-status {{ $hasSignature ? 'fs-st-on' : 'fs-st-off' }}">{{ $hasSignature ? 'Firma cargada' : 'Falta tu firma' }}</span>
        </div>

        <p class="fs-p">Tu firma aparece en los certificados que emites (constancia de asistencia, certificado médico e incapacidad), junto con tu nombre, tu tarjeta profesional y un código de verificación. Sin firma cargada no puedes emitir certificados.</p>

        @if ($hasSignature)
            <div class="fs-current">
                <img src="{{ route('partner.signature.image') }}?v={{ substr((string) $doctor->signature_hash, 0, 12) }}" alt="Tu firma actual">
                <div class="fs-meta">Firma actual{{ $updated ? ' · guardada el ' . $updated : '' }}. Si la cambias, los certificados que ya emitiste conservan la firma con la que salieron.</div>
            </div>
        @endif

        <form method="POST" action="{{ route('partner.signature.store') }}" enctype="multipart/form-data" id="fs-form">
            @csrf
            <input type="hidden" name="signature_data" id="fs-data" value="">

            <div class="fs-tabs">
                <button type="button" class="fs-tab is-on" id="fs-tab-draw">Dibujar</button>
                <button type="button" class="fs-tab" id="fs-tab-upload">Subir imagen</button>
            </div>

            <div class="fs-pad" id="fs-pane-draw">
                <canvas id="fs-canvas" class="fs-canvas" aria-label="Espacio para dibujar tu firma"></canvas>
                <div class="fs-hint">Firma con el dedo o el mouse dentro del recuadro.</div>
                <button type="button" class="fs-btn-ghost" id="fs-clear">Borrar y empezar de nuevo</button>
            </div>

            <div class="fs-pad" id="fs-pane-upload" style="display:none;">
                <input type="file" name="signature_file" id="fs-file" accept="image/png,image/jpeg" class="fs-input">
                <div class="fs-hint">Imagen PNG o JPG de tu firma, de preferencia con fondo blanco o transparente. Máximo 1 MB.</div>
            </div>

            @error('signature_data')<div class="fs-field-err">{{ $message }}</div>@enderror
            @error('signature_file')<div class="fs-field-err">{{ $message }}</div>@enderror

            <label class="fs-lab" for="fs-pass">Tu contraseña (para confirmar que eres tú)</label>
            <input type="password" name="current_password" id="fs-pass" class="fs-input" autocomplete="current-password" required>
            @error('current_password')<div class="fs-field-err">{{ $message }}</div>@enderror

            <label class="fs-check">
                <input type="checkbox" name="declaration" value="1" required>
                <span>Declaro que esta es mi firma y autorizo su uso en los certificados que yo emita desde OpenDoctor.</span>
            </label>
            @error('declaration')<div class="fs-field-err">{{ $message }}</div>@enderror

            <button type="submit" class="fs-btn">Guardar firma</button>
        </form>

        <p class="fs-small">La imagen se guarda de forma privada y solo se usa para estampar tus certificados. Puedes actualizarla cuando quieras.</p>

        <style>
            .fs-ayuda { margin-top: 22px; border: 1px solid #e2e8f0; border-radius: 16px; background: #f8fafc; padding: 4px 16px; }
            .fs-ayuda summary { cursor: pointer; padding: 12px 0; font-size: 13px; font-weight: 900; color: #334155; }
            .fs-ayuda h3 { margin: 14px 0 4px; font-size: 13px; font-weight: 900; color: #0f172a; }
            .fs-ayuda p, .fs-ayuda li { font-size: 13px; line-height: 1.6; color: #475569; }
            .fs-ayuda ol, .fs-ayuda ul { margin: 6px 0 0; padding-left: 20px; }
            .fs-ayuda .fs-alerta { margin: 12px 0 8px; padding: 10px 12px; border-radius: 12px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 12px; font-weight: 700; line-height: 1.5; }
        </style>
        <details class="fs-ayuda">
            <summary>¿Qué firma puedo usar? Ya tengo una firma electrónica</summary>

            <h3>Lo que acepta OpenDoctor</h3>
            <p>Una <strong>imagen de tu firma</strong> (PNG o JPG), o la que dibujas aquí mismo con el dedo o el mouse. Esa imagen se estampa en tus certificados junto con tu nombre, tu tarjeta profesional y un código de verificación.</p>

            <h3>Si tienes una firma digital con archivo .p12 o .pfx</h3>
            <p>Ese archivo es tu certificado de firma digital (por ejemplo de Certicámara, GSE o Andes SCD). <strong>No lo subas aquí: OpenDoctor no lo recibe ni lo usa.</strong> Lo que sí puedes hacer es llevar a OpenDoctor <em>la imagen</em> de tu firma:</p>
            <ol>
                <li>Abre un documento que ya hayas firmado con tu certificado, o usa la imagen de firma que te dio tu proveedor.</li>
                <li>Recorta solo tu firma (una captura de pantalla recortada sirve) o expórtala como imagen PNG o JPG.</li>
                <li>Si puedes, deja el fondo blanco o transparente y sin otros textos alrededor.</li>
                <li>Súbela en la pestaña «Subir imagen» de arriba, escribe tu contraseña y guarda.</li>
            </ol>
            <p>Si no tienes la imagen a mano, también puedes dibujar tu firma en la pestaña «Dibujar».</p>

            <div class="fs-alerta">Nunca compartas tu archivo .p12/.pfx ni su clave con nadie, tampoco con soporte de OpenDoctor. Quien lo tenga puede firmar a tu nombre.</div>
            <p>Importante: la imagen que cargas aquí es la firma que se muestra en el certificado; no reemplaza ni incorpora tu firma digital criptográfica.</p>
        </details>
    </div>
</div>

<script>
(function () {
    var canvas = document.getElementById('fs-canvas');
    if (!canvas) { return; }
    var ctx = canvas.getContext('2d');
    var drawing = false;
    var dirty = false;
    var mode = 'draw';

    function setup() {
        var r = canvas.getBoundingClientRect();
        var ratio = window.devicePixelRatio || 1;
        canvas.width = Math.max(1, Math.round(r.width * ratio));
        canvas.height = Math.max(1, Math.round(r.height * ratio));
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.lineWidth = 2.4;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#111827';
        dirty = false;
    }

    function pos(e) {
        var r = canvas.getBoundingClientRect();
        return { x: e.clientX - r.left, y: e.clientY - r.top };
    }

    canvas.addEventListener('pointerdown', function (e) {
        drawing = true;
        canvas.setPointerCapture(e.pointerId);
        var p = pos(e);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
        ctx.lineTo(p.x + 0.1, p.y + 0.1);
        ctx.stroke();
        dirty = true;
        e.preventDefault();
    });
    canvas.addEventListener('pointermove', function (e) {
        if (!drawing) { return; }
        var p = pos(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
        e.preventDefault();
    });
    function stop() { drawing = false; }
    canvas.addEventListener('pointerup', stop);
    canvas.addEventListener('pointercancel', stop);
    canvas.addEventListener('pointerleave', stop);

    document.getElementById('fs-clear').addEventListener('click', setup);

    var tabDraw = document.getElementById('fs-tab-draw');
    var tabUpload = document.getElementById('fs-tab-upload');
    var paneDraw = document.getElementById('fs-pane-draw');
    var paneUpload = document.getElementById('fs-pane-upload');

    function show(which) {
        mode = which;
        paneDraw.style.display = which === 'draw' ? '' : 'none';
        paneUpload.style.display = which === 'upload' ? '' : 'none';
        tabDraw.className = 'fs-tab' + (which === 'draw' ? ' is-on' : '');
        tabUpload.className = 'fs-tab' + (which === 'upload' ? ' is-on' : '');
        if (which === 'draw') { setup(); }
    }
    tabDraw.addEventListener('click', function () { show('draw'); });
    tabUpload.addEventListener('click', function () { show('upload'); });

    document.getElementById('fs-form').addEventListener('submit', function (e) {
        var data = document.getElementById('fs-data');
        var file = document.getElementById('fs-file');
        if (mode === 'draw') {
            if (!dirty) {
                e.preventDefault();
                alert('Dibuja tu firma dentro del recuadro antes de guardar.');
                return;
            }
            file.value = '';
            data.value = canvas.toDataURL('image/png');
        } else {
            data.value = '';
            if (!file.files || !file.files.length) {
                e.preventDefault();
                alert('Elige la imagen de tu firma antes de guardar.');
            }
        }
    });

    setup();
})();
</script>
</x-admin-layout>
