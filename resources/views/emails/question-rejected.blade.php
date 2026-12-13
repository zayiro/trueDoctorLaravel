<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre tu pregunta</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
<table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f1f5f9; padding: 24px 12px;">
<tr><td align="center">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 560px; background-color: #ffffff; border-radius: 16px; overflow: hidden;">
        <tr>
            <td style="background-color: #2563eb; padding: 30px 32px; text-align: center;">
                <p style="margin: 0 0 6px 0; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #bfdbfe;">OpenDoctor</p>
                <h1 style="margin: 0; font-size: 22px; font-weight: 800; color: #ffffff;">Sobre tu pregunta</h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px 32px 8px 32px;">
                <p style="margin: 0 0 14px 0; font-size: 15px; line-height: 23px; color: #334155;">Revisamos la pregunta que enviaste y esta vez no pudimos publicarla.</p>
                <p style="margin: 0 0 14px 0; font-size: 15px; line-height: 23px; color: #334155;"><strong>Motivo:</strong> {{ $reason }}</p>
                <p style="margin: 0 0 22px 0; font-size: 15px; line-height: 23px; color: #334155;">Si quieres, puedes escribir otra pregunta contándonos con tus palabras qué te preocupa de tu salud.</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 0 32px 20px 32px; text-align: center;">
                <a href="{{ $url }}" target="_blank" style="background-color: #2563eb; color: #ffffff; padding: 13px 28px; font-size: 14px; font-weight: 700; border-radius: 10px; text-decoration: none; display: inline-block;">Hacer otra pregunta</a>
            </td>
        </tr>
        <tr>
            <td style="padding: 0 32px 24px 32px;">
                <p style="margin: 0; font-size: 12px; line-height: 18px; color: #64748b;">Si lo que sientes es una urgencia, llama {{ $emergency }} o ve de inmediato a un servicio de urgencias.</p>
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
