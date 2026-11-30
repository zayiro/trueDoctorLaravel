<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Orientación IA disponible - opendoctor.online</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, sans-serif;">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f8fafc; padding: 40px 10px;">
        <tr>
            <td align="center">
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
                    <tr>
                        <td style="padding: 32px 32px 24px 32px; text-align: center; border-bottom: 1px solid #f1f5f9;">
                            <div style="font-size: 22px; font-weight: 800; color: #1e40af; margin-bottom: 16px;">
                                Open<span style="color: #2563eb;">Doctor</span><span style="color: #64748b; font-size: 14px; font-weight: 400;">.online</span>
                            </div>
                            <div style="display: inline-block; background-color: #e0e7ff; color: #4338ca; font-size: 12px; font-weight: 700; padding: 6px 14px; border-radius: 9999px; text-transform: uppercase;">
                                🧠 Orientación IA disponible
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 32px 32px 16px 32px;">
                            <h1 style="margin: 0 0 12px 0; font-size: 20px; font-weight: 700; color: #0f172a;">¡Hola, Dr(a). {{ $doctorName }}!</h1>
                            <p style="margin: 0 0 12px 0; font-size: 15px; color: #475569; line-height: 1.6;">
                                Preparamos una orientación con inteligencia artificial para tu cita <strong>Ref: {{ $reference }}</strong>
                                del {{ $dateText }} a las {{ $timeText }}.
                            </p>
                            @if ($area)
                                <p style="margin: 0 0 12px 0; font-size: 15px; color: #475569; line-height: 1.6;">
                                    Según el motivo de consulta del paciente, la IA sugiere que esta cita está relacionada con
                                    <strong>{{ $area }}</strong>.
                                </p>
                            @endif
                            <p style="margin: 0; font-size: 14px; color: #64748b; line-height: 1.6;">
                                Por privacidad, el detalle solo está en tu panel, dentro de la ficha de la consulta.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 32px 32px 32px; text-align: center;">
                            <a href="{{ $url }}" style="display: inline-block; background-color: #4f46e5; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 600; padding: 12px 24px; border-radius: 10px;">Ver la orientación en mi panel</a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 20px 32px; background-color: #f8fafc; border-top: 1px solid #e2e8f0;">
                            <p style="margin: 0; font-size: 12px; color: #64748b; line-height: 1.5;">
                                Es una sugerencia automática: no es un diagnóstico y no reemplaza tu criterio clínico.
                            </p>
                        </td>
                    </tr>
                </table>
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; text-align: center; margin-top: 24px;">
                    <tr>
                        <td style="padding: 0 20px; color: #94a3b8; font-size: 12px; line-height: 1.6;">
                            <p style="margin: 0 0 8px 0;">Mensaje automático generado por la suite de <strong>opendoctorOnline</strong>. Por favor, no respondas directamente a este correo.</p>
                            <p style="margin: 0 0 16px 0;">Soporte técnico: <a href="mailto:support@opendoctor.online" style="color: #6366f1; text-decoration: underline;">support@opendoctor.online</a>.</p>
                            <p style="margin: 0; font-size: 11px; color: #cbd5e1;">© 2026 opendoctor.online. <br><a href="https://opendoctor.online/privacy" style="color: #94a3b8; text-decoration: none;">Privacidad</a> | <a href="https://opendoctor.online/terms" style="color: #94a3b8; text-decoration: none;">Términos</a></p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
