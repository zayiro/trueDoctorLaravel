@php
    // Tarjeta «Mi informe con IA» del dashboard. Solo si el administrador ya anunció el informe. Una sola fuente: PatientReportViewer.
    $arReport = (isset($patient) && $patient && \App\Services\Patients\PatientProfileSettings::aiReportAnnounced())
        ? \App\Services\PatientReport\PatientReportViewer::forPatient($patient, false)
        : null;
@endphp
@if ($arReport && $arReport['state'] !== 'not_eligible')
    <div id="patient-ai-report-card" style="background:#ffffff;border:1px solid #e2e8f0;border-radius:2rem;padding:24px;box-shadow:0 10px 15px -3px rgba(0,0,0,.08);">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:16px;">
            <div style="flex:1;min-width:240px;">
                <span style="display:block;font-size:10px;font-weight:900;color:#059669;text-transform:uppercase;letter-spacing:.2em;margin-bottom:4px;">Visión general creada por IA</span>
                <h3 style="margin:0;font-size:20px;font-weight:900;color:#1e293b;">Mi informe de salud</h3>
                <p style="margin:6px 0 0;font-size:13px;line-height:1.5;color:#64748b;">
                    @if ($arReport['state'] === 'not_accepted')
                        Tu perfil ya tiene la información suficiente. Genera un resumen ordenado de tu salud con inteligencia artificial; tú decides si lo comparten tus médicos.
                    @elseif ($arReport['state'] === 'pending')
                        Estamos preparando tu informe. Suele tardar uno o dos minutos.
                    @elseif ($arReport['state'] === 'failed')
                        No pudimos preparar tu informe esta vez. Lo reintentaremos pronto, o puedes pedirlo de nuevo desde aquí.
                    @else
                        {{ \Illuminate\Support\Str::limit((string) ($arReport['data']['resumen'] ?? ''), 220) }}
                    @endif
                </p>
            </div>
            <a href="{{ route('patient.ai-report.show') }}" style="font-size:13px;font-weight:800;color:#ffffff;background:#4f46e5;border-radius:10px;padding:9px 16px;text-decoration:none;">
                {{ $arReport['state'] === 'not_accepted' ? 'Generar mi informe' : 'Ver mi informe' }}
            </a>
        </div>
    </div>
@endif
