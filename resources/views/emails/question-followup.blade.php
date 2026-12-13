<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OpenDoctor</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
{{-- REVISAR CON ABOGADO: textos de comunicaciones de seguimiento (autorización opcional, Ley 1581 de 2012). No mencionan el tema de la pregunta. --}}
<table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f1f5f9; padding: 24px 12px;">
<tr><td align="center">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 560px; background-color: #ffffff; border-radius: 16px; overflow: hidden;">
        <tr>
            <td style="background-color: #2563eb; padding: 30px 32px; text-align: center;">
                <p style="margin: 0 0 6px 0; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #bfdbfe;">OpenDoctor</p>
                <h1 style="margin: 0; font-size: 22px; font-weight: 800; color: #ffffff;">
                    @if ($last && $total > 1) Último aviso @elseif ($step === 1) ¿Pudiste resolver tu duda? @else Un médico puede ayudarte @endif
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px 32px 8px 32px;">
                @if ($step === 1)
                    <p style="margin: 0 0 14px 0; font-size: 15px; line-height: 23px; color: #334155;">Hace unos días nos enviaste una pregunta. Esperamos que tu duda se haya aclarado.</p>
                    <p style="margin: 0 0 22px 0; font-size: 15px; line-height: 23px; color: #334155;">Si todavía necesitas orientación, puedes leer las preguntas que ya respondieron nuestros médicos o buscar un especialista y reservar tu cita en minutos.</p>
                @elseif ($last && $total > 1)
                    <p style="margin: 0 0 14px 0; font-size: 15px; line-height: 23px; color: #334155;">Este es el último aviso que te enviamos sobre tu pregunta.</p>
                    <p style="margin: 0 0 22px 0; font-size: 15px; line-height: 23px; color: #334155;">Si en algún momento quieres una valoración completa, aquí tienes a los médicos de OpenDoctor. Una consulta con un profesional es la mejor forma de resolver una duda de salud.</p>
                @else
                    <p style="margin: 0 0 14px 0; font-size: 15px; line-height: 23px; color: #334155;">Una respuesta en línea es orientativa. Si tu inquietud sigue, un médico puede valorarte con calma, por videollamada o en consulta presencial.</p>
                    <p style="margin: 0 0 22px 0; font-size: 15px; line-height: 23px; color: #334155;">Elige al especialista que prefieras y reserva el horario que te quede bien.</p>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding: 0 32px 12px 32px; text-align: center;">
                <a href="{{ $searchUrl }}" target="_blank" style="background-color: #2563eb; color: #ffffff; padding: 13px 28px; font-size: 14px; font-weight: 700; border-radius: 10px; text-decoration: none; display: inline-block;">Buscar un médico</a>
            </td>
        </tr>
        <tr>
            <td style="padding: 0 32px 24px 32px; text-align: center;">
                <a href="{{ $answeredUrl }}" target="_blank" style="color: #2563eb; font-size: 14px; font-weight: 700; text-decoration: underline;">Ver preguntas respondidas por médicos</a>
            </td>
        </tr>
        <tr>
            <td style="padding: 0 32px 24px 32px;">
                <p style="margin: 0; font-size: 12px; line-height: 18px; color: #64748b;">Recibes este correo porque marcaste la casilla opcional de seguimiento al enviar tu pregunta en OpenDoctor{{ $since ? ' el ' . $since : '' }}. Si ya no quieres recibirlos, <a href="{{ $unsubscribe }}" style="color: #2563eb;">date de baja aquí</a>: es inmediato y borramos tu correo de este seguimiento.</p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #fffbeb; padding: 18px 32px; border-top: 1px solid #fef3c7; border-bottom: 1px solid #fef3c7; text-align: center;">
                <p style="margin: 0; font-size: 11px; line-height: 16px; color: #b45309; font-weight: 500;">La información de OpenDoctor es orientativa: no reemplaza una consulta médica ni confirma diagnósticos. En una urgencia, acude de inmediato a un servicio de urgencias.</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 18px 24px; background-color: #f8fafc; text-align: center;">
                <p style="margin: 0; font-size: 11px; color: #94a3b8;">&copy; {{ date('Y') }} OpenDoctor</p>
            </td>
        </tr>
    </table>
</td></tr>
</table>
</body>
</html>
