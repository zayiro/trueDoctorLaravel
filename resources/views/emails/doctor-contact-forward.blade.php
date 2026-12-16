<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Un paciente te escribió</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f6f8; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #333333;">
    <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; margin: 30px auto; background-color: #ffffff; border-radius: 8px; border: 1px solid #e1e5e8;">
        <tr>
            <td style="background-color: #28a745; padding: 28px 24px; text-align: center;">
                <h2 style="margin: 0; color: #ffffff; font-size: 26px; font-weight: 700;">OpenDoctor</h2>
                <p style="margin: 6px 0 0 0; color: #ffffff; font-size: 15px; opacity: 0.9;">Nuevo mensaje desde tu perfil</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 30px 28px 10px 28px;">
                <p style="margin: 0 0 16px 0; font-size: 16px;">Hola, {{ $doctorName }}:</p>
                <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 1.6; color: #475569;">
                    Alguien te escribió desde el formulario de contacto de tu perfil público. El equipo de OpenDoctor revisó el mensaje antes de enviártelo.
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding: 0 28px 10px 28px;">
                <table width="100%" border="0" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #f1f5f9; width: 28%; font-size: 14px; font-weight: 600; color: #64748b;">Nombre</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: #1e293b; font-weight: bold;">{{ $contact->client_name }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; font-weight: 600; color: #64748b;">Correo</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px;"><a href="mailto:{{ $contact->client_email }}" style="color: #0891b2; text-decoration: none;">{{ $contact->client_email }}</a></td>
                    </tr>
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; font-weight: 600; color: #64748b;">Teléfono</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: #1e293b;">{{ $contact->client_phone ?: 'No indicado' }}</td>
                    </tr>
                </table>
                <p style="margin: 18px 0 8px 0; font-size: 12px; font-weight: bold; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px;">Mensaje</p>
                <div style="background-color: #f8fafc; border-left: 3px solid #28a745; border-radius: 4px; padding: 12px 14px; font-size: 15px; line-height: 1.6; color: #334155;">{!! nl2br(e($contact->message)) !!}</div>
                <p style="margin: 18px 0 8px 0; font-size: 13px; color: #94a3b8;">
                    Para contestar, responde a este correo: tu respuesta le llega directamente a quien escribió. No es una cita agendada.
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding: 18px 24px; border-top: 1px solid #e1e5e8; text-align: center; font-size: 13px; color: #777777;">
                Atentamente,<br>
                <strong>Equipo de OpenDoctor</strong> — <a href="https://opendoctor.online" style="color: #28a745; text-decoration: none;">opendoctor.online</a>
            </td>
        </tr>
    </table>
</body>
</html>
