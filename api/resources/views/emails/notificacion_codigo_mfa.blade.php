<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Código de Verificación MFA — Reto Iguana ITNN</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: 'Helvetica Neue', Arial, sans-serif; color: #1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; padding: 30px 10px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;">
                    <!-- Encabezado Institucional -->
                    @php
                        $logoPath = public_path('images/logos/logo_itnn.png');
                        $logoSrc = (isset($message) && method_exists($message, 'embed') && file_exists($logoPath))
                            ? $message->embed($logoPath)
                            : (file_exists($logoPath)
                                ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
                                : asset('images/logos/logo_itnn.png'));
                    @endphp
                    <tr>
                        <td style="background: linear-gradient(135deg, #001f3f 0%, #002b66 50%, #0f766e 100%); padding: 30px; text-align: center;">
                            <img src="{{ $logoSrc }}" 
                                 alt="Logo Oficial ITNN" 
                                 width="180" 
                                 height="54" 
                                 style="display: block; height: 54px; width: auto; max-width: 180px; margin: 0 auto 10px auto; border: 0;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 20px; font-weight: 800; text-transform: uppercase;">Código de Verificación MFA</h1>
                            <p style="color: #facc15; margin: 4px 0 0 0; font-size: 13px; font-weight: 600;">Plataforma Oficial Reto Iguana 2027 • ITNN</p>
                        </td>
                    </tr>

                    <!-- Contenido Central -->
                    <tr>
                        <td style="padding: 35px 30px;">
                            <p style="font-size: 15px; margin: 0 0 12px 0;">Estimado(a) <strong>{{ $nombreUsuario }}</strong>,</p>
                            <p style="font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 25px 0;">
                                Hemos detectado un intento de inicio de sesión mediante credenciales de Google Institucional para la cuenta con CURP <strong>{{ $curp }}</strong>. Utiliza el siguiente código de 6 dígitos para confirmar tu identidad:
                            </p>

                            <!-- Cuadro del Código MFA -->
                            <div style="text-align: center; margin: 25px 0;">
                                <div style="display: inline-block; background-color: #f0fdf4; border: 2px dashed #0f766e; border-radius: 14px; padding: 18px 36px;">
                                    <span style="font-family: 'Courier New', Courier, monospace; font-size: 34px; font-weight: 900; letter-spacing: 8px; color: #0f766e; display: block;">
                                        {{ $codigoMfa }}
                                    </span>
                                    <span style="font-size: 11px; color: #166534; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; display: block; margin-top: 6px;">
                                        Código de un solo uso
                                    </span>
                                </div>
                            </div>

                            <!-- Alerta de Vigencia -->
                            <div style="background-color: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 14px 18px; margin-bottom: 25px;">
                                <p style="margin: 0; font-size: 13px; color: #92400e; line-height: 1.5;">
                                    ⏱️ <strong>Vigencia:</strong> Este código expira en <strong>{{ $minutosVigencia }} minutos</strong>. Nunca compartas este código con ninguna persona; el personal del ITNN jamás te solicitará tus códigos de acceso.
                                </p>
                            </div>

                            <p style="font-size: 12px; color: #94a3b8; line-height: 1.5; margin: 0;">
                                Si no intentaste iniciar sesión en la plataforma, te sugerimos verificar de inmediato la seguridad de tu cuenta institucional.
                            </p>
                        </td>
                    </tr>

                    <!-- Pie Institucional -->
                    <tr>
                        <td style="background-color: #001f3f; padding: 18px 30px; text-align: center; color: #94a3b8; font-size: 11px;">
                            <p style="margin: 0; color: #facc15; font-weight: bold;">Tecnológico Nacional de México • Instituto Tecnológico del Norte de Nayarit</p>
                            <p style="margin: 3px 0 0 0;">Carretera Ruiz-San Pedro km 3.5, Ruiz, Nayarit, México.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
