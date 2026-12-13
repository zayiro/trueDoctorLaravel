<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
<table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f1f5f9; padding: 24px 12px;">
<tr><td align="center">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 560px; background-color: #ffffff; border-radius: 16px; overflow: hidden;">
        <tr>
            <td style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); background-color: #4f46e5; padding: 26px 32px; text-align: center;">
                <p style="margin: 0 0 6px 0; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #c7d2fe;">OpenDoctor</p>
                <h1 style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff;">{{ $subjectLine }}</h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px 32px 24px 32px;">
                <p style="margin: 0 0 14px 0; font-size: 15px; line-height: 23px; color: #334155;">Hola {{ $userName }},</p>
                <div style="margin: 0; font-size: 15px; line-height: 23px; color: #334155;">{!! nl2br(e($bodyText)) !!}</div>
            </td>
        </tr>
        <tr>
            <td style="padding: 18px 24px; background-color: #f8fafc; text-align: center;">
                <p style="margin: 0 0 4px 0; font-size: 11px; color: #64748b;">Este es un aviso del equipo de OpenDoctor sobre tu cuenta. También lo encuentras en tus notificaciones dentro de la plataforma.</p>
                <p style="margin: 0; font-size: 11px; color: #94a3b8;">&copy; {{ date('Y') }} OpenDoctor</p>
            </td>
        </tr>
    </table>
</td></tr>
</table>
</body>
</html>
