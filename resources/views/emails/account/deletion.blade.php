<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;padding:28px;">
            <tr><td style="font-size:15px;line-height:1.6;">
                <p style="margin:0 0 14px;font-size:18px;font-weight:bold;color:#0f172a;">{{ config('app.name') }}</p>

                @if ($kind === 'requested')
                    <p>Hola {{ $data['name'] ?? '' }},</p>
                    <p>Recibimos tu solicitud para eliminar tu cuenta. El administrador la revisa a partir del <strong>{{ $data['date'] ?? '' }}</strong> ({{ $data['days'] ?? '' }} días).</p>
                    <p>Mientras tanto tu cuenta sigue funcionando y puedes cancelar la solicitud cuando quieras desde tu perfil.</p>
                    <p>Algunos datos (como historia clínica, certificados médicos, citas y registros de pagos) podemos estar obligados a conservarlos. Si es tu caso, desactivaremos tu cuenta y te lo explicaremos por correo.</p>
                    <p style="color:#64748b;font-size:13px;">Si no fuiste tú, entra a tu perfil y cancela la solicitud, y cambia tu contraseña.</p>
                @elseif ($kind === 'admin')
                    <p>Hay una nueva solicitud de eliminación de cuenta.</p>
                    <p><strong>{{ $data['name'] ?? '' }}</strong> ({{ $data['roleLabel'] ?? '' }}) · {{ $data['email'] ?? '' }}<br>
                       Se puede revisar a partir del {{ $data['date'] ?? '' }}.</p>
                    @if (!empty($data['reason']))<p style="padding:10px 12px;background:#f8fafc;border-radius:10px;">Motivo: {{ $data['reason'] }}</p>@endif
                    <p><a href="{{ $data['url'] ?? '#' }}" style="display:inline-block;padding:10px 18px;background:#4f46e5;color:#ffffff;border-radius:10px;text-decoration:none;font-weight:bold;">Ver solicitudes</a></p>
                @elseif ($kind === 'executed')
                    <p>Hola {{ $data['name'] ?? '' }},</p>
                    <p>Tu cuenta fue eliminada, como lo pediste. Gracias por haber usado {{ config('app.name') }}.</p>
                    <p style="color:#64748b;font-size:13px;">Este correo no incluye datos tuyos. Si algún día quieres volver, puedes crear una cuenta nueva.</p>
                @else
                    <p>Hola {{ $data['name'] ?? '' }},</p>
                    @if (!empty($data['deactivated']))
                        <p>Revisamos tu solicitud. Hay datos que debemos conservar, así que <strong>desactivamos tu cuenta</strong> en lugar de eliminarla.</p>
                    @else
                        <p>Revisamos tu solicitud y, por ahora, <strong>no podemos eliminar tu cuenta</strong>.</p>
                    @endif
                    @if (!empty($data['note']))<p style="padding:10px 12px;background:#f8fafc;border-radius:10px;">{{ $data['note'] }}</p>@endif
                    <p>Si tienes preguntas, respóndenos a este correo o escríbenos desde la página de contacto.</p>
                @endif

                <p style="margin-top:24px;color:#94a3b8;font-size:12px;">{{ config('app.name') }}</p>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
