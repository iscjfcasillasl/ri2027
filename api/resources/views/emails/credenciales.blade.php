<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Credenciales de Acceso</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; margin: 0;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
        
        <!-- Header con Logotipos -->
        <div style="background: #ffffff; padding: 20px; border-bottom: 3px solid #1a365d;">
            <table width="100%" border="0" cellspacing="0" cellpadding="0" style="margin-bottom: 15px;">
                <tr>
                    <td align="left" valign="middle" style="width: 50%; background-color: #ffffff; background-image: linear-gradient(#ffffff, #ffffff); padding: 6px;">
                        <img src="{{ $message->embed(public_path('img/TecNM_white_bg.jpg')) }}" alt="TecNM" style="height: 60px; max-width: 100%; display: block;">
                    </td>
                    <td align="right" valign="middle" style="width: 50%; background-color: #ffffff; background-image: linear-gradient(#ffffff, #ffffff); padding: 6px;">
                        <img src="{{ $message->embed(public_path('img/logo_itnn.png')) }}" alt="ITNN" style="height: 60px; max-width: 100%; display: block; margin-left: auto;">
                    </td>
                </tr>
            </table>
            <h1 style="color: #1a365d; margin: 0; font-size: 22px; text-align: center;">Concurso de Ciencias Básicas</h1>
            <p style="color: #4a5568; margin: 5px 0 0 0; font-size: 14px; text-align: center;">Instituto Tecnológico del Norte de Nayarit</p>
        </div>

        <!-- Contenido Principal -->
        <div style="padding: 30px;">
            <h2 style="color: #2d3748; margin-top: 0;">Hola <strong>{{ $nombreAlumno }}</strong>,</h2>
            <p style="color: #4a5568; line-height: 1.6;">
                Este correo te ha sido enviado porque se ha creado tu cuenta o se ha solicitado una recuperación de contraseña para la plataforma del concurso.
            </p>
            <p style="color: #4a5568; line-height: 1.6;">
                A continuación, encontrarás tus credenciales de acceso seguras:
            </p>

            <!-- Caja de Credenciales -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #2563eb; border-radius: 6px; padding: 20px; margin: 25px 0;">
                <p style="margin: 0 0 10px 0; color: #1e293b; font-size: 16px;">
                    <span style="color: #64748b; font-size: 13px; display: block; text-transform: uppercase; letter-spacing: 0.5px;">Correo Electrónico</span>
                    <strong>{{ $correo }}</strong>
                </p>
                <p style="margin: 0; color: #1e293b; font-size: 16px;">
                    <span style="color: #64748b; font-size: 13px; display: block; text-transform: uppercase; letter-spacing: 0.5px;">Contraseña Temporal</span>
                    <strong style="font-family: monospace; font-size: 18px; color: #2563eb;">{{ $passwordPlano }}</strong>
                </p>
            </div>

            <!-- Botón de Acceso -->
            <div style="text-align: center; margin: 35px 0 25px 0;">
                <a href="https://ecbitnn.nortenayarit.tecnm.mx/?email={{ urlencode($correo) }}&password={{ urlencode($passwordPlano) }}" style="display: inline-block; background: #2563eb; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 16px; box-shadow: 0 2px 4px rgba(37,99,235,0.3);">Ingresar a la Plataforma</a>
            </div>

            <p style="color: #e53e3e; font-size: 13px; text-align: center; background: #fef2f2; padding: 10px; border-radius: 4px;">
                ⚠️ <strong>Aviso de Privacidad:</strong> No compartas esta información con nadie. Estas credenciales son únicas y personales.
            </p>
        </div>

        <!-- Footer -->
        <div style="background: #ffffff; text-align: center; padding: 0;">
            <img src="https://ecbitnn.nortenayarit.tecnm.mx/img/footer.png" alt="Pie de Página TecNM ITNN" style="width: 100%; height: auto; display: block;">
        </div>

    </div>
</body>
</html>
