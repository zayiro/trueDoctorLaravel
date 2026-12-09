<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Completa tu perfil de salud</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f8;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;line-height:1.6;color:#333333;">
<div style="width:100%;background-color:#f4f6f8;padding:40px 0;">
    <div style="max-width:600px;background:#ffffff;margin:0 auto;border-radius:8px;border:1px solid #e1e5e8;overflow:hidden;">

        <div style="background-color:#28a745;padding:28px 30px;text-align:center;color:#ffffff;">
            <h2 style="margin:0;font-size:26px;font-weight:700;">OpenDoctor</h2>
            <h3 style="margin:5px 0 0 0;font-size:17px;font-weight:400;opacity:.92;">
                @if ($kind === 'pre_appointment')
                    {{ $name }}, tu cita se acerca
                @else
                    {{ $name }}, tu perfil de salud va en {{ $score['percent'] }}%
                @endif
            </h3>
        </div>

        <div style="padding:32px 30px;">
            @if ($kind === 'pre_appointment' && $appointment)
                <p style="margin:0 0 16px 0;font-size:16px;color:#555555;">
                    Tienes una cita{{ $appointment->doctor?->user?->name ? ' con ' . $appointment->doctor->user->name : '' }}
                    el <strong>{{ \Illuminate\Support\Carbon::parse(substr((string) $appointment->date, 0, 10))->locale('es')->translatedFormat('j \d\e F') }}</strong>
                    a las <strong>{{ substr((string) $appointment->start_time, 0, 5) }}</strong>.
                    Si completas tu perfil antes, tu médico tendrá un panorama de tu salud desde el primer minuto.
                </p>
            @else
                <p style="margin:0 0 16px 0;font-size:16px;color:#555555;">
                    Completar tu información clínica toma pocos minutos y ayuda a que tu médico te conozca mejor desde la primera consulta.
                    @if ($aiAnnounced)
                        Además, con tu perfil completo nuestra inteligencia artificial puede preparar un informe de tu salud que verás en tu panel y que se comparte solo con los médicos que te atienden en tus citas.
                    @endif
                </p>
            @endif

            <div style="background:#e2e8f0;border-radius:999px;height:12px;overflow:hidden;margin:6px 0 4px 0;">
                <div style="background:#6366f1;height:12px;width:{{ $score['percent'] }}%;"></div>
            </div>
            <p style="margin:0 0 20px 0;font-size:12px;color:#64748b;">Avance: {{ $score['percent'] }}% · Meta: {{ $score['threshold'] }}%</p>

            @if (count($score['missing']) > 0)
                <div style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px 20px;margin:0 0 22px 0;">
                    <p style="margin:0 0 8px 0;font-size:14px;font-weight:700;color:#475569;">Lo que te falta:</p>
                    <ul style="margin:0;padding-left:20px;font-size:14px;color:#475569;">
                        @foreach ($score['missing'] as $m)
                            <li style="margin-bottom:4px;">{{ $m['label'] }}</li>
                        @endforeach
                    </ul>
                    <p style="margin:10px 0 0 0;font-size:12px;color:#64748b;">Si no tienes alergias, cirugías u otro dato, basta con marcar «No tengo ninguna».</p>
                </div>
            @endif

            <div style="text-align:center;margin-bottom:8px;">
                <a href="{{ route('admin.dashboard') }}" target="_blank" style="display:inline-block;padding:14px 28px;background-color:#28a745;color:#ffffff;border-radius:6px;text-decoration:none;font-weight:bold;">Completar mi perfil de salud</a>
            </div>
        </div>

        <div style="border-top:1px solid #e1e5e8;padding:18px 24px;text-align:center;font-size:12px;color:#777777;">
            Equipo de Atención al Paciente — opendoctor.online<br>
            Te escribimos pocas veces al mes. Si prefieres no recibir estos recordatorios, <a href="{{ $unsubscribeUrl }}" style="color:#28a745;">deja de recibirlos aquí</a>.
        </div>
    </div>
</div>
</body>
</html>
