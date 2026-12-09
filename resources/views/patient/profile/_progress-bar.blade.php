@php
    // Barra del menú lateral del paciente (misma fuente: PatientProfileScore).
    // Se adapta sola al menú plegado con una «container query»: no depende de cómo se pliegue el menú.
    $ppb = isset($patient) && $patient ? \App\Services\Patients\PatientProfileScore::for($patient) : null;
@endphp
@if ($ppb)
    <style>
        .pp-bar { container-type: inline-size; display: block; margin: 0 0 10px; text-decoration: none; }
        .pp-bar .pp-mini { display: none; }
        @container (max-width: 120px) {
            .pp-bar .pp-full { display: none; }
            .pp-bar .pp-mini { display: block; }
        }
    </style>
    <a href="{{ route('admin.dashboard') }}" class="pp-bar" title="Perfil de salud: {{ $ppb['percent'] }}%">
        <div class="pp-full" style="padding:8px 10px;border:1px solid #e2e8f0;border-radius:10px;background:#ffffff;">
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:11px;font-weight:800;color:#334155;white-space:nowrap;">
                <span>Perfil de salud</span>
                <span>{{ $ppb['percent'] }}%</span>
            </div>
            <div style="margin-top:5px;height:6px;background:#e2e8f0;border-radius:999px;overflow:hidden;">
                <div style="height:6px;width:{{ $ppb['percent'] }}%;background:{{ $ppb['eligible'] ? '#10b981' : '#6366f1' }};border-radius:999px;"></div>
            </div>
        </div>
        <div class="pp-mini" style="padding:4px 2px;border:1px solid #e2e8f0;border-radius:8px;background:#ffffff;text-align:center;">
            <div style="font-size:9px;font-weight:800;color:#334155;line-height:1.2;white-space:nowrap;">{{ $ppb['percent'] }}%</div>
            <div style="margin:3px 3px 0;height:4px;background:#e2e8f0;border-radius:999px;overflow:hidden;">
                <div style="height:4px;width:{{ $ppb['percent'] }}%;background:{{ $ppb['eligible'] ? '#10b981' : '#6366f1' }};border-radius:999px;"></div>
            </div>
        </div>
    </a>
@endif
