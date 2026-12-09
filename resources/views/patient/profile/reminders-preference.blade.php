<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recordatorios de tu perfil de salud · OpenDoctor</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;color:#333333;">
    <div style="max-width:520px;margin:48px auto;padding:0 16px;">
        <div style="background:#ffffff;border:1px solid #e1e5e8;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,.05);">
            <div style="background:#28a745;color:#ffffff;padding:22px;text-align:center;font-size:22px;font-weight:700;">OpenDoctor</div>
            <div style="padding:28px 26px;text-align:center;line-height:1.6;">
                @if ($state === 'unsubscribed')
                    <h2 style="margin:0 0 10px;font-size:20px;color:#1e293b;">Listo, no te enviaremos más recordatorios</h2>
                    <p style="margin:0 0 18px;font-size:15px;color:#555555;">Dejarás de recibir los correos que te invitan a completar tu perfil de salud. Tu cuenta y tus citas siguen igual, y puedes completar tu perfil cuando quieras desde tu panel.</p>
                    @if (!empty($resubscribe))
                        <p style="margin:0;font-size:13px;color:#777777;">¿Fue sin querer? <a href="{{ $resubscribe }}" style="color:#28a745;font-weight:700;">Volver a recibirlos</a></p>
                    @endif
                @elseif ($state === 'resubscribed')
                    <h2 style="margin:0 0 10px;font-size:20px;color:#1e293b;">Recordatorios activados otra vez</h2>
                    <p style="margin:0;font-size:15px;color:#555555;">Te volveremos a escribir, pocas veces al mes, para ayudarte a completar tu perfil de salud.</p>
                @else
                    <h2 style="margin:0 0 10px;font-size:20px;color:#1e293b;">Este enlace ya no es válido</h2>
                    <p style="margin:0;font-size:15px;color:#555555;">Puede que esté incompleto o que haya cambiado. No te preocupes: entra a tu cuenta y, si lo prefieres, escríbenos desde la página de contacto para ayudarte.</p>
                @endif
                <p style="margin:22px 0 0;"><a href="{{ url('/') }}" style="display:inline-block;padding:11px 22px;background:#28a745;color:#ffffff;border-radius:6px;text-decoration:none;font-weight:700;">Ir a OpenDoctor</a></p>
            </div>
        </div>
    </div>
</body>
</html>
