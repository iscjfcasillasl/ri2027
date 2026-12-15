<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Oficial de Resultados — Reto Iguana 2027 ITNN</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: 'Helvetica Neue', Arial, sans-serif; color: #1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f1f5f9; padding: 30px 10px;">
        <tr>
            <td align="center">
                <table width="640" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 20px; overflow: hidden; box-shadow: 0 12px 30px rgba(0,0,0,0.08); border: 1px solid #e2e8f0;">
                    
                    @php
                        // Logotipos Oficiales (CID Embedding con fallback)
                        $logoItnnPath = public_path('images/logos/logo_itnn.png');
                        $logoItnnSrc = (isset($message) && method_exists($message, 'embed') && file_exists($logoItnnPath))
                            ? $message->embed($logoItnnPath)
                            : (file_exists($logoItnnPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoItnnPath)) : asset('images/logos/logo_itnn.png'));

                        $logoIguanaPath = public_path('images/logos/logo-reto-iguana.png');
                        $logoIguanaSrc = (isset($message) && method_exists($message, 'embed') && file_exists($logoIguanaPath))
                            ? $message->embed($logoIguanaPath)
                            : (file_exists($logoIguanaPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoIguanaPath)) : asset('images/logos/logo-reto-iguana.png'));

                        $tipoNombre = match ($tipoEvaluacion) {
                            'CONOCIMIENTOS' => 'Examen de Conocimientos STEM',
                            'VOCACIONAL_RIASEC' => 'Inventario de Orientación Vocacional',
                            'IQ_LOGICO' => 'Evaluación de Razonamiento Lógico-Abstracto',
                            default => 'Evaluación Diagnóstica',
                        };
                    @endphp

                    <!-- =============================================================
                         1. CABECERA INSTITUCIONAL CON LOGOTIPOS OFICIALES
                         ============================================================= -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #0b1528 0%, #11244d 50%, #0f766e 100%); padding: 32px 28px; text-align: center;">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding-bottom: 16px;">
                                        <table cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td align="center" valign="middle" style="padding: 0 14px;">
                                                    <img src="{{ $logoItnnSrc }}" alt="Logo Oficial ITNN" height="50" style="display: block; height: 50px; width: auto; max-width: 170px; border: 0;" />
                                                </td>
                                                <td align="center" valign="middle" style="padding: 0 8px;">
                                                    <div style="width: 1px; height: 38px; background-color: rgba(255,255,255,0.25);"></div>
                                                </td>
                                                <td align="center" valign="middle" style="padding: 0 14px;">
                                                    <img src="{{ $logoIguanaSrc }}" alt="Logo Reto Iguana" height="50" style="display: block; height: 50px; width: auto; max-width: 170px; border: 0;" />
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <h1 style="color: #ffffff; margin: 0; font-size: 22px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px;">
                                Dictamen Oficial de Resultados
                            </h1>
                            <p style="color: #facc15; margin: 6px 0 0 0; font-size: 13px; font-weight: 700; letter-spacing: 0.5px;">
                                {{ $tipoNombre }}
                            </p>
                        </td>
                    </tr>

                    <!-- =============================================================
                         2. CONTENIDO DEL DICTAMEN
                         ============================================================= -->
                    <tr>
                        <td style="padding: 35px 32px;">
                            <p style="font-size: 16px; margin: 0 0 14px 0; color: #0f172a;">
                                Estimado(a) <strong>{{ $nombreAspirante }}</strong>,
                            </p>
                            <p style="font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 24px 0;">
                                Has concluido y enviado satisfactoriamente tu prueba en la plataforma del <strong>Reto Iguana 2027</strong>. A continuación te presentamos el resumen consolidado de tus resultados:
                            </p>

                            <!-- Tarjeta de Referencia -->
                            <table width="100%" cellpadding="12" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; margin-bottom: 24px;">
                                <tr>
                                    <td width="35%" style="font-size: 12px; font-weight: bold; color: #64748b; text-transform: uppercase;">Folio de Prueba:</td>
                                    <td>
                                        <div style="display: inline-block; padding: 4px 12px; background-color: #0f172a; border-radius: 6px; font-family: 'Courier New', monospace; font-size: 15px; font-weight: 800; color: #facc15;">
                                            {{ $folioReferencia }}
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-size: 12px; font-weight: bold; color: #64748b; text-transform: uppercase;">CURP:</td>
                                    <td style="font-size: 13.5px; font-weight: bold; color: #1e293b; font-family: 'Courier New', monospace;">{{ $curp }}</td>
                                </tr>
                                <tr>
                                    <td style="font-size: 12px; font-weight: bold; color: #64748b; text-transform: uppercase;">Modalidad:</td>
                                    <td style="font-size: 13px; font-weight: 600; color: #0f766e;">{{ $tipoNombre }}</td>
                                </tr>
                            </table>

                            <!-- Métrica Principal Destacada -->
                            @if ($tipoEvaluacion === 'CONOCIMIENTOS')
                                <div style="background: linear-gradient(135deg, #f0fdfa 0%, #ccfbf1 100%); border: 2px solid #14b8a6; border-radius: 14px; padding: 24px; text-align: center; margin-bottom: 24px;">
                                    <span style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; color: #0f766e;">Calificación Oficial</span>
                                    <div style="font-size: 42px; font-weight: 900; color: #0f766e; margin: 8px 0; font-family: 'Montserrat', sans-serif;">
                                        {{ number_format((float) ($detallesResultados['calificacion'] ?? 0), 2) }} / 100
                                    </div>
                                    <p style="margin: 0; font-size: 13px; color: #134e4a; font-weight: 600;">
                                        {{ $detallesResultados['aciertos'] ?? 0 }} reactivos acertados de {{ $detallesResultados['total_reactivos'] ?? 0 }} evaluados.
                                    </p>
                                </div>
                            @elseif ($tipoEvaluacion === 'VOCACIONAL_RIASEC')
                                <div style="background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%); border: 2px solid #a855f7; border-radius: 14px; padding: 24px; margin-bottom: 24px;">
                                    <span style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; color: #7e22ce;">Perfil Predominante</span>
                                    <h3 style="font-size: 20px; font-weight: 900; color: #581c87; margin: 8px 0 12px 0;">
                                        {{ $detallesResultados['perfil_resultante'] ?? 'Orientación STEM Aplicada' }}
                                    </h3>
                                    @if (!empty($detallesResultados['carreras_recomendadas']))
                                        <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #e9d5ff;">
                                            <p style="margin: 0 0 8px 0; font-size: 12px; font-weight: bold; color: #6b21a8; text-transform: uppercase;">Carreras sugeridas en el ITNN:</p>
                                            <ul style="margin: 0; padding-left: 20px; font-size: 13px; color: #4c1d95; line-height: 1.6;">
                                                @foreach ($detallesResultados['carreras_recomendadas'] as $carrera)
                                                    <li><strong>{{ $carrera }}</strong></li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                </div>
                            @elseif ($tipoEvaluacion === 'IQ_LOGICO')
                                <div style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border: 2px solid #3b82f6; border-radius: 14px; padding: 24px; text-align: center; margin-bottom: 24px;">
                                    <span style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; color: #1d4ed8;">Nivel de Aptitud Lógica</span>
                                    <div style="font-size: 26px; font-weight: 900; color: #1e40af; margin: 8px 0; font-family: 'Montserrat', sans-serif;">
                                        {{ $detallesResultados['clasificacion_iq'] ?? 'Desempeño Analítico Sobresaliente' }}
                                    </div>
                                    @if (isset($detallesResultados['ci_percentil']))
                                        <p style="margin: 0; font-size: 13px; color: #1e3a8a; font-weight: 600;">
                                            Percentil Estimado: <strong>{{ number_format((float) $detallesResultados['ci_percentil'], 1) }}%</strong>
                                        </p>
                                    @endif
                                </div>
                            @endif

                            <div style="text-align: center; margin: 28px 0 10px 0;">
                                <a href="{{ $enlaceConsulta }}" style="display: inline-block; background-color: #0f766e; color: #ffffff; text-decoration: none; font-size: 13.5px; font-weight: 800; padding: 12px 28px; border-radius: 10px; box-shadow: 0 4px 12px rgba(15,118,110,0.3);">
                                    Consultar Tablero y Dictamen Completo →
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- =============================================================
                         3. PIE INSTITUCIONAL
                         ============================================================= -->
                    <tr>
                        <td style="background-color: #0b1528; padding: 26px 30px; text-align: center; color: #94a3b8; font-size: 11.5px; line-height: 1.6; border-top: 2px solid #0f766e;">
                            <table align="center" cellpadding="0" cellspacing="0" style="margin: 0 auto 12px auto;">
                                <tr>
                                    <td align="center" valign="middle" style="padding: 0 10px;">
                                        <img src="{{ $logoItnnSrc }}" alt="ITNN" height="30" style="display: block; height: 30px; width: auto; opacity: 0.85;" />
                                    </td>
                                    <td align="center" valign="middle" style="padding: 0 10px;">
                                        <img src="{{ $logoIguanaSrc }}" alt="Reto Iguana" height="30" style="display: block; height: 30px; width: auto; opacity: 0.85;" />
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 0 0 4px 0; color: #facc15; font-weight: 800; font-size: 12px;">
                                Instituto Tecnológico del Norte de Nayarit • Campus Ruiz
                            </p>
                            <p style="margin: 0; color: #cbd5e1;">
                                Tecnológico Nacional de México • Sistema de Evaluaciones Automatizadas
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
