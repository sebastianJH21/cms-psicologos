<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Código de recuperación</title>
</head>
<body style="font-family: Arial, sans-serif; background:#f6f2f0; margin:0; padding:30px;">
    <table style="max-width:600px; margin:0 auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 16px rgba(0,0,0,.06);">
        <tr>
            <td style="background:#976147; color:#fff; padding:24px 30px;">
                <h1 style="margin:0; font-size:22px;">Recuperar contraseña</h1>
                <p style="margin:6px 0 0; font-size:14px; opacity:.85;">Usa este código para continuar con el cambio de contraseña.</p>
            </td>
        </tr>
        <tr>
            <td style="padding:30px;">
                <p style="margin:0 0 20px; font-size:15px; color:#1a1414; line-height:1.6;">
                    Hemos recibido una solicitud para restablecer la contraseña de tu panel de AgenderCMS.
                    Introduce este código en la página de recuperación:
                </p>

                <div style="text-align:center; margin:30px 0;">
                    <span style="display:inline-block; padding:16px 32px; background:#f6f2f0; border-radius:8px; font-size:32px; font-weight:700; letter-spacing:8px; color:#976147;">
                        {{ $codigo }}
                    </span>
                </div>

                <p style="margin:0; font-size:14px; color:#736b6b; line-height:1.6;">
                    Este código caduca en {{ $minutos }} minutos. Si no has solicitado este cambio, puedes ignorar este email.
                </p>

                <br>
                <hr>
                <p>
                    <a href="https://victorroblesweb.es"
                       title="Victor Robles es el creador original de AgenderCMS"
                       style="text-decoration:none; color: gray; font-size: 12px; text-align: center;">
                       AgenderCMS &middot; Creado por Victor Robles WEB
                    </a>
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
