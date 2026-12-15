<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $cuentaNueva ? 'Activación de cuenta y confirmación de plantel' : 'Confirmación de plantel' }} — Reto Iguana 2027</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Helvetica Neue',Arial,sans-serif; color:#1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:28px 10px;">
        <tr>
            <td align="center">
                <table width="640" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border:1px solid #dbe3ec; box-shadow:0 8px 20px rgba(15,23,42,0.06);">
                    <tr>
                        <td style="background-color:#0b1528; padding:26px 28px; text-align:center;">
                            <h1 style="margin:0; color:#ffffff; font-size:20px; font-weight:800; text-transform:uppercase; letter-spacing:0.6px;">
                                {{ $cuentaNueva ? 'Activación de cuenta del director(a)' : 'Plantel participante confirmado' }}
                            </h1>
                            <p style="margin:6px 0 0 0; color:#facc15; font-size:12px; font-weight:700; letter-spacing:0.4px;">
                                Olimpiada Regional del Conocimiento · Reto Iguana 2027
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px 30px 10px 30px;">
                            <p style="font-size:15px; margin:0 0 14px 0; color:#0f172a;">
                                Estimado(a) <strong>{{ $nombreDirector }}</strong>,
                            </p>
                            <p style="font-size:14px; line-height:1.6; margin:0 0 14px 0; color:#334155;">
                                {{ $cuentaNueva
                                    ? 'Usted fue designado(a) como director(a) responsable del plantel participante en la convocatoria oficial. Para confirmar la inscripción del plantel y activar su cuenta de acceso, utilice el siguiente enlace:'
                                    : 'Usted fue designado(a) como director(a) responsable del plantel participante en la convocatoria oficial. Su cuenta de acceso ya se encuentra activa.' }}
                            </p>
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; margin:0 0 18px 0;">
                                <tr>
                                    <td style="padding:16px 18px; font-size:13px; line-height:1.8; color:#334155;">
                                        <strong>Plantel:</strong> {{ $nombrePlantel }}<br>
                                        <strong>CCT:</strong> {{ $clavePlantel }}<br>
                                        <strong>Convocatoria:</strong> {{ $nombreConvocatoria }} ({{ $codigoConvocatoria }})<br>
                                        <strong>CURP:</strong> {{ $curp }}<br>
                                        <strong>Correo:</strong> {{ $correo }}
                                    </td>
                                </tr>
                            </table>
                            @if ($enlaceActivacion)
                                <table width="100%" cellpadding="0" cellspacing="0" style="margin:12px 0 16px 0;">
                                    <tr>
                                        <td align="center">
                                            <a href="{{ $enlaceActivacion }}"
                                               style="display:inline-block; background-color:#0f766e; color:#ffffff; text-decoration:none; font-size:14px; font-weight:800; padding:14px 26px; border-radius:8px; border:1px solid #0d9488; letter-spacing:0.3px;">
                                                Activar cuenta y confirmar plantel
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                                <div style="background-color:#fffbeb; border:1px solid #fde68a; border-radius:6px; padding:10px 14px; margin:0 0 14px 0;">
                                    <p style="font-size:12px; line-height:1.5; color:#92400e; margin:0;">
                                        <strong>Vigencia:</strong> Este enlace tiene una validez estricta de <strong>48 horas</strong> a partir de su emisión. Al activarlo, el plantel quedará habilitado para el auto-registro de alumnos y asignación de docentes.
                                    </p>
                                </div>
                                <p style="font-size:12px; line-height:1.6; color:#64748b; margin:0 0 12px 0;">
                                    Si el botón superior no funciona, copie y pegue este enlace directamente en su navegador:<br>
                                    <span style="word-break:break-all; color:#0f766e; font-weight:600;">{{ $enlaceActivacion }}</span>
                                </p>
                            @endif
                            <p style="font-size:12px; line-height:1.6; color:#64748b; margin:0 0 6px 0;">
                                Este correo se generó por la inscripción del plantel en la plataforma oficial del ITNN.
                                Si usted no reconoce esta designación, comuníquese con el Comité Organizador.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:16px 30px; text-align:center;">
                            <p style="font-size:11px; color:#64748b; margin:0;">
                                Instituto Tecnológico del Norte de Nayarit · Reto Iguana 2027
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
