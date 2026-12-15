<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $datosDocumento['tituloDocumento'] ?? 'Documento Oficial' }} — Reto Iguana ITNN</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: 'Helvetica Neue', Arial, sans-serif; color: #0f172a;">
@php
    $perfilMail = \Illuminate\Support\Facades\DB::table('vw_perfil_institucional_completo')
        ->orderByRaw("CASE WHEN clave_plantel = '18DIT0005W' THEN 0 ELSE 1 END")
        ->first();
    $convMail = \Illuminate\Support\Facades\DB::table('vw_convocatorias_activas')
        ->where('activo', 1)
        ->orderByDesc('anio')
        ->first();

    $logoItnnPath = public_path('images/logos/logo_itnn.png');
    foreach (array_filter([$perfilMail?->ruta_logo_principal ?? null, $perfilMail?->ruta_logo_secundario ?? null, 'images/logos/logo_itnn.png']) as $candItnn) {
        $absI = public_path(ltrim((string) $candItnn, '/'));
        if (is_file($absI)) {
            $logoItnnPath = $absI;
            break;
        }
    }
    $logoItnnSrc = (isset($message) && method_exists($message, 'embed') && is_file($logoItnnPath))
        ? $message->embed($logoItnnPath)
        : (is_file($logoItnnPath) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoItnnPath)) : asset('images/logos/logo_itnn.png'));

    $logoEventoPath = public_path('images/logos/logo-reto-iguana.png');
    foreach (array_filter([$convMail?->ruta_logotipo ?? null, $perfilMail?->ruta_isotipo ?? null, 'images/logos/logo-reto-iguana.png']) as $candEv) {
        $absE = public_path(ltrim((string) $candEv, '/'));
        if (is_file($absE)) {
            $logoEventoPath = $absE;
            break;
        }
    }
    $logoEventoSrc = (isset($message) && method_exists($message, 'embed') && is_file($logoEventoPath))
        ? $message->embed($logoEventoPath)
        : (is_file($logoEventoPath) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoEventoPath)) : asset('images/logos/logo-reto-iguana.png'));

    $folioDoc = (string) ($datosDocumento['folio'] ?? 'ITNN-2027-RECO-00000001');
    $folioPart = (string) ($datosDocumento['folioParticipanteHex'] ?? $folioDoc);
    $urlVerifica = url('/verificar-documento/' . $folioDoc);
    $urlDescarga = url('/reconocimiento/pdf/' . $folioDoc);
@endphp

<table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f1f5f9; padding: 28px 12px;">
    <tr>
        <td align="center">
            <table width="640" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 26px rgba(13,27,51,0.1); border: 1px solid #cbd5e1;">
                <!-- Cabecera Institucional con Logotipo del ITNN y Logotipo del Evento -->
                <tr>
                    <td style="background-color: #0d1b33; background-image: linear-gradient(135deg, #0d1b33 0%, #14294d 55%, #0f766e 100%); padding: 28px 24px; text-align: center;">
                        <table cellpadding="0" cellspacing="0" align="center" style="margin: 0 auto 14px auto;">
                            <tr>
                                <td align="center" valign="middle" style="background-color: #ffffff; border-radius: 10px; padding: 8px 14px;">
                                    <img src="{{ $logoItnnSrc }}" alt="Logo Oficial ITNN" height="46" style="display: block; height: 46px; width: auto; border: 0;" />
                                </td>
                                <td width="16"></td>
                                <td align="center" valign="middle" style="background-color: #ffffff; border-radius: 10px; padding: 8px 14px;">
                                    <img src="{{ $logoEventoSrc }}" alt="Logo Reto Iguana 2027" height="46" style="display: block; height: 46px; width: auto; border: 0;" />
                                </td>
                            </tr>
                        </table>

                        <p style="margin: 0; font-size: 11px; font-weight: 800; letter-spacing: 1.5px; text-transform: uppercase; color: #ffcd65;">
                            Tecnológico Nacional de México · Instituto Tecnológico del Norte de Nayarit
                        </p>
                        <h1 style="margin: 6px 0 0 0; font-size: 20px; font-weight: 900; color: #ffffff; text-transform: uppercase;">
                            {{ $datosDocumento['tituloDocumento'] ?? 'Documento Oficial' }}
                        </h1>
                        <p style="margin: 4px 0 0 0; font-size: 12px; color: #e2e8f0;">
                            {{ $datosDocumento['nombreConvocatoria'] ?? 'Olimpiada Regional del Conocimiento Reto Iguana 2027' }}
                        </p>
                    </td>
                </tr>

                <!-- Cuerpo del Mensaje -->
                <tr>
                    <td style="padding: 30px 28px;">
                        <p style="margin: 0 0 12px 0; font-size: 15px; color: #0f172a;">
                            Estimado(a) <strong>{{ $datosDocumento['nombreAlumno'] ?? 'Participante' }}</strong>,
                        </p>
                        <p style="margin: 0 0 20px 0; font-size: 13.5px; line-height: 1.6; color: #334155;">
                            Conforme a tu solicitud en la plataforma oficial del <strong>Instituto Tecnológico del Norte de Nayarit (ITNN)</strong>, adjuntamos tu documento electrónico oficial en formato PDF tamaño carta junto con su registro en el Libro Maestro y código de verificación pública.
                        </p>

                        <!-- Ficha de Registro Oficial en el Libro Maestro -->
                        <table width="100%" cellpadding="10" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; margin-bottom: 20px; font-size: 12.5px;">
                            <tr>
                                <td width="42%" style="font-weight: 700; color: #475569; border-bottom: 1px solid #e2e8f0;">Folio del Documento:</td>
                                <td style="font-family: 'Courier New', monospace; font-weight: 800; color: #0f766e; border-bottom: 1px solid #e2e8f0;">{{ $folioDoc }}</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 700; color: #475569; border-bottom: 1px solid #e2e8f0;">Folio de Participante:</td>
                                <td style="font-family: 'Courier New', monospace; font-weight: 800; color: #0d1b33; border-bottom: 1px solid #e2e8f0;">{{ $folioPart }}</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 700; color: #475569; border-bottom: 1px solid #e2e8f0;">Libro / Hoja / Registro:</td>
                                <td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #e2e8f0;">
                                    Libro {{ $datosDocumento['numeroLibro'] ?? 2027 }} · Hoja {{ $datosDocumento['numeroHoja'] ?? 1 }} · Reg. {{ $datosDocumento['numeroRegistroHoja'] ?? 1 }}
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 700; color: #475569; border-bottom: 1px solid #e2e8f0;">Escuela de Procedencia:</td>
                                <td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #e2e8f0;">
                                    {{ $datosDocumento['nombrePlantel'] ?? 'Bachillerato Participante' }} ({{ $datosDocumento['clavePlantel'] ?? '' }})
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 700; color: #475569;">Fecha y Fase:</td>
                                <td style="color: #0f172a;">
                                    {{ $datosDocumento['fechaExpedicion'] ?? date('d/m/Y') }} · {{ $datosDocumento['faseEvento'] ?? 'FASE 1' }}
                                </td>
                            </tr>
                        </table>

                        <!-- Botones de Acción -->
                        <table width="100%" cellpadding="0" cellspacing="0" style="margin: 22px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ $urlVerifica }}" style="display: inline-block; padding: 12px 22px; background-color: #0f766e; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 800; border-radius: 10px; margin-right: 8px;">
                                        Verificar Autenticidad en Libro Maestro
                                    </a>
                                    <a href="{{ $urlDescarga }}" style="display: inline-block; padding: 12px 22px; background-color: #0d1b33; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 800; border-radius: 10px;">
                                        Descargar PDF
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <p style="margin: 16px 0 0 0; font-size: 11px; color: #64748b; font-family: 'Courier New', monospace; word-break: break-all;">
                            Sello Digital SHA-256: {{ $datosDocumento['selloHash'] ?? '' }}
                        </p>
                    </td>
                </tr>

                <!-- Pie Institucional -->
                <tr>
                    <td style="background-color: #f8fafc; padding: 18px 24px; text-align: center; border-top: 1px solid #e2e8f0; font-size: 11px; color: #475569;">
                        <strong>Instituto Tecnológico del Norte de Nayarit (TecNM)</strong><br />
                        {{ $datosDocumento['domicilioItnn'] ?? 'Carretera Ruiz - San Pedro Km 3.5, Ruiz, Nayarit · C.P. 63600' }}<br />
                        Tel. {{ $datosDocumento['telefonoItnn'] ?? '319 233 0440' }} · {{ $datosDocumento['correoItnn'] ?? 'contacto@nortenayarit.tecnm.mx' }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
