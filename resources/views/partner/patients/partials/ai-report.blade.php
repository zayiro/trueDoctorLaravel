{{-- Informe clínico con IA del paciente, para el médico. Solo aparece si el paciente lo autorizó y lo compartió, y el médico tiene cita con él (PatientReportViewer::forDoctor). --}}
<div id="patient-ai-report" style="background:#ffffff;border:1px solid #c7d2fe;border-radius:1.5rem;padding:20px 24px;margin-bottom:24px;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
        <div>
            <span style="display:block;font-size:10px;font-weight:900;color:#4f46e5;text-transform:uppercase;letter-spacing:.2em;">Informe con IA del paciente</span>
            <span style="font-size:12px;color:#64748b;">Compartido por el paciente con los médicos con los que tiene cita.</span>
        </div>
        @if ($aiReport['state'] === 'ready' && $aiReport['generated_at'])
            <span style="font-size:11px;color:#64748b;">Generado el {{ \Carbon\Carbon::parse($aiReport['generated_at'])->timezone('America/Bogota')->isoFormat('D MMM YYYY · h:mm a') }}</span>
        @endif
    </div>
    @if ($aiReport['state'] === 'ready')
        @include('shared.ai-report-content', ['data' => $aiReport['data'], 'audience' => 'doctor'])
        <p style="margin:12px 0 0;font-size:11px;color:#64748b;">Resumen automático generado con IA a partir de los datos del paciente. No es un diagnóstico: confírmalo con el paciente antes de basarte en él.</p>
    @else
        <p style="margin:0;font-size:13px;color:#475569;">El informe de este paciente se está preparando. Vuelve a abrir la ficha en unos minutos.</p>
    @endif
</div>
