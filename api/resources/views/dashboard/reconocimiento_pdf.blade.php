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

    // Preparar imágenes en base64 para DomPDF
    $backgroundPath = public_path('docs/fondo_rec.jpg');
    $backgroundData = base64_encode(file_get_contents($backgroundPath));
    $backgroundSrc = 'data:image/jpeg;base64,'.$backgroundData;
    
    $headPath = public_path('docs/head_center.png');
    $headData = base64_encode(file_get_contents($headPath));
    $headSrc = 'data:image/png;base64,'.$headData;
    
    $itnnPath = public_path('img/logo_itnn.png');
    $itnnData = base64_encode(file_get_contents($itnnPath));
    $itnnSrc = 'data:image/png;base64,'.$itnnData;
    
    $anioPath = public_path('docs/imganio.png');
    $anioData = base64_encode(file_get_contents($anioPath));
    $anioSrc = 'data:image/png;base64,'.$anioData;
    
    $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode(url('/verificar/' . str_replace(['+', '/', '='], ['-', '_', ''], \Illuminate\Support\Facades\Crypt::encryptString($user->id))));
    $qrData = base64_encode(file_get_contents($qrUrl));
    $qrSrc = 'data:image/png;base64,'.$qrData;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>RECONOCIMIENTO</title>
    <style>
        @font-face {
            font-family: 'Lora';
            font-style: normal;
            font-weight: normal;
            src: url('{{ str_replace('\\', '/', public_path("fonts/Lora/static/Lora-Regular.ttf")) }}') format('truetype');
        }
        @font-face {
            font-family: 'Lora';
            font-style: normal;
            font-weight: bold;
            src: url('{{ str_replace('\\', '/', public_path("fonts/Lora/static/Lora-Bold.ttf")) }}') format('truetype');
        }
        @font-face {
            font-family: 'Montserrat';
            font-style: normal;
            font-weight: normal;
            src: url('{{ str_replace('\\', '/', public_path("fonts/Montserrat/Montserrat-Regular.ttf")) }}') format('truetype');
        }
        @font-face {
            font-family: 'Montserrat';
            font-style: normal;
            font-weight: bold;
            src: url('{{ str_replace('\\', '/', public_path("fonts/Montserrat/Montserrat-Bold.ttf")) }}') format('truetype');
        }
        
        @page {
            margin: 0;
            size: letter portrait;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            font-family: 'Lora', 'Times New Roman', serif;
            color: #333333;
            background-image: url('<?php echo $backgroundSrc; ?>');
            background-size: 100% 100%;
            background-position: top left;
            background-repeat: no-repeat;
        }
        /* Contenido principal — fluye desde arriba con márgenes laterales */
        .container-body {
            padding-top: 82pt;
            padding-left: 1in;
            padding-right: 1in;
            padding-bottom: 0;
            text-align: center;
        }
        .header {
            text-align: center;
            margin-bottom: 22pt;
        }
        .header img {
            width: 420pt;
        }
        .institution-title {
            font-size: 18pt;
            font-weight: bold;
            color: #1a3038;
            margin-bottom: 2pt;
            font-family: 'Montserrat', 'Helvetica', sans-serif;
        }
        .institution-subtitle {
            font-size: 13pt;
            font-weight: bold;
            color: #621132;
            margin-bottom: 6pt;
            font-family: 'Montserrat', 'Helvetica', sans-serif;
        }
        .award-grant {
            font-size: 13pt;
            color: #7a7a7a;
            margin-bottom: 4pt;
        }
        .award-title {
            font-size: 30pt;
            font-weight: bold;
            color: #b38e5d;
            margin-top: 0;
            margin-bottom: 4pt;
            letter-spacing: 2pt;
            font-family: 'Montserrat', 'Helvetica', sans-serif;
        }
        .award-to {
            font-size: 12pt;
            font-style: italic;
            color: #545454;
            margin-bottom: 4pt;
        }
        .student-name {
            font-size: 22pt;
            font-weight: bold;
            color: #1a2a3a;
            border-bottom: 2pt solid #b38e5d;
            display: inline-block;
            padding-bottom: 3pt;
            margin-bottom: 4pt;
            width: 80%;
            font-family: 'Montserrat', 'Helvetica', sans-serif;
        }
        .student-school {
            font-size: 10pt;
            font-family: 'Montserrat', 'Helvetica', sans-serif;
            font-weight: bold;
            color: #4b5563;
            text-transform: uppercase;
            margin-top: 3pt;
            margin-bottom: 8pt;
            letter-spacing: 1pt;
        }
        .award-desc {
            font-size: 10pt;
            line-height: 1.6;
            color: #545454;
            margin-top: 0;
            margin-bottom: 10pt;
            text-align: justify;
        }
        /* Footer fijado al pie de la página con position:fixed (DomPDF lo soporta) */
        .footer {
            position: fixed;
            bottom: 1.8cm;
            left: 1in;
            right: 1in;
            text-align: center;
        }
        .qr-container {
            margin-bottom: 6pt;
        }
        .qr-img {
            width: 82pt;
            height: 82pt;
            border: 1.5pt solid #b38e5d;
            padding: 3pt;
        }
        .signature-line {
            width: 150pt;
            border-top: 1pt solid #b38e5d;
            margin-left: auto;
            margin-right: auto;
            margin-bottom: 4pt;
        }
        .signature-name {
            font-size: 9pt;
            font-weight: bold;
            color: #1a2a3a;
            margin: 0;
        }
        .signature-title {
            font-size: 7.5pt;
            color: #7a7a7a;
            margin: 1pt 0;
        }
        .award-date {
            font-size: 8pt;
            font-style: italic;
            color: #b38e5d;
            margin-top: 4pt;
        }
        .footer-logos {
            margin-top: 32pt;
        }
        .footer-logos img {
            height: 45pt;
            margin-left: 15pt;
            margin-right: 15pt;
        }
    </style>
</head>
<body>
    <div class="container-body">
        <div class="header">
            <img src="{{ $headSrc }}" alt="EDUCACIÓN TECNM">
        </div>

        <div class="institution-title">EL TECNOLÓGICO NACIONAL DE MÉXICO</div>
        <div class="institution-subtitle">a través del Instituto Tecnológico del Norte de Nayarit</div>
        <div class="award-grant">otorga el presente</div>
        
        <h1 class="award-title">RECONOCIMIENTO</h1>
        <div class="award-to">A</div>
        
        <div class="student-name">{{ mb_strtoupper($user->name, 'UTF-8') }}</div>
        
        @if(!isset($tipo) || $tipo !== 'evaluador')
        <div class="student-school">
            Procedente de: <strong>{{ mb_strtoupper($user->school ?? 'Instituto Tecnológico del Norte de Nayarit', 'UTF-8') }}</strong>
        </div>
        @endif
        
        <div class="award-desc">
            @if(isset($tipo) && $tipo === 'lugar_global')
                Por haber obtenido el glorioso <strong>{{ $lugar }}° LUGAR GLOBAL</strong> en el <strong>{{ $eventoNombre }}</strong>, demostrando excelencia académica sobresaliente y un desempeño excepcional entre todos los participantes. Celebrado en las instalaciones del Instituto Tecnológico del Norte de Nayarit.
            @elseif(isset($tipo) && $tipo === 'lugar_categoria')
                Por haber obtenido el destacado <strong>{{ $lugar }}° LUGAR</strong> en la disciplina de <strong>{{ mb_strtoupper($categoria, 'UTF-8') }}</strong> dentro del <strong>{{ $eventoNombre }}</strong>, demostrando excelencia académica y un dominio excepcional de la materia. Celebrado en las instalaciones del Instituto Tecnológico del Norte de Nayarit.
            @elseif(isset($tipo) && $tipo === 'evaluador')
                Por su destacada y valiosa participación como <strong>EVALUADOR</strong> en el <strong>{{ $eventoNombre }}</strong>, contribuyendo con profesionalismo y rigor académico al proceso de evaluación de los participantes. Celebrado en las instalaciones del Instituto Tecnológico del Norte de Nayarit.
            @else
                Por su destacada participación en el <strong>{{ $eventoNombre }}</strong>,
                en la(s) disciplina(s) de <strong>{{ $categoriasStr }}</strong>,
                demostrando excelencia académica y un alto compromiso institucional. Celebrado en las instalaciones
                del Instituto Tecnológico del Norte de Nayarit.
            @endif
        </div>
    </div>

    <div class="footer">
        <div class="qr-container">
            <img class="qr-img" src="{{ $qrSrc }}" alt="Sello QR">
        </div>
        <div class="signature-line"></div>
        <p class="signature-name">ING. EDGAR RAUL OLAGUE CRESPO</p>
        <p class="signature-title">Director</p>
        <div class="award-date">Ruiz, Nayarit, a {{ $fechaStr }}</div>
        
        <div class="footer-logos">
            <img src="{{ $itnnSrc }}" alt="ITNN">
            <img src="{{ $anioSrc }}" alt="Año Conmemorativo">
        </div>
    </div>
</body>
</html>
