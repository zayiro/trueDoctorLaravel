@php
    // Tarjeta «Completa tu perfil» del dashboard. Una sola fuente: PatientProfileScore (pesos y umbral en el admin).
    $pp = isset($patient) && $patient ? \App\Services\Patients\PatientProfileScore::for($patient) : null;
    $ppAi = \App\Services\Patients\PatientProfileSettings::aiReportAnnounced();
@endphp
@if ($pp && !$pp['complete'])
    <div id="patient-profile-card" style="background:#ffffff;border:1px solid #e2e8f0;border-radius:2rem;padding:24px;box-shadow:0 10px 15px -3px rgba(0,0,0,.08);">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:16px;">
            <div style="flex:1;min-width:240px;">
                <span style="display:block;font-size:10px;font-weight:900;color:#059669;text-transform:uppercase;letter-spacing:.2em;margin-bottom:4px;">Perfil de salud</span>
                <h3 style="margin:0;font-size:20px;font-weight:900;color:#1e293b;">Completa tu perfil: {{ $pp['percent'] }}%</h3>
                <p style="margin:6px 0 0;font-size:13px;line-height:1.5;color:#64748b;">
                    @if ($ppAi)
                        Cuanto más completa esté tu información clínica, más completo será el informe que nuestra IA prepara para ti. Lo verás aquí y se comparte solo con los médicos que te atienden en tus citas, para que tengan un panorama de tu salud desde el primer minuto.
                    @else
                        Cuanto más completa esté tu información clínica, mejor te conoce tu médico desde el primer minuto de la consulta.
                    @endif
                </p>
            </div>
        </div>

        <div style="position:relative;margin-top:16px;height:12px;background:#e2e8f0;border-radius:999px;overflow:hidden;">
            <div style="height:12px;width:{{ $pp['percent'] }}%;background:{{ $pp['eligible'] ? '#10b981' : '#6366f1' }};border-radius:999px;"></div>
            <div title="Meta: {{ $pp['threshold'] }}%" style="position:absolute;top:0;bottom:0;left:{{ $pp['threshold'] }}%;width:2px;background:#334155;opacity:.55;"></div>
        </div>
        <p style="margin:6px 0 0;font-size:11px;color:#64748b;">
            @if ($pp['eligible'])
                Ya superaste la meta de {{ $pp['threshold'] }}%.{{ $ppAi ? ' Tu información ya es suficiente para el análisis con IA.' : '' }} Sigue completando lo que falta para que sea aún más útil.
            @else
                Meta: {{ $pp['threshold'] }}%{{ $ppAi ? ' para habilitar tu informe con IA' : '' }}.
            @endif
        </p>

        <div style="margin-top:16px;display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px;">
            @foreach ($pp['sections'] as $s)
                @if ($s['weight'] > 0)
                    <div style="border:1px solid {{ $s['complete'] ? '#bbf7d0' : '#e2e8f0' }};background:{{ $s['complete'] ? '#f0fdf4' : '#f8fafc' }};border-radius:14px;padding:10px 12px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                            <span style="font-size:13px;font-weight:700;color:#334155;">{{ $s['complete'] ? '✓ ' : '' }}{{ $s['label'] }}</span>
                            <span style="font-size:10px;font-weight:800;color:#64748b;">{{ $s['weight'] }} pts</span>
                        </div>
                        @if ($s['status'] === 'declared')
                            <div style="margin-top:6px;font-size:11px;color:#166534;">Marcaste «no tengo ninguna».
                                <form method="POST" action="{{ route('patient.profile.undeclare', $s['key']) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="background:none;border:0;padding:0;color:#4f46e5;font-size:11px;font-weight:700;text-decoration:underline;cursor:pointer;">Deshacer</button>
                                </form>
                            </div>
                        @elseif ($s['complete'])
                            <div style="margin-top:6px;font-size:11px;color:#166534;">Completo.</div>
                        @else
                            <div style="margin-top:8px;display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                                <a href="{{ route($s['route']) }}" style="font-size:11px;font-weight:800;color:#ffffff;background:#4f46e5;border-radius:8px;padding:5px 10px;text-decoration:none;">{{ $s['status'] === 'partial' ? 'Terminar' : 'Completar' }}</a>
                                @if ($s['declarable'])
                                    <form method="POST" action="{{ route('patient.profile.declare', $s['key']) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" style="background:none;border:0;padding:0;color:#475569;font-size:11px;font-weight:700;text-decoration:underline;cursor:pointer;">No tengo ninguna</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    </div>
@endif
