<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmación Oficial de Pre-Registro — Reto Iguana 2027 ITNN</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: 'Helvetica Neue', Arial, sans-serif; color: #1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f1f5f9; padding: 30px 10px;">
        <tr>
            <td align="center">
                <table width="640" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 20px; overflow: hidden; box-shadow: 0 12px 30px rgba(0,0,0,0.08); border: 1px solid #e2e8f0;">
                    
                    @php
                        // Logotipos Oficiales (CID Embedding con fallback en Base64 / URL)
                        $logoItnnPath = public_path('images/logos/logo_itnn.png');
                        $logoItnnSrc = (isset($message) && method_exists($message, 'embed') && file_exists($logoItnnPath))
                            ? $message->embed($logoItnnPath)
                            : (file_exists($logoItnnPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoItnnPath)) : asset('images/logos/logo_itnn.png'));

                        $logoIguanaPath = public_path('images/logos/logo-reto-iguana.png');
                        $logoIguanaSrc = (isset($message) && method_exists($message, 'embed') && file_exists($logoIguanaPath))
                            ? $message->embed($logoIguanaPath)
                            : (file_exists($logoIguanaPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoIguanaPath)) : asset('images/logos/logo-reto-iguana.png'));

                        $qrUrl = $codigoQrUrl ?? url("/verificar-documento/{$folioInscripcion}");
                        $qrApiSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' . urlencode($qrUrl);
                        $estadoTexto = $estadoInscripcion ?? 'PENDIENTE DE VALIDACIÓN POR COORDINADOR DE PLANTEL';
                    @endphp

                    <!-- =============================================================
                         1. CABECERA INSTITUCIONAL: DUAL LOGOS (ITNN Y RETO IGUANA)
                         ============================================================= -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #0b1528 0%, #11244d 50%, #0f766e 100%); padding: 32px 28px; text-align: center;">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding-bottom: 16px;">
                                        <table cellpadding="0" cellspacing="0">
                                            <tr>
                                                <!-- Logo Oficial ITNN -->
                                                <td align="center" valign="middle" style="padding: 0 14px;">
                                                    <img src="{{ $logoItnnSrc }}" 
                                                         alt="Logo Oficial ITNN" 
                                                         height="50" 
                                                         style="display: block; height: 50px; width: auto; max-width: 170px; border: 0;" />
                                                </td>
                                                <!-- Separador Elegante -->
                                                <td align="center" valign="middle" style="padding: 0 8px;">
                                                    <div style="width: 1px; height: 38px; background-color: rgba(255,255,255,0.25);"></div>
                                                </td>
                                                <!-- Logo Distintivo Reto Iguana -->
                                                <td align="center" valign="middle" style="padding: 0 14px;">
                                                    <img src="{{ $logoIguanaSrc }}" 
                                                         alt="Logo Oficial Reto Iguana" 
                                                         height="50" 
                                                         style="display: block; height: 50px; width: auto; max-width: 170px; border: 0;" />
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <h1 style="color: #ffffff; margin: 0; font-size: 22px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px;">
                                Pre-Registro Confirmado
                            </h1>
                            <p style="color: #facc15; margin: 6px 0 0 0; font-size: 13px; font-weight: 700; letter-spacing: 0.5px;">
                                Olimpiada Regional del Conocimiento • Reto Iguana 2027
                            </p>
                        </td>
                    </tr>

                    <!-- =============================================================
                         2. CUERPO DEL MENSAJE Y DATOS DEL ASPIRANTE
                         ============================================================= -->
                    <tr>
                        <td style="padding: 35px 32px;">
                            <p style="font-size: 16px; margin: 0 0 14px 0; color: #0f172a;">
                                Estimado(a) <strong>{{ $nombreAspirante }}</strong>,
                            </p>
                            <p style="font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 24px 0;">
                                Hemos recibido formalmente tu solicitud de inscripción a la <strong>Olimpiada Regional del Conocimiento Reto Iguana 2027</strong>. A continuación se presentan tus datos de acreditación institucional:
                            </p>

                            <!-- Tarjeta de Acreditación con Folio y Estatus Dinámico -->
                            <table width="100%" cellpadding="14" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; margin-bottom: 25px;">
                                <tr>
                                    <td width="35%" style="font-size: 12px; font-weight: bold; color: #64748b; text-transform: uppercase; border-bottom: 1px solid #e2e8f0;">
                                        Folio de Inscripción:
                                    </td>
                                    <td style="border-bottom: 1px solid #e2e8f0;">
                                        <div style="display: inline-block; padding: 6px 14px; background-color: #0f172a; border-radius: 8px; font-family: 'Courier New', monospace; font-size: 16px; font-weight: 900; letter-spacing: 1.5px; color: #facc15;">
                                            {{ $folioInscripcion }}
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-size: 12px; font-weight: bold; color: #64748b; text-transform: uppercase; border-bottom: 1px solid #e2e8f0;">
                                        CURP del Aspirante:
                                    </td>
                                    <td style="font-size: 14px; font-weight: 800; color: #1e293b; font-family: 'Courier New', monospace; border-bottom: 1px solid #e2e8f0;">
                                        {{ $curp }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-size: 12px; font-weight: bold; color: #64748b; text-transform: uppercase; border-bottom: 1px solid #e2e8f0;">
                                        Institución de Procedencia:
                                    </td>
                                    <td style="font-size: 13.5px; font-weight: 600; color: #1e293b; border-bottom: 1px solid #e2e8f0;">
                                        {{ $plantelNombre }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-size: 12px; font-weight: bold; color: #64748b; text-transform: uppercase;">
                                        Estatus de Validación:
                                    </td>
                                    <td>
                                        <div style="display: inline-block; padding: 6px 12px; background-color: #fef3c7; border: 1px solid #f59e0b; border-radius: 6px; font-size: 12px; font-weight: 800; color: #92400e;">
                                            {{ $estadoTexto }}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Tarjeta de Activación de Cuenta y Acceso de Alumno -->
                            @if(!empty($enlaceActivacion))
                            <table width="100%" cellpadding="16" cellspacing="0" style="background-color: #ecfdf5; border: 2px solid #10b981; border-radius: 14px; margin-bottom: 25px;">
                                <tr>
                                    <td>
                                        <div style="font-size: 15px; font-weight: 800; color: #065f46; margin-bottom: 6px;">
                                            🎉 ¡Tu cuenta como Alumno Sustentante ha sido creada!
                                        </div>
                                        <p style="font-size: 13px; line-height: 1.5; color: #047857; margin: 0 0 12px 0;">
                                            Para ingresar a la plataforma, presentar tus simuladores de examen y consultar tus calificaciones, debes activar tu cuenta y configurar tu contraseña de acceso con tu correo declarado:
                                        </p>
                                        <table width="100%" cellpadding="8" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; border: 1px solid #a7f3d0; margin-bottom: 14px;">
                                            <tr>
                                                <td width="35%" style="font-size: 12px; font-weight: bold; color: #065f46; text-transform: uppercase;">
                                                    Usuario (Correo):
                                                </td>
                                                <td style="font-size: 13.5px; font-weight: 800; color: #0f172a; font-family: 'Courier New', monospace;">
                                                    {{ $usuarioCorreo ?? $curp }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="font-size: 12px; font-weight: bold; color: #065f46; text-transform: uppercase;">
                                                    Perfil Asignado:
                                                </td>
                                                <td style="font-size: 13px; font-weight: 700; color: #0f766e;">
                                                    {{ $rolPerfil ?? 'Alumno Sustentante' }}
                                                </td>
                                            </tr>
                                        </table>
                                        <div style="text-align: center; margin-top: 10px;">
                                            <a href="{{ $enlaceActivacion }}" style="display: inline-block; background-color: #059669; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 800; padding: 12px 24px; border-radius: 8px; box-shadow: 0 4px 12px rgba(5,150,105,0.25);">
                                                Activar Mi Cuenta y Definir Contraseña →
                                            </a>
                                        </div>
                                        <p style="font-size: 11.5px; color: #065f46; margin: 10px 0 0 0; text-align: center;">
                                            Si el botón no funciona, copia y pega el siguiente enlace en tu navegador:<br>
                                            <span style="font-family: monospace; color: #047857; word-break: break-all;">{{ $enlaceActivacion }}</span>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                            @endif

                            <!-- =============================================================
                                 3. CÓDIGO QR DE VERIFICACIÓN RÁPIDA Y ACCESO
                                 ============================================================= -->
                            <table width="100%" cellpadding="16" cellspacing="0" style="background-color: #f0fdfa; border: 1px solid #99f6e4; border-radius: 14px; margin-bottom: 25px;">
                                <tr>
                                    <td width="150" align="center" valign="middle">
                                        <div style="background-color: #ffffff; padding: 10px; border-radius: 12px; border: 1px solid #ccfbf1; box-shadow: 0 4px 10px rgba(0,0,0,0.05); display: inline-block;">
                                            <img src="{{ $qrApiSrc }}" 
                                                 alt="Código QR de Verificación Reto Iguana" 
                                                 width="130" 
                                                 height="130" 
                                                 style="display: block; width: 130px; height: 130px; border: 0;" />
                                        </div>
                                    </td>
                                    <td valign="middle" style="padding-left: 18px;">
                                        <h4 style="margin: 0 0 6px 0; font-size: 15px; font-weight: 800; color: #0f766e;">
                                            Código QR de Verificación Inviolable
                                        </h4>
                                        <p style="margin: 0 0 10px 0; font-size: 12.5px; line-height: 1.5; color: #134e4a;">
                                            Presenta este código QR en tu teléfono móvil o impreso el día de la aplicación para agilizar tu credencialización o acceso a las instalaciones del ITNN.
                                        </p>
                                        <a href="{{ $qrUrl }}" style="display: inline-block; background-color: #0f766e; color: #ffffff; text-decoration: none; font-size: 12px; font-weight: 800; padding: 7px 14px; border-radius: 6px;">
                                            Verificar Cédula en Línea →
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Exploración Vocacional y Razonamiento Lógico Opcional -->
                            @if (!empty($enlaceEvaluacion))
                                <div style="background-color: #faf5ff; border: 1px solid #e9d5ff; padding: 18px; border-radius: 12px; margin-bottom: 25px;">
                                    <p style="margin: 0 0 6px 0; font-weight: 800; color: #6b21a8; font-size: 14px;">
                                        Exploración Vocacional y Razonamiento Lógico Opcional
                                    </p>
                                    <p style="margin: 0 0 12px 0; font-size: 13px; color: #581c87; line-height: 1.5;">
                                        Como participante registrado, tienes acceso a herramientas de autodescubrimiento e intereses profesionales de forma imparcial y confidencial:
                                    </p>
                                    <a href="{{ $enlaceEvaluacion }}" style="display: inline-block; background-color: #7e22ce; color: #ffffff; text-decoration: none; font-size: 12.5px; font-weight: 800; padding: 9px 18px; border-radius: 8px;">
                                        Realizar Exploración Ahora
                                    </a>
                                </div>
                            @endif

                            <p style="font-size: 12.5px; color: #64748b; line-height: 1.5; margin: 0;">
                                Recuerda consultar en la plataforma las fechas oficiales de participación, reconocimientos y lineamientos emitidos por el Comité Académico Organizador.
                            </p>
                        </td>
                    </tr>

                    <!-- =============================================================
                         4. PIE INSTITUCIONAL: DUAL LOGOS Y DATOS DE CONTACTO
                         ============================================================= -->
                    <tr>
                        <td style="background-color: #0b1528; padding: 26px 30px; text-align: center; color: #94a3b8; font-size: 11.5px; line-height: 1.6; border-top: 2px solid #0f766e;">
                            <!-- Logotipos secundarios en pie -->
                            <table align="center" cellpadding="0" cellspacing="0" style="margin: 0 auto 14px auto;">
                                <tr>
                                    <td align="center" valign="middle" style="padding: 0 10px;">
                                        <img src="{{ $logoItnnSrc }}" alt="ITNN" height="32" style="display: block; height: 32px; width: auto; opacity: 0.85;" />
                                    </td>
                                    <td align="center" valign="middle" style="padding: 0 10px;">
                                        <img src="{{ $logoIguanaSrc }}" alt="Reto Iguana" height="32" style="display: block; height: 32px; width: auto; opacity: 0.85;" />
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 4px 0; color: #facc15; font-weight: 800; font-size: 12px;">
                                Instituto Tecnológico del Norte de Nayarit • Campus Ruiz
                            </p>
                            <p style="margin: 0; color: #cbd5e1;">
                                Tecnológico Nacional de México • Contacto Oficial: <span style="color: #5eead4;">retoiguana@nortenayarit.tecnm.mx</span>
                            </p>
                            <p style="margin: 6px 0 0 0; color: #64748b; font-style: italic;">
                                "Ciencia, Tecnología y Transformación para el Norte de Nayarit"
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
