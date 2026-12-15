<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recuperación de Contraseña — Reto Iguana ITNN</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: 'Helvetica Neue', Arial, sans-serif; color: #1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f1f5f9; padding: 30px 10px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.08); border: 1px solid #e2e8f0;">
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
                                 style="display: block; height: 54px; width: auto; max-width: 180px; margin: 0 auto 12px auto; border: 0;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 22px; font-weight: 800; text-transform: uppercase;">Restablecer Contraseña</h1>
                            <p style="color: #facc15; margin: 5px 0 0 0; font-size: 13px; font-weight: 600;">Plataforma Oficial Reto Iguana ITNN</p>
                        </td>
                    </tr>

                    <!-- Contenido Central -->
                    <tr>
                        <td style="padding: 35px 30px;">
                            <p style="font-size: 15px; margin: 0 0 15px 0;">Hola,</p>
                            <p style="font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 20px 0;">
                                Hemos recibido una solicitud para restablecer la contraseña de acceso asociada a la cuenta con CURP <strong>{{ $curp }}</strong> ({{ $correo }}).
                            </p>

                            <!-- Botón de Restablecimiento -->
                            <div style="text-align: center; margin: 30px 0;">
                                <a href="{{ $enlaceRecuperacion }}" style="display: inline-block; background: linear-gradient(135deg, #0f766e 0%, #115e59 100%); color: #ffffff; text-decoration: none; font-size: 15px; font-weight: bold; padding: 14px 28px; border-radius: 10px; box-shadow: 0 4px 12px rgba(15, 118, 110, 0.35);">
                                    Restablecer mi Contraseña
                                </a>
                            </div>

                            <!-- Alerta de Vigencia y Mitigación -->
                            <div style="background-color: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 16px; margin-bottom: 25px;">
                                <p style="margin: 0 0 6px 0; font-weight: bold; color: #92400e; font-size: 13px;">
                                    ⏱️ Vigencia de Seguridad: {{ $minutosVigencia }} minutos (2 horas)
                                </p>
                                <p style="margin: 0; font-size: 12px; color: #78350f; line-height: 1.5;">
                                    Por motivos de seguridad institucional, este enlace expirará automáticamente en 2 horas. Si no completas el restablecimiento dentro de este plazo o el enlace caduca, puedes solicitar de forma inmediata un nuevo enlace en cualquier momento desde la página de inicio o en:
                                    <br>
                                    <a href="{{ url('/recuperar-contrasena') }}" style="color: #0f766e; font-weight: bold;">{{ url('/recuperar-contrasena') }}</a>.
                                </p>
                            </div>

                            <p style="font-size: 12px; color: #94a3b8; line-height: 1.5; margin: 0;">
                                Si tú no solicitaste este cambio, puedes ignorar este correo; tu cuenta seguirá protegida y tu contraseña actual no será modificada.
                            </p>
                        </td>
                    </tr>

                    <!-- Pie -->
                    <tr>
                        <td style="background-color: #001f3f; padding: 20px 30px; text-align: center; color: #94a3b8; font-size: 11px;">
                            <p style="margin: 0; color: #facc15; font-weight: bold;">Instituto Tecnológico del Norte de Nayarit</p>
                            <p style="margin: 3px 0 0 0;">TecNM • Campus Ruiz Nayarit</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
