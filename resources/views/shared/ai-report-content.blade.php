@php
    // Contenido del informe clínico con IA. Neutral: lo usan la pantalla del paciente y la tarjeta del médico.
    // Recibe $data (ya normalizado por PatientReportText::normalize) y $audience ('patient' | 'doctor').
    $d = is_array($data ?? null) ? $data : [];
    $isPatient = ($audience ?? 'patient') === 'patient';
    $blocks = [
        ['key' => 'alertas', 'title' => 'Alertas', 'fg' => '#991b1b', 'bg' => '#fef2f2', 'bd' => '#fecaca'],
        ['key' => 'condiciones_y_antecedentes', 'title' => 'Condiciones y antecedentes', 'fg' => '#334155', 'bg' => '#f8fafc', 'bd' => '#e2e8f0'],
        ['key' => 'medicacion_actual', 'title' => 'Medicación actual', 'fg' => '#334155', 'bg' => '#f8fafc', 'bd' => '#e2e8f0'],
        ['key' => 'hallazgos_consultas', 'title' => $isPatient ? 'Lo registrado en tus consultas' : 'Hallazgos de consultas anteriores', 'fg' => '#334155', 'bg' => '#f8fafc', 'bd' => '#e2e8f0'],
        ['key' => 'hallazgos_examenes', 'title' => $isPatient ? 'De los archivos que incluiste (leídos por IA, sin validar por un médico)' : 'De archivos adjuntos por el paciente (leídos por IA, sin validar)', 'fg' => '#3730a3', 'bg' => '#eef2ff', 'bd' => '#c7d2fe'],
        ['key' => 'datos_faltantes', 'title' => $isPatient ? 'Para mejorar tu informe, completa' : 'Información que falta en el perfil', 'fg' => '#92400e', 'bg' => '#fffbeb', 'bd' => '#fde68a'],
    ];
@endphp
<div style="display:grid;gap:12px;">
    @if (!empty($d['resumen']))
        <p style="margin:0;font-size:14px;line-height:1.6;color:#1e293b;">{{ $d['resumen'] }}</p>
    @endif
    @if (($d['info_suficiente'] ?? true) === false)
        <p style="margin:0;font-size:12px;color:#92400e;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:8px 12px;">
            {{ $isPatient ? 'Todavía tenemos pocos datos tuyos, por eso este resumen es breve.' : 'El perfil tiene pocos datos, por eso este resumen es breve.' }}
        </p>
    @endif
    @foreach ($blocks as $b)
        @php $items = is_array($d[$b['key']] ?? null) ? $d[$b['key']] : []; @endphp
        @if (count($items) > 0)
            <div style="border:1px solid {{ $b['bd'] }};background:{{ $b['bg'] }};border-radius:14px;padding:10px 14px;">
                <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:{{ $b['fg'] }};margin-bottom:4px;">{{ $b['title'] }}</div>
                <ul style="margin:0;padding-left:18px;font-size:13px;line-height:1.55;color:#334155;">
                    @foreach ($items as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endforeach
</div>
