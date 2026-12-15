@php
    $fechaStr = "";
    if ($schedule) {
        $carbon = \Carbon\Carbon::parse($schedule->start_at);
        $dia = $carbon->day;
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $mes = $meses[$carbon->month - 1];
        $anio = $carbon->year;
        $fechaStr = "$dia de $mes de $anio";
    } else {
        $fechaStr = "20 de mayo de 2026";
    }

    $categoriasStr = $user->categories->pluck('name')->map(function($c) {
        return mb_strtoupper($c, 'UTF-8');
    })->implode(', ');

    $tipo = $tipo ?? 'participacion';
    $lugar = $lugar ?? null;
    $categoria = $categoria ?? null;
    $eventoNombre = $schedule?->title ? mb_strtoupper($schedule->title, 'UTF-8') : 'CONCURSO DE CIENCIAS BÁSICAS';

    // Generar token cifrado y URL-safe de verificación
    $rawToken = \Illuminate\Support\Facades\Crypt::encryptString($user->id);
    $verificarToken = str_replace(['+', '/', '='], ['-', '_', ''], $rawToken);
    $verificarUrl = url('/verificar/' . $verificarToken);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>
        @if($tipo === 'lugar_global')
            {{ $lugar }}° LUGAR GLOBAL - RECONOCIMIENTO - {{ mb_strtoupper($user->name, 'UTF-8') }}
        @elseif($tipo === 'lugar_categoria')
            {{ $lugar }}° LUGAR EN {{ mb_strtoupper($categoria) }} - RECONOCIMIENTO - {{ mb_strtoupper($user->name, 'UTF-8') }}
        @else
            RECONOCIMIENTO - {{ mb_strtoupper($user->name, 'UTF-8') }}
        @endif
    </title>
    <!-- Google Fonts & FontAwesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Alex+Brush&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }
        @page {
            size: letter portrait;
            margin: 0;
        }
        body {
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            font-family: 'Patria', 'Montserrat', 'Noto Sans', sans-serif;
            color: #333333;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            position: relative;
        }

        /* Control Bar Styles */
        .control-bar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 60px;
            background: rgba(26, 42, 58, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 2px solid #b38e5d;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            z-index: 9999;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }
        .control-title {
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .control-title i {
            color: #b38e5d;
            margin-right: 8px;
        }
        .control-actions {
            display: flex;
            gap: 12px;
        }
        .btn-ctrl {
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            font-family: 'Montserrat', sans-serif;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        .btn-print { background: #621132; color: white; }
        .btn-print:hover { background: #4a0c25; transform: translateY(-1px); }
        .btn-download { background: #b38e5d; color: white; }
        .btn-download:hover { background: #9E7E38; transform: translateY(-1px); }
        .btn-email { background: #10b981; color: white; }
        .btn-email:hover { background: #059669; transform: translateY(-1px); }
        .btn-email:disabled { background: #4b5563; cursor: not-allowed; opacity: 0.7; transform: none; }

        /* Toast notifications styling */
        .toast-notification {
            position: fixed;
            bottom: 40px;
            right: 40px;
            background: rgba(26, 42, 58, 0.98);
            color: white;
            border-left: 4px solid #b38e5d;
            padding: 16px 24px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: 12px;
            font-family: 'Montserrat', sans-serif;
            font-size: 12px;
            font-weight: 600;
            transform: translateY(150px);
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            pointer-events: none;
        }
        .toast-notification.show {
            transform: translateY(0);
            opacity: 1;
        }
        .toast-notification.success { border-left-color: #10b981; }
        .toast-notification.error { border-left-color: #ef4444; }
        .toast-notification.info { border-left-color: #3b82f6; }

        .certificate-container {
            width: 8.5in;
            height: 11in;
            padding: 0.9in 3cm 0.8in 3cm;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            background-color: #ffffff;
            background-image: url("{{ asset('docs/fondo_rec.jpg') }}");
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            margin: 0 auto;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15); /* Sombra elegante para visualización web */
        }

        /* Ocultar bordes simulados antiguos, usaremos el fondo oficial */
        .border-top { display: none; }
        .border-bottom { display: none; }
        .corner-ornament { display: none; }

        /* Encabezado con Logos */
        .header {
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            padding-bottom: 0px;
            margin-bottom: 30px; /* Par de espaciados extra después del encabezado */
            border-bottom: none;
            position: relative;
            z-index: 10;
        }

        /* Cuerpo del Certificado (Ajustado para Vertical con Elementos Ampliados) */
        .content {
            text-align: center;
            width: 100%;
            margin: auto 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            z-index: 10;
        }
        .institution-title {
            font-family: 'Patria', 'Playfair Display', 'Georgia', serif;
            font-size: 25px;
            font-weight: 700;
            color: #1a3038;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        .institution-subtitle {
            font-family: 'Patria', 'Playfair Display', 'Georgia', serif;
            font-size: 19px;
            font-weight: 600;
            color: #621132;
            margin-bottom: 8px;
        }
        .award-grant {
            font-family: 'Patria', 'Playfair Display', 'Georgia', serif;
            font-size: 19px;
            font-weight: 600;
            color: #7a7a7a;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .award-title {
            font-family: 'Patria', 'Playfair Display', 'Georgia', serif;
            font-size: 42px;
            font-weight: 800;
            color: #b38e5d;
            letter-spacing: 4px;
            margin: 0;
            line-height: 1.2;
            text-shadow: 1px 1px 1px rgba(0,0,0,0.05);
            margin-bottom: 4px;
        }
        .award-to {
            font-family: 'Patria', 'Playfair Display', 'Georgia', serif;
            font-size: 16px;
            font-style: italic;
            color: #545454;
            margin: 6px 0;
        }
        .student-name {
            font-family: 'Patria', 'Playfair Display', 'Georgia', serif;
            font-size: 34px;
            font-weight: 700;
            color: #1a2a3a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            border-bottom: 2px solid rgba(179, 142, 93, 0.4);
            padding-bottom: 8px;
            margin: 4px 0 10px 0;
            width: 90%;
            display: inline-block;
        }
        .award-desc {
            font-size: 14.5px;
            line-height: 1.8;
            color: #545454;
            max-width: 580px;
            font-weight: 400;
            text-align: justify;
            text-align-last: center;
        }
        .award-desc strong {
            color: #1a2a3a;
            font-weight: 600;
        }

        /* Pie del Certificado con Firmas y Sello QR */
        .footer {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid rgba(179, 142, 93, 0.15);
            position: relative;
            z-index: 10;
        }

        .footer-signature-block {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            margin-top: 8px;
            margin-bottom: 5px;
        }

        /* Sello Digital QR Oficial */
        .qr-seal-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 10px;
            z-index: 10;
        }
        .qr-seal-img {
            width: 125px;
            height: 125px;
            border: 2px solid #b38e5d;
            border-radius: 8px;
            padding: 4px;
            background: #ffffff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .qr-seal-label {
            font-family: 'Patria', 'Playfair Display', 'Georgia', serif;
            font-size: 8.5px;
            font-weight: 700;
            color: #7a7a7a;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 6px;
        }

        .footer-signature {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            width: 100%;
            position: relative;
        }
        .signature-line {
            width: 240px;
            border-top: 1px solid #b38e5d;
            margin-bottom: 6px;
        }
        .signature-name {
            font-family: 'Patria', 'Playfair Display', 'Georgia', serif;
            font-size: 11.5px;
            font-weight: 700;
            color: #1a2a3a;
            text-transform: uppercase;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .signature-title {
            font-family: 'Patria', 'Playfair Display', 'Georgia', serif;
            font-size: 9px;
            color: #7a7a7a;
            text-transform: uppercase;
            margin: 2px 0 0 0;
            letter-spacing: 0.5px;
        }
        .award-date {
            font-family: 'Patria', 'Playfair Display', 'Georgia', serif;
            font-size: 10.5px;
            font-style: italic;
            color: #b38e5d;
            margin-top: 6px;
        }

        /* Screen only styling (for preview spacing) */
        @media screen {
            body {
                padding-top: 80px;
                padding-bottom: 40px;
                background-color: #e2e8f0;
                display: flex;
                justify-content: center;
                align-items: flex-start;
                min-height: 100vh;
                overflow-x: hidden;
                overflow-y: auto;
            }
            .certificate-container {
                box-shadow: 0 15px 45px rgba(0,0,0,0.2);
                border-radius: 8px;
                background-color: #ffffff;
                flex-shrink: 0;
                overflow: hidden;
            }
        }

        /* Print only overrides */
        @media print {
            .control-bar, .toast-notification {
                display: none !important;
            }
            body {
                padding-top: 0 !important;
                background: white !important;
                overflow: hidden;
            }
        }
    </style>
    <script>
        // Ocultar barra inmediatamente si está en iframe para evitar parpadeos
        if (window.self !== window.top) {
            document.write('<style>.control-bar { display: none !important; } body { padding-top: 0 !important; }</style>');
        }
    </script>
</head>
<body>

    <!-- Floating Screen Control Bar -->
    <div class="control-bar">
        <div class="control-left">
            <span class="control-title"><i class="fas fa-award"></i> @if($tipo === 'evaluador') Reconocimiento de Evaluador @else Certificado de Alumno @endif</span>
        </div>
        <div class="control-actions">
            <button class="btn-ctrl btn-print" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
            <button class="btn-ctrl btn-download" onclick="descargarPDF()"><i class="fas fa-file-pdf"></i> Descargar PDF</button>
            @if(auth()->check() && in_array(auth()->user()->role, ['administrador', 'coordinador']))
                <button class="btn-ctrl btn-email" id="btnSendEmail" onclick="enviarPorCorreo()"><i class="fas fa-paper-plane"></i> Enviar al Correo</button>
            @endif
        </div>
    </div>

    <!-- Toast Notification System -->
    <div id="toastNotification" class="toast-notification">
        <i id="toastIcon" class="fas fa-info-circle"></i>
        <span id="toastMessage">Procesando...</span>
    </div>

    <!-- CONTAINER WRAPPER FOR RESPONSIVE SCALING -->
    <div class="certificate-wrapper" style="width: 100%; margin: 0 auto; overflow: hidden; position: relative;">
        <!-- MAIN CERTIFICATE CANVAS (Fixed size 816x1056 to match Letter page layout perfectly) -->
        <div class="certificate-container" style="position: relative; width: 816px; height: 1056px; background-color: #fff; background-image: url('{{ asset('docs/fondo_rec.jpg') }}'); background-size: 100% 100%; background-position: center; background-repeat: no-repeat; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-radius: 4px; overflow: hidden; padding: 0; font-family: 'Lora', 'Times New Roman', serif; box-sizing: border-box;">
            
            <!-- Contenido Principal fluyendo desde arriba con padding fijo -->
            <div class="container-body" style="padding: 110px 1.5in 0 1.5in; text-align: center; box-sizing: border-box; width: 100%;">
                
                <!-- Encabezado de Logotipos (Centrado) -->
                <div class="header" style="text-align: center; margin-bottom: 30px;">
                    <img src="{{ asset('docs/head_center.png') }}" alt="EDUCACIÓN TECNM" style="width: 100%; max-width: 580px; object-fit: contain;">
                </div>

                <!-- Cuerpo del Reconocimiento -->
                <div class="content" style="text-align: center;">
                    <div class="institution-title" style="font-family: 'Montserrat', 'Helvetica', sans-serif; font-size: 24px; font-weight: bold; color: #1a3038; margin-bottom: 3px;">EL TECNOLÓGICO NACIONAL DE MÉXICO</div>
                    <div class="institution-subtitle" style="font-family: 'Montserrat', 'Helvetica', sans-serif; font-size: 18px; font-weight: bold; color: #621132; margin-bottom: 8px;">a través del Instituto Tecnológico del Norte de Nayarit</div>
                    <div class="award-grant" style="font-size: 18px; color: #7a7a7a; margin-bottom: 6px;">otorga el presente</div>
                    
                    <h1 class="award-title" style="font-family: 'Montserrat', 'Helvetica', sans-serif; font-size: 40px; font-weight: bold; color: #b38e5d; margin: 0 0 6px 0; letter-spacing: 2px;">RECONOCIMIENTO</h1>
                    
                    <div class="award-to" style="font-size: 16px; font-style: italic; color: #545454; margin-bottom: 6px;">A</div>
                    
                    <div class="student-name" style="font-family: 'Montserrat', 'Helvetica', sans-serif; font-size: 30px; font-weight: bold; color: #1a2a3a; border-bottom: 2px solid #b38e5d; display: inline-block; padding-bottom: 4px; margin-bottom: 6px; width: 80%;">{{ mb_strtoupper($user->name, 'UTF-8') }}</div>
                    
                    @if(!isset($tipo) || $tipo !== 'evaluador')
                    <div class="student-school" style="font-size: 14px; font-family: 'Montserrat', 'Helvetica', sans-serif; font-weight: 700; color: #4b5563; text-transform: uppercase; margin: 4px 0 10px 0; letter-spacing: 1px;">
                        Procedente de: <span style="color: #111827;">{{ mb_strtoupper($user->school ?? 'Instituto Tecnológico del Norte de Nayarit', 'UTF-8') }}</span>
                    </div>
                    @endif
                    
                    <p class="award-desc" style="font-size: 14px; line-height: 1.6; color: #545454; margin: 0 auto; width: 100%; text-align: justify; text-align-last: center;">
                        @if($tipo === 'lugar_global')
                            Por haber obtenido el glorioso <strong>{{ $lugar }}° LUGAR GLOBAL</strong> en el <strong>{{ $eventoNombre }}</strong>, demostrando excelencia académica sobresaliente y un desempeño excepcional entre todos los participantes. Celebrado en las instalaciones del Instituto Tecnológico del Norte de Nayarit.
                        @elseif($tipo === 'lugar_categoria')
                            Por haber obtenido el destacado <strong>{{ $lugar }}° LUGAR</strong> en la disciplina de <strong>{{ mb_strtoupper($categoria, 'UTF-8') }}</strong> dentro del <strong>{{ $eventoNombre }}</strong>, demostrando excelencia académica y un dominio excepcional de la materia. Celebrado en las instalaciones del Instituto Tecnológico del Norte de Nayarit.
                        @elseif($tipo === 'evaluador')
                            Por su destacada y valiosa participación como <strong>EVALUADOR</strong> en el <strong>{{ $eventoNombre }}</strong>, contribuyendo con profesionalismo y rigor académico al proceso de evaluación de los participantes. Celebrado en las instalaciones del Instituto Tecnológico del Norte de Nayarit.
                        @else
                            Por su destacada participación en el <strong>{{ $eventoNombre }}</strong>,
                            en la(s) disciplina(s) de <strong>{{ $categoriasStr }}</strong>,
                            demostrando excelencia académica y un alto compromiso institucional. Celebrado en las instalaciones
                            del Instituto Tecnológico del Norte de Nayarit.
                        @endif
                    </p>
                </div>
            </div>

            <!-- Pie de Página con Sello QR e Información Institucional (Posicionado Absolutamente a 2.5cm del fondo) -->
            <div class="footer" style="width: 100%; position: absolute; bottom: 2.5cm; left: 0; text-align: center; box-sizing: border-box;">
                <div class="footer-signature-block">
                    <!-- Sello Digital QR de Verificación -->
                    <div class="qr-seal-container" style="margin-bottom: 8px;">
                        <img class="qr-seal-img" src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode($verificarUrl) }}" alt="Sello QR de Verificación" style="width: 110px; height: 110px; border: 2px solid #b38e5d; padding: 4px; background: #ffffff;">
                    </div>

                    <!-- Firma del Director -->
                    <div class="footer-signature">
                        <div class="signature-line" style="width: 200px; border-top: 1px solid #b38e5d; margin: 0 auto 5px auto;"></div>
                        <h3 class="signature-name" style="font-size: 12px; font-weight: bold; color: #1a2a3a; margin: 0;">ING. EDGAR RAUL OLAGUE CRESPO</h3>
                        <p class="signature-title" style="font-size: 10px; color: #7a7a7a; margin: 2px 0;">Director</p>
                        <div class="award-date" style="font-size: 11px; font-style: italic; color: #b38e5d; margin-top: 5px;">Ruiz, Nayarit, a {{ $fechaStr }}</div>
                    </div>
                </div>

                <!-- Logotipos del Pie de Página (25px de margen para no chocar) -->
                <div class="footer-logos" style="display: flex; align-items: center; justify-content: center; gap: 40px; width: 100%; margin-top: 25px;">
                    <img src="{{ asset('img/logo_itnn.png') }}" alt="ITNN" style="height: 60px; object-fit: contain;">
                    <img src="{{ asset('docs/imganio.png') }}" alt="Año Conmemorativo" style="height: 60px; object-fit: contain;">
                </div>
            </div>
            
        </div>
    </div> <!-- End .certificate-wrapper -->

    <!-- Libraries loaded via CDN safely -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        window.RetoIguana = window.RetoIguana || {};
        window.RetoIguana.ReconocimientoConfig = {
            studentName: '{{ str_replace("'", "\\'", mb_strtoupper($user->name, 'UTF-8')) }}',
            tipo: '{{ $tipo ?? "participacion" }}',
            lugar: '{{ $lugar ?? "" }}',
            categoria: '{{ $categoria ?? "" }}',
            sendUrl: '{{ $tipo === "evaluador" ? url("/evaluador/" . $user->id . "/enviar-reconocimiento") : url("/admin/usuarios/" . $user->id . "/enviar-reconocimiento") }}',
            csrfToken: '{{ csrf_token() }}'
        };
    </script>
    <script src="{{ asset('js/modulos/reconocimiento.js') }}?v={{ filemtime(public_path('js/modulos/reconocimiento.js')) }}"></script>
</body>
</html>
